<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\UsageExamplesPreset;
use App\Support\UsageExamplesContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UsageExamplesPresetController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => UsageExamplesPreset::orderBy('name')->get(['id', 'name', 'updated_at'])]);
    }

    public function show(UsageExamplesPreset $usageExamplesPreset): JsonResponse
    {
        return response()->json(['data' => $usageExamplesPreset]);
    }

    public function store(Request $request): JsonResponse
    {
        $preset = UsageExamplesPreset::create($this->validated($request));

        return response()->json(['data' => $preset], 201);
    }

    public function update(Request $request, UsageExamplesPreset $usageExamplesPreset): JsonResponse
    {
        $usageExamplesPreset->update($this->validated($request, $usageExamplesPreset));

        return response()->json(['data' => $usageExamplesPreset->fresh()]);
    }

    public function destroy(UsageExamplesPreset $usageExamplesPreset): JsonResponse
    {
        $usageExamplesPreset->delete();

        return response()->json(['success' => true]);
    }

    private function validated(Request $request, ?UsageExamplesPreset $preset = null): array
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('usage_examples_presets', 'name')->ignore($preset?->id)],
            'content' => ['required', 'array'],
            'content.items' => ['required', 'array', 'min:1', 'max:100'],
        ]);

        return ['name' => $data['name'], 'content_json' => UsageExamplesContent::normalize($request->input('content'))];
    }
}
