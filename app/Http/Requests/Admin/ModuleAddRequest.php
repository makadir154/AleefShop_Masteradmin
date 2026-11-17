<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModuleAddRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Keep the request contract consistent when multilingual fields are
     * disabled. Older forms submitted scalar values, while the service and
     * translation repository expect indexed arrays.
     */
    protected function prepareForValidation(): void
    {
        $languages = $this->input('lang', ['default']);
        if (!is_array($languages)) {
            $languages = [$languages ?: 'default'];
        }

        $names = $this->input('module_name', []);
        if (!is_array($names)) {
            $names = [$names];
        }

        $descriptions = $this->input('description', []);
        if (!is_array($descriptions)) {
            $descriptions = [$descriptions];
        }

        $names = array_values(array_map(static function ($value) {
            return is_string($value) ? trim($value) : $value;
        }, $names));

        $this->merge([
            'lang' => array_values($languages),
            'module_name' => $names,
            'description' => array_values($descriptions),
            'module_type' => is_string($this->input('module_type')) ? trim($this->input('module_type')) : $this->input('module_type'),
        ]);
    }

    /** @return array<string, ValidationRule|array|string> */
    public function rules(): array
    {
        $moduleTypes = array_values((array) config('module.module_type', []));

        return [
            'lang' => ['required', 'array', 'min:1'],
            'lang.*' => ['required', 'string', 'distinct'],
            'module_name' => ['required', 'array', 'min:1'],
            'module_name.0' => ['required', 'string', 'max:100', Rule::unique('modules', 'module_name')],
            'module_name.*' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'array', 'min:1'],
            'description.0' => ['required', 'string', 'max:10000'],
            'description.*' => ['nullable', 'string', 'max:10000'],
            'module_type' => ['required', 'string', Rule::in($moduleTypes)],
            'icon' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120', 'dimensions:min_width=64,min_height=64,max_width=4096,max_height=4096'],
            'thumbnail' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120', 'dimensions:min_width=64,min_height=64,max_width=4096,max_height=4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'module_name.0.required' => translate('default_name_is_required'),
            'module_name.0.unique' => translate('messages.This module name already exists.'),
            'description.0.required' => translate('default_description_is_required'),
            'module_type.required' => translate('messages.business_module_type_is_required'),
            'module_type.in' => translate('messages.Please select a valid business module type.'),
            'icon.required' => translate('messages.icon_is_required'),
            'icon.image' => translate('messages.icon_must_be_a_valid_image'),
            'icon.max' => translate('messages.icon_must_not_exceed_5_mb'),
            'thumbnail.required' => translate('messages.thumbnail_is_required'),
            'thumbnail.image' => translate('messages.thumbnail_must_be_a_valid_image'),
            'thumbnail.max' => translate('messages.thumbnail_must_not_exceed_5_mb'),
        ];
    }
}
