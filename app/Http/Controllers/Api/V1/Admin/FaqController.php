<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\FaqDetail;
use App\Support\RichTextSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FaqController extends Controller
{
    public function index(Request $request)
    {
        $groups = Faq::with(['category', 'details' => fn ($query) => $query->ordered()])
            ->when($request->filled('category'), fn ($query) => $query->forCategory((string) $request->string('category')))
            ->when($request->filled('material'), fn ($query) => $query->where('product_key', $request->string('material')))
            ->orderBy('category_id')->orderBy('product_key')->ordered()->get();

        return response()->json([
            'data' => $groups->flatMap(fn (Faq $group) => [
                $this->entry($group),
                ...$group->details->map(fn (FaqDetail $detail) => $this->entry($group, $detail))->all(),
            ])->values(),
        ]);
    }

    public function store(Request $request)
    {
        return response()->json(['data' => $this->save($this->validateData($request))], 201);
    }

    public function show(string $faq)
    {
        $record = $this->findEntry($faq);

        return response()->json(['data' => $record instanceof FaqDetail
            ? $this->entry($record->faq, $record)
            : $this->entry($record)]);
    }

    public function update(Request $request, string $faq)
    {
        return response()->json(['data' => $this->save($this->validateData($request), $this->findEntry($faq))]);
    }

    public function destroy(string $faq)
    {
        DB::transaction(function () use ($faq): void {
            $record = $this->findEntry($faq);
            if ($record instanceof Faq) {
                $record = Faq::lockForUpdate()->findOrFail($record->id);
                if ($record->details()->exists()) {
                    throw ValidationException::withMessages(['faq' => 'Remove or move the questions before deleting this FAQ group.']);
                }
            }
            $record->delete();
        });

        return response()->json(['message' => 'FAQ entry deleted successfully.']);
    }

    private function findEntry(string $key): Faq|FaqDetail
    {
        if (preg_match('/^detail-(\d+)$/D', $key, $match)) {
            return FaqDetail::whereHas('faq.category')->findOrFail($match[1]);
        }
        abort_unless(ctype_digit($key), 404);

        return Faq::whereHas('category')->findOrFail($key);
    }

    private function save(array $data, Faq|FaqDetail|null $record = null): array
    {
        return DB::transaction(function () use ($data, $record): array {
            $isGroup = $data['entry_type'] === 'product';
            if ($record && $isGroup !== ($record instanceof Faq)) {
                throw ValidationException::withMessages(['entry_type' => 'The entry type cannot be changed.']);
            }
            $category = FaqCategory::where('url', $data['category'].'.php')->first();
            if (! $category) {
                throw ValidationException::withMessages(['category' => 'Please select a valid FAQ category.']);
            }
            $isProduct = $data['category'] === 'product';
            $state = ['sort_order' => $data['sort_order'] ?? 0, 'is_active' => $data['is_active']];

            if ($isGroup) {
                $group = $record ?? new Faq;
                if ($group->exists && (int) $group->category_id !== (int) $category->id) {
                    throw ValidationException::withMessages(['category' => 'The category of an existing FAQ group cannot be changed.']);
                }
                $group->fill($state + [
                    'category_id' => $category->id,
                    'faq_name' => $isProduct ? $data['question_name'] : $category->category_name,
                    'product_key' => $isProduct ? $data['material'] : null,
                    'product_link' => $isProduct ? ($data['product_link'] ?? null) : null,
                    'product_link_text' => $isProduct ? ($data['product_link_text'] ?? null) : null,
                ])->save();

                return $this->entry($group);
            }

            $groups = Faq::where('category_id', $category->id);
            $groupId = $data['product_id'] ?? ($isProduct ? null : $record?->faq_id);
            if ($groupId !== null) {
                $groups->whereKey($groupId);
                // A question moved to a shared category uses that category's existing group.
                if (! $isProduct && ! $groups->exists()) {
                    $groups = Faq::where('category_id', $category->id);
                }
            }
            $group = $groups->ordered()->lockForUpdate()->first();
            if (! $group) {
                throw ValidationException::withMessages([$isProduct ? 'product_id' : 'category' => 'Please select a valid FAQ group.']);
            }

            $detail = $record ?? new FaqDetail;
            $detail->fill($state + [
                'faq_id' => $group->id,
                'question' => $data['question'],
                'answer' => app(RichTextSanitizer::class)->sanitize($data['answer']) ?? '',
            ])->save();

            return $this->entry($group, $detail);
        });
    }

    private function entry(Faq $group, ?FaqDetail $detail = null): array
    {
        $record = $detail ?? $group;

        return [
            'id' => $detail ? 'detail-'.$detail->id : $group->id,
            'entry_type' => $detail ? 'faq' : 'product',
            'category' => $group->category->slug,
            'product_id' => $detail ? $group->id : null,
            'material' => $group->product_key,
            'question_name' => $detail ? null : $group->faq_name,
            'product_link' => $detail ? null : $group->product_link,
            'product_link_text' => $detail ? null : $group->product_link_text,
            'question' => $detail?->question,
            'answer' => $detail?->answer,
            'sort_order' => $record->sort_order,
            'is_active' => $record->is_active,
        ];
    }

    private function validateData(
        Request $request
    ): array {
        return $request->validate([
            'entry_type' => [
                'required',
                'string',
                'in:product,faq',
            ],

            'category' => [
                'required',
                'string',
                'in:product,order,delivery,payment',
            ],

            'product_id' => [
                'nullable',
                'integer',
                Rule::exists(Faq::class, 'id'),
                Rule::requiredIf(
                    fn (): bool => $request->input('entry_type') === 'faq'
                        && $request->input('category') === 'product'
                ),
            ],

            'material' => [
                'nullable',
                'string',
                'max:50',
                Rule::requiredIf(
                    fn (): bool => $request->input('entry_type') === 'product'
                        && $request->input('category') === 'product'
                ),
            ],

            'question_name' => [
                'nullable',
                'string',
                'max:100',
                Rule::requiredIf(
                    fn (): bool => $request->input('entry_type') === 'product'
                        && $request->input('category') === 'product'
                ),
            ],

            'product_link' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'product_link_text' => [
                'nullable',
                'string',
                'max:500',
            ],

            'question' => [
                'nullable',
                'string',
                'max:500',
                'required_if:entry_type,faq',
            ],

            'answer' => [
                'nullable',
                'string',
                'required_if:entry_type,faq',
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],
        ]);
    }
}
