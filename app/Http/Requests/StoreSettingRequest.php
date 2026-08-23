<?php

namespace App\Http\Requests;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreSettingRequest extends FormRequest
{
public function authorize(): bool { return (bool) ($this->user()?->hasRole('Super Admin') || $this->user()?->hasPermission('settings.manage')); }
public function rules(): array { return ['settings'=>['required','array'], 'settings.*.group'=>['required','string','max:80'], 'settings.*.key'=>['nullable','string','max:120'], 'settings.*.value'=>['nullable'], 'settings.*.is_encrypted'=>['sometimes','boolean'], 'settings.*.is_public'=>['sometimes','boolean'], 'logo_file'=>['nullable','file','mimes:png,jpg,jpeg,webp','max:4096'], 'favicon_file'=>['nullable','file','mimes:png,jpg,jpeg,webp,ico','max:1024']]; }
}
