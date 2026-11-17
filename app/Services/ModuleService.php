<?php

namespace App\Services;

use App\CentralLogics\Helpers;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ModuleService
{
    /** @var array<int, array{disk:string,path:string}> */
    private array $newUploads = [];

    /** @var array<int, array{disk:string,path:string}> */
    private array $replacedUploads = [];

    public function getAddData(Request $request): array
    {
        $icon = $this->storeModuleImage($request->file('icon'), 'icon');
        $thumbnail = $this->storeModuleImage($request->file('thumbnail'), 'thumbnail');

        return [
            'module_name' => $this->defaultLanguageValue($request, 'module_name'),
            'icon' => $icon,
            'thumbnail' => $thumbnail,
            'module_type' => (string) $request->input('module_type'),
            'status' => 1,
            'stores_count' => 0,
            'theme_id' => 1,
            'description' => $this->defaultLanguageValue($request, 'description'),
            'all_zone_service' => false,
        ];
    }

    public function getUpdateData(Request $request, Module $module): array
    {
        $data = [
            'module_name' => $this->defaultLanguageValue($request, 'module_name'),
            'description' => $this->defaultLanguageValue($request, 'description'),
        ];

        if ($request->hasFile('icon')) {
            $data['icon'] = $this->storeModuleImage($request->file('icon'), 'icon');
            $this->rememberReplacedImage($module, 'icon');
        }

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $this->storeModuleImage($request->file('thumbnail'), 'thumbnail');
            $this->rememberReplacedImage($module, 'thumbnail');
        }

        // Keep module_type, theme_id and all_zone_service unchanged on edit.
        return $data;
    }

    /**
     * Get the default-language value from either the multilingual array
     * contract or a legacy scalar submission.
     */
    private function defaultLanguageValue(Request $request, string $attribute): string
    {
        $values = $request->input($attribute, []);
        if (!is_array($values)) {
            return trim((string) $values);
        }

        $languages = $request->input('lang', ['default']);
        if (!is_array($languages)) {
            $languages = [$languages];
        }

        $defaultIndex = array_search('default', $languages, true);
        if ($defaultIndex === false) {
            $defaultIndex = 0;
        }

        return trim((string) ($values[$defaultIndex] ?? $values[0] ?? ''));
    }

    private function storeModuleImage($file, string $field): string
    {
        if (!$file || !$file->isValid()) {
            throw ValidationException::withMessages([
                $field => 'The selected image could not be uploaded. Please choose the image again.',
            ]);
        }

        $disk = Helpers::getDisk();
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png');
        $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'png';
        $filename = now()->format('YmdHis') . '-' . Str::uuid() . '.' . $extension;
        $path = 'module/' . $filename;

        try {
            $storedPath = Storage::disk($disk)->putFileAs('module', $file, $filename);
        } catch (\Throwable $exception) {
            Log::error('Business module image upload failed.', [
                'field' => $field,
                'disk' => $disk,
                'error' => $exception->getMessage(),
            ]);
            throw ValidationException::withMessages([
                $field => 'The image could not be saved. Please check storage configuration and try again.',
            ]);
        }

        if (!$storedPath) {
            throw ValidationException::withMessages([
                $field => 'The image could not be saved. Please check storage permissions and try again.',
            ]);
        }

        $this->newUploads[] = ['disk' => $disk, 'path' => $path];

        return $filename;
    }

    private function rememberReplacedImage(Module $module, string $key): void
    {
        $filename = $module->getRawOriginal($key);
        if (!$filename || $filename === 'def.png') {
            return;
        }

        $disk = Helpers::getDisk();
        if ($module->relationLoaded('storage')) {
            $storage = $module->storage->firstWhere('key', $key);
            if ($storage && $storage->value) {
                $disk = $storage->value;
            }
        }

        $this->replacedUploads[] = ['disk' => $disk, 'path' => 'module/' . $filename];
    }

    /** Remove new files if the database transaction fails. */
    public function cleanupNewUploads(): void
    {
        foreach ($this->newUploads as $upload) {
            try {
                Storage::disk($upload['disk'])->delete($upload['path']);
            } catch (\Throwable $exception) {
                Log::warning('Unable to clean up a failed business module image upload.', [
                    'path' => $upload['path'],
                    'disk' => $upload['disk'],
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $this->newUploads = [];
        $this->replacedUploads = [];
    }

    /** Remove replaced files only after the module update has committed. */
    public function cleanupReplacedImages(): void
    {
        foreach ($this->replacedUploads as $upload) {
            try {
                Storage::disk($upload['disk'])->delete($upload['path']);
            } catch (\Throwable $exception) {
                Log::warning('Unable to remove a replaced business module image.', [
                    'path' => $upload['path'],
                    'disk' => $upload['disk'],
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $this->newUploads = [];
        $this->replacedUploads = [];
    }

    public function getDropdownData(object $data, object $request): array
    {
        $formattedData = $data->map(function ($condition) {
            return [
                'id' => $condition->id,
                'text' => $condition->name,
            ];
        });

        if (isset($request->all)) {
            $formattedData[] = (object) ['id' => 'all', 'text' => translate('messages.all')];
        }

        return $formattedData->all();
    }
}
