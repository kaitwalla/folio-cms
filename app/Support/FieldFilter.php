<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FieldFilter
{
    private const OPERATORS = [
        'eq' => '=',
        'gt' => '>',
        'gte' => '>=',
        'lt' => '<',
        'lte' => '<=',
    ];

    public function apply(Builder $query, array $filterableFields, Request $request): void
    {
        $fields = collect($filterableFields)->keyBy('key');
        $filters = $this->filtersFromRequest($request);

        foreach ($filters as $key => $condition) {
            if (! $fields->has($key)) {
                throw ValidationException::withMessages([
                    "filter.{$key}" => 'This field is not filterable.',
                ]);
            }

            $definition = $fields->get($key);
            $store = FieldTypes::store($definition['type']);

            $query->whereHas('fieldValues', function (Builder $fieldQuery) use ($key, $store, $condition): Builder {
                $fieldQuery->where('field_key', $key);

                foreach ($condition as $operator => $value) {
                    if ($operator === 'in') {
                        $fieldQuery->whereIn($store, is_array($value) ? $value : explode(',', (string) $value));
                        continue;
                    }

                    $fieldQuery->where($store, self::OPERATORS[$operator], $value);
                }

                return $fieldQuery;
            });
        }
    }

    private function filtersFromRequest(Request $request): array
    {
        $filters = [];

        foreach ($request->query('filter', []) as $key => $condition) {
            $filters[$key] = is_array($condition) ? $this->normalizeCondition($condition) : ['eq' => $condition];
        }

        foreach ($request->query() as $key => $value) {
            if (in_array($key, ['filter', 'page', 'per_page'], true) || array_key_exists($key, $filters)) {
                continue;
            }

            $filters[$key] = ['eq' => $value];
        }

        return $filters;
    }

    private function normalizeCondition(array $condition): array
    {
        $normalized = [];

        foreach ($condition as $operator => $value) {
            if (! array_key_exists($operator, self::OPERATORS) && $operator !== 'in') {
                throw ValidationException::withMessages([
                    "filter.{$operator}" => 'Unsupported filter operator.',
                ]);
            }

            $normalized[$operator] = $value;
        }

        return $normalized;
    }
}
