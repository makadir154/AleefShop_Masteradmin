<?php

namespace App\Repositories;

use App\Contracts\Repositories\TranslationRepositoryInterface;
use App\Models\Translation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class TranslationRepository implements TranslationRepositoryInterface
{
    public function __construct(protected Translation $translation)
    {
    }

    public function addByModel(Request $request, object $model, string $modelPath, string $attribute): bool
    {
        foreach ($this->translationRows($request, $model, $modelPath, $attribute) as $row) {
            Translation::query()->updateOrCreate(
                [
                    'translationable_type' => $row['translationable_type'],
                    'translationable_id' => $row['translationable_id'],
                    'locale' => $row['locale'],
                    'key' => $row['key'],
                ],
                ['value' => $row['value']]
            );
        }

        return true;
    }

    public function updateByModel(Request $request, object $model, string $modelPath, string $attribute): bool
    {
        foreach ($this->translationRows($request, $model, $modelPath, $attribute) as $row) {
            Translation::query()->updateOrCreate(
                [
                    'translationable_type' => $row['translationable_type'],
                    'translationable_id' => $row['translationable_id'],
                    'locale' => $row['locale'],
                    'key' => $row['key'],
                ],
                ['value' => $row['value']]
            );
        }

        return true;
    }

    /**
     * Build translation rows without treating scalar form values as strings
     * indexed by language position. The default language is stored on modules
     * itself and is therefore not duplicated as a translation row.
     */
    private function translationRows(Request $request, object $model, string $modelPath, string $attribute): array
    {
        $languages = $request->input('lang', []);
        $values = $request->input($attribute, []);

        if (!is_array($languages)) {
            $languages = [$languages];
        }
        if (!is_array($values)) {
            $values = [$values];
        }

        $defaultLocale = str_replace('_', '-', app()->getLocale());
        $baseValue = method_exists($model, 'getRawOriginal')
            ? (string) ($model->getRawOriginal($attribute) ?? '')
            : (string) ($model->{$attribute} ?? '');

        $rows = [];
        foreach (array_values($languages) as $index => $locale) {
            $locale = str_replace('_', '-', trim((string) $locale));
            if ($locale === '' || $locale === 'default') {
                continue;
            }

            $value = trim((string) ($values[$index] ?? ''));
            if ($value === '' && $locale === $defaultLocale) {
                $value = $baseValue;
            }

            // An empty optional translation should not erase a previously
            // saved translation during an edit.
            if ($value === '') {
                continue;
            }

            $rows[] = [
                'translationable_type' => $modelPath,
                'translationable_id' => $model->id,
                'locale' => $locale,
                'key' => $attribute,
                'value' => $value,
            ];
        }

        return $rows;
    }

    public function add(array $data): string|object
    {
        return $this->translation->newQuery()->create($data);
    }

    public function getFirstWhere(array $params, array $relations = []): ?Model
    {
        return $this->translation->with($relations)->where($params)->first();
    }

    public function getList(array $orderBy = [], array $relations = [], int|string $dataLimit = DEFAULT_DATA_LIMIT, int $offset = null): Collection|LengthAwarePaginator
    {
        $query = $this->translation->with($relations);
        foreach ($orderBy as $column => $direction) {
            $query->orderBy($column, $direction);
        }

        return $dataLimit === 'all' ? $query->get() : $query->paginate($dataLimit);
    }

    public function getListWhere(string $searchValue = null, array $filters = [], array $relations = [], int|string $dataLimit = DEFAULT_DATA_LIMIT, int $offset = null): Collection|LengthAwarePaginator
    {
        $query = $this->translation->with($relations)->where($filters);
        if ($searchValue !== null && trim($searchValue) !== '') {
            $query->where('value', 'like', '%' . trim($searchValue) . '%');
        }

        return $dataLimit === 'all' ? $query->get() : $query->paginate($dataLimit);
    }

    public function update(string $id, array $data): bool
    {
        return (bool) $this->translation->whereKey($id)->update($data);
    }

    public function delete(string $id): bool
    {
        return (bool) $this->translation->whereKey($id)->delete();
    }
}
