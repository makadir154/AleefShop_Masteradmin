<?php

namespace App\Http\Requests\Admin;

use App\Models\CoinSetup;
use Illuminate\Foundation\Http\FormRequest;

class CoinSetupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $keys = CoinSetup::pluck('action')->toArray();
        $rules = [];
        foreach ($keys as $key) {
            $rules[$key] = 'required|integer';
        }
        return $rules;
    }
}