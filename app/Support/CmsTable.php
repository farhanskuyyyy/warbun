<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;

class CmsTable
{
    public static function paginate(Builder $query, int $size, array $columns, array $searchable): LengthAwarePaginator
    {
        $input = Validator::make(request()->query(), [
            'table_search' => 'nullable|string|max:150',
            'table_column' => 'nullable|integer|min:0',
            'table_order' => 'nullable|in:asc,desc',
            'table_size' => 'nullable|integer|in:10,15,20,25,30,50,100',
        ])->validate();

        $search = trim($input['table_search'] ?? '');
        if ($search !== '') {
            request()->attributes->set('cmsTableTotal', (clone $query)->toBase()->getCountForPagination());
            $statuses = array_keys(array_filter(__('status'), fn (string $label) => mb_stripos($label, $search) !== false));
            $query->where(function (Builder $filter) use ($searchable, $search, $statuses) {
                foreach ($searchable as $column) {
                    if (str_contains($column, '.')) {
                        [$relation, $field] = explode('.', $column, 2);
                        $filter->orWhereHas($relation, fn (Builder $related) => $related->where($field, 'like', '%'.$search.'%'));
                    } else {
                        $filter->orWhere($column, 'like', '%'.$search.'%');
                        if ($statuses && in_array($column, ['status', 'type', 'method', 'payment_status', 'payment_method'], true)) {
                            $filter->orWhereIn($column, $statuses);
                        }
                    }
                }
            });
        }

        $column = isset($input['table_column']) ? ($columns[$input['table_column']] ?? null) : null;
        if ($column !== null) {
            $query->reorder()->orderBy(self::sortColumn($query, $column), $input['table_order'] ?? 'asc');
        }

        return $query->orderByDesc($query->getModel()->getQualifiedKeyName())
            ->paginate((int) ($input['table_size'] ?? $size))->withQueryString();
    }

    public static function view(string $name, array $data): Response
    {
        if (request()->header('X-Warbun-Table') === '1') {
            return response(view($name, $data)->fragment('cms-table'))->header('Cache-Control', 'no-store');
        }

        return response()->view($name, $data)->header('Vary', 'X-Warbun-Table');
    }

    private static function sortColumn(Builder $query, string $column): Builder|string
    {
        if (! str_contains($column, '.')) {
            return $column;
        }

        [$name, $field] = explode('.', $column, 2);
        $relation = Relation::noConstraints(fn () => $query->getModel()->{$name}());

        return $relation->getQuery()->select($relation->getRelated()->qualifyColumn($field))
            ->whereColumn($relation->getQualifiedOwnerKeyName(), $relation->getQualifiedForeignKeyName())->limit(1);
    }
}
