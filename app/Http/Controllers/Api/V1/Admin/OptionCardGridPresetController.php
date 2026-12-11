<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\OptionCardGridPreset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OptionCardGridPresetController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => OptionCardGridPreset::orderBy('name')->get(['id', 'name'])]);
    }

    public function show(OptionCardGridPreset $optionCardGridPreset): JsonResponse
    {
        return response()->json(['data' => $optionCardGridPreset]);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['data' => OptionCardGridPreset::create($this->validated($request))], 201);
    }

    public function update(Request $request, OptionCardGridPreset $optionCardGridPreset): JsonResponse
    {
        $optionCardGridPreset->update($this->validated($request, $optionCardGridPreset));

        return response()->json(['data' => $optionCardGridPreset->fresh()]);
    }

    public function destroy(OptionCardGridPreset $optionCardGridPreset): JsonResponse
    {
        $optionCardGridPreset->delete();

        return response()->json(['success' => true]);
    }

    private function validated(Request $request, ?OptionCardGridPreset $preset = null): array
    {
        $name = $request->input('name');
        if (is_string($name)) {
            $request->merge(['name' => trim($name)]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('option_card_grid_presets', 'name')->ignore($preset?->id)],
            'content' => ['required', 'array'],
            'content.tabs' => ['required', 'array', 'min:1'],
            'content.tabs.*' => ['required', 'array'],
            'content.tabs.*.items' => ['sometimes', 'array'],
            'content.tabs.*.items.*' => ['array'],
        ]);

        $blockId = 'option-card-grid-preset';
        $layout = ['rows' => [['columns' => [['blocks' => [['id' => $blockId, 'type' => 'option_card_grid']]]]]]];
        $normalized = app(ProductPageController::class)->sanitizePreviewContent($layout, [$blockId => $request->input('content')]);

        return ['name' => $data['name'], 'content_json' => $normalized[$blockId]];
    }
}
