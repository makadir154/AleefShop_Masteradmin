<?php

namespace App\Http\Requests\Admin;

use App\Models\Zone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
use MatanYadaev\EloquentSpatial\Objects\Point;

class StoreAddRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $names = array_map(
            static fn ($value) => is_string($value) ? trim($value) : $value,
            (array) $this->input('name', [])
        );

        $addresses = array_map(
            static fn ($value) => is_string($value) ? trim($value) : $value,
            (array) $this->input('address', [])
        );

        $phone = preg_replace('/\s+/', '', (string) $this->input('phone', ''));

        $this->merge([
            'f_name' => trim((string) $this->input('f_name', '')),
            'l_name' => trim((string) $this->input('l_name', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'phone' => $phone,
            'name' => $names,
            'address' => $addresses,
        ]);
    }

    public function rules(): array
    {
        return [
            'lang' => ['required', 'array', 'min:1'],
            'lang.*' => ['required', 'string', 'max:10'],

            'name' => ['required', 'array', 'min:1'],
            'name.0' => ['required', 'string', 'max:191'],
            'name.*' => ['nullable', 'string', 'max:191'],

            'address' => ['required', 'array', 'min:1'],
            'address.0' => ['required', 'string', 'max:1000'],
            'address.*' => ['nullable', 'string', 'max:1000'],

            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],

            'tax' => ['required', 'numeric', 'min:0', 'max:100'],
            'minimum_delivery_time' => ['required', 'integer', 'min:1', 'max:10080'],
            'maximum_delivery_time' => ['required', 'integer', 'gte:minimum_delivery_time', 'max:10080'],
            'delivery_time_type' => ['required', 'in:min,hours,days'],

            'module_id' => ['required', 'integer', 'exists:modules,id'],
            'currency_code' => ['required', 'string', 'size:3', Rule::exists('currencies', 'currency_code')->where('is_active', 1)],

            'zone_id' => ['required', 'integer', 'exists:zones,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],

            'f_name' => ['required', 'string', 'max:100'],
            'l_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:100', 'unique:vendors,email'],
            'phone' => ['required', 'regex:/^\+?[0-9\-\(\)]{8,20}$/', 'min:8', 'max:20', 'unique:vendors,phone'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->mixedCase()->letters()->numbers()->symbols(),
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && str_contains($value, ' ')) {
                        $fail(translate('Password cannot contain spaces.'));
                    }
                },
            ],
            'password_confirmation' => ['required', 'string'],
            'is_affiliate_enable' => ['nullable', 'boolean'],
            'create_default_warehouse' => ['nullable', 'boolean'],
            'create_default_cash_account' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (
                $validator->errors()->has('zone_id')
                || $validator->errors()->has('latitude')
                || $validator->errors()->has('longitude')
            ) {
                return;
            }

            $zone = Zone::query()->active()->find((int) $this->input('zone_id'));

            if (!$zone) {
                $validator->errors()->add('zone_id', translate('The selected zone is not active.'));
                return;
            }

            try {
                $insideZone = Zone::query()
                    ->whereKey($zone->id)
                    ->whereContains(
                        'coordinates',
                        new Point(
                            (float) $this->input('latitude'),
                            (float) $this->input('longitude'),
                            POINT_SRID
                        )
                    )
                    ->exists();

                if (!$insideZone) {
                    $validator->errors()->add(
                        'latitude',
                        translate('The selected location must be inside the selected zone.')
                    );
                }
            } catch (\Throwable $exception) {
                report($exception);
                $validator->errors()->add(
                    'latitude',
                    translate('The selected map coordinates could not be validated. Please select the location again.')
                );
            }

            if (
                $this->input('delivery_time_type') === 'min'
                && (int) $this->input('minimum_delivery_time') < 10
            ) {
                $validator->errors()->add(
                    'minimum_delivery_time',
                    translate('Minimum delivery time must be at least 10 minutes.')
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.0.required' => translate('Default store name is required.'),
            'address.0.required' => translate('Default store address is required.'),
            'logo.required' => translate('Store logo is required.'),
            'logo.image' => translate('Store logo must be a valid image.'),
            'cover_photo.image' => translate('Store cover must be a valid image.'),
            'tax.max' => translate('Tax cannot be greater than 100%.'),
            'maximum_delivery_time.gte' => translate('Maximum delivery time must be equal to or greater than minimum delivery time.'),
            'module_id.required' => translate('Please select a store module.'),
            'currency_code.required' => translate('Please select the store currency.'),
            'currency_code.exists' => translate('The selected currency is not available.'),
            'zone_id.required' => translate('Please select a zone.'),
            'latitude.required' => translate('Please select the store location on the map or enter the latitude.'),
            'longitude.required' => translate('Please select the store location on the map or enter the longitude.'),
            'f_name.required' => translate('Owner first name is required.'),
            'email.unique' => translate('This email is already used by another store owner.'),
            'phone.unique' => translate('This phone number is already used by another store owner.'),
            'phone.regex' => translate('Enter a valid phone number using digits and an optional country code.'),
            'password.confirmed' => translate('Password and confirmation password do not match.'),
            'create_default_warehouse.boolean' => translate('Default warehouse selection is invalid.'),
            'create_default_cash_account.boolean' => translate('Default cash account selection is invalid.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'name.0' => translate('default store name'),
            'address.0' => translate('default store address'),
            'f_name' => translate('owner first name'),
            'l_name' => translate('owner last name'),
            'module_id' => translate('store module'),
            'currency_code' => translate('store currency'),
            'zone_id' => translate('zone'),
            'minimum_delivery_time' => translate('minimum delivery time'),
            'maximum_delivery_time' => translate('maximum delivery time'),
        ];
    }
}
