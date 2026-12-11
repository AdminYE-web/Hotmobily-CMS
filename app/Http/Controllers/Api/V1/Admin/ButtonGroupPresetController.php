<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ButtonGroupPreset;
use App\Support\ButtonGroupContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ButtonGroupPresetController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => ButtonGroupPreset::orderBy('name')->get(['id', 'name', 'updated_at'])]);
    }

    public function show(ButtonGroupPreset $buttonGroupPreset): JsonResponse
    {
        return response()->json(['data' => $buttonGroupPreset]);
    }

    public function store(Request $request): JsonResponse
    {
        $preset = ButtonGroupPreset::create($this->validated($request));

        return response()->json(['data' => $preset], 201);
    }

    public function update(Request $request, ButtonGroupPreset $buttonGroupPreset): JsonResponse
    {
        $buttonGroupPreset->update($this->validated($request, $buttonGroupPreset));

        return response()->json(['data' => $buttonGroupPreset->fresh()]);
    }

    public function destroy(ButtonGroupPreset $buttonGroupPreset): JsonResponse
    {
        $buttonGroupPreset->delete();

        return response()->json(['success' => true]);
    }

    private function validated(Request $request, ?ButtonGroupPreset $preset = null): array
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('button_group_presets', 'name')->ignore($preset?->id)],
            'content' => ['required', 'array'],
            'content.items' => ['required', 'array', 'min:1', 'max:50'],
        ]);

        return ['name' => $data['name'], 'content_json' => ButtonGroupContent::normalize($request->input('content'))];
    }
}
