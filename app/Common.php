<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

use CodeIgniter\Database\MySQLi\Builder;
use CodeIgniter\Model;
use CodeIgniter\Database\RawSql;

if (!function_exists('isSafeDbIdentifier')) {
    /**
     * Ensures a value used as a database identifier (column/table name)
     * only contains the characters a real identifier can contain.
     */
    function isSafeDbIdentifier($identifier): bool
    {
        return is_string($identifier)
            && preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $identifier) === 1;
    }
}

if (!function_exists('toDatatableResult')) {

    function toDatatableResult(Model $model, ?array $inputs = null, $joins = null, $callback = null)
    {
        if ($joins)
            foreach ($joins as $key => $join)
                $model->join($join['table'], $join['cond'], $join['type'] ?? '', null);

        $total = $model->countAllResults(false);

        $dateRangeColumn = $inputs['date_range_column'] ?? null;
        if (
            isSafeDbIdentifier($dateRangeColumn)
            && (!empty($inputs['date_from']) || !empty($inputs['date_to']))
        ) {
            $model->groupStart();
            $model->where(new RawSql("DATE(" . $dateRangeColumn . ")" . ' >='), date('Y-m-d', strtotime($inputs['date_from'])));
            $model->where(new RawSql("DATE(" . $dateRangeColumn . ")" . ' <='),  date('Y-m-d', strtotime($inputs['date_to'])));
            $model->groupEnd();
        }

        if (isset($inputs['fields']) && is_array($inputs['fields'])) {
            foreach ($inputs['fields'] as $field => $val) {
                if (!isSafeDbIdentifier($field) || !is_scalar($val)) {
                    continue;
                }

                $val = trim((string) $val);

                if ($val === '') {
                    continue;
                }

                if (in_array($field, [
                    'type', 'user_id', 'payment_type', 'customer_id','unit_id','products.unit_id',
                    'supplier_id','purchases.supplier_id','sales.store_id','store_id',
                ], true)) {
                    $model->where($field, $val);
                } else {
                    $model->like($field, $val);
                }
            }
        }

        if (isset($inputs['columns']) && is_array($inputs['columns'])) {
            $searchValue = (string) ($inputs['search']['value'] ?? '');
            $model->groupStart();
            foreach ($inputs['columns'] as $col) {
                if (!isset($col['name']) || !isSafeDbIdentifier($col['name'])) {
                    continue;
                }
                $model->orLike($col['name'], trim($searchValue), 'both');
            }
            $model->groupEnd();
        }
        if (isset($inputs['order']) && is_array($inputs['order']) && isset($inputs['columns']) && is_array($inputs['columns'])) {
            foreach ($inputs['order'] as $order) {
                $column    = $inputs['columns'][$order['column'] ?? -1]['name'] ?? null;
                $direction = strtolower((string) ($order['dir'] ?? ''));

                if (isSafeDbIdentifier($column) && in_array($direction, ['asc', 'desc'], true)) {
                    $model->orderBy($column, $direction);
                }
            }
        }
        $length = 10;
        $start = 0;
        $filtered = $model->countAllResults(false);

        if (isset($inputs['length']) && isset($inputs['start'])) {
            $length = intval($inputs['length']);
            $start = intval($inputs['start']);
            $data = $model->findAll($length, $start);
        } else {
            $data = $model->findAll();
        }

        if ($callback)
            foreach ($data as $key => $item)
                $data[$key] = $callback($item);
        return  [
            'draw' => isset($inputs['draw']) ? $inputs['draw'] : 1,
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $data,
            'inputs' => $inputs,
        ];
    }
}

if (!function_exists('toBuilderDatatableResult')) {

    function toBuilderDatatableResult(Builder $model, ?array $inputs = null, $callback = null)
    {
        $total = $model->countAllResults(false);

        $dateRangeColumn = $inputs['date_range_column'] ?? null;
        if (
            isSafeDbIdentifier($dateRangeColumn)
            && (!empty($inputs['date_from']) || !empty($inputs['date_to']))
        ) {
            $model->groupStart();
            $model->where(new RawSql("DATE(" . $dateRangeColumn . ")" . ' >='), date('Y-m-d', strtotime($inputs['date_from'])));
            $model->where(new RawSql("DATE(" . $dateRangeColumn . ")" . ' <='),  date('Y-m-d', strtotime($inputs['date_to'])));
            $model->groupEnd();
        }

        if (isset($inputs['fields']) && is_array($inputs['fields'])) {
            foreach ($inputs['fields'] as $field => $val) {
                if (!isSafeDbIdentifier($field) || !is_scalar($val)) {
                    continue;
                }

                $val = trim((string) $val);

                if ($val === '') {
                    continue;
                }

                if (in_array($field, [
                    'type', 'user_id', 'payment_type',
                    'sales.type', 'sales.user_id', 'sales.payment_type',
                    'customer_id', 'customer_ledgers.customer_id', 'supplier_ledgers.supplier_id','sales.store_id',
                    'customer_legers.store_id','supplier_ledgers.store_id', 'supplier_id','purchases.supplier_id',
                    'store_id','unit_id','products.unit_id','saels.store_id','unit_id','products.unit_id',
                ], true)) {
                    $model->where($field, $val);
                } else {
                    $model->like($field, $val);
                }
            }
        }

        if (isset($inputs['columns']) && is_array($inputs['columns'])) {
            $searchValue = (string) ($inputs['search']['value'] ?? '');
            $model->groupStart();
            foreach ($inputs['columns'] as $col) {
                if (!isset($col['name']) || !isSafeDbIdentifier($col['name'])) {
                    continue;
                }
                $model->orLike($col['name'], trim($searchValue), 'both');
            }
            $model->groupEnd();
        }
        if (isset($inputs['order']) && is_array($inputs['order']) && isset($inputs['columns']) && is_array($inputs['columns'])) {
            foreach ($inputs['order'] as $order) {
                $column    = $inputs['columns'][$order['column'] ?? -1]['name'] ?? null;
                $direction = strtolower((string) ($order['dir'] ?? ''));

                if (isSafeDbIdentifier($column) && in_array($direction, ['asc', 'desc'], true)) {
                    $model->orderBy($column, $direction);
                }
            }
        }
        $length = 10;
        $start = 0;
        $filtered = $model->countAllResults(false);

        if (isset($inputs['length']) && isset($inputs['start'])) {
            $length = intval($inputs['length']);
            $start = intval($inputs['start']);
            $data = $model->get($length, $start)->getResult();
        } else {
            $data = $model->get()->getResult();
        }

        if ($callback)
            foreach ($data as $key => $item)
                $data[$key] = $callback($item);
        return  [
            'draw' => isset($inputs['draw']) ? $inputs['draw'] : 1,
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $data,
            'inputs' => $inputs,
        ];
    }
}

if (!function_exists('toSelect2Result')) {

    /**
     * @param Model $model
     * @param array $columns Columns to search for request
     * @param array $inputs Request input data
     * @param function $callback Callback to modify each result
     */
    function toSelect2Result(Model $model, array $columns, array $inputs, $select = "*", $joins = null): array
    {
        $term = isset($inputs['term']) ? $inputs['term'] : '';
        $take = 10;
        $page = isset($inputs['page']) ? $inputs['page'] : 1;
        $skip = ($page - 1) * $take;

        if (isset($inputs['filter']) && is_array($inputs['filter']))
            foreach ($inputs['filter'] as $field => $val)
                if (isSafeDbIdentifier($field) && is_scalar($val))
                    $model->where($field, $val);

        if ($joins)
            foreach ($joins as $key => $join)
                $model->join($join['table'], $join['cond'], $join['type'] ?? '', null);

        $total = $model->countAllResults(false);

        $model->select($select, false);
        $model->groupStart();
        foreach ($columns as $row) $model->orLike($row, $term);
        $model->groupEnd();
        $model->limit($take, $skip);

        if (isset($inputs['filter']) && is_array($inputs['filter']))
            foreach ($inputs['filter'] as $field => $val)
                if (isSafeDbIdentifier($field) && is_scalar($val))
                    $model->where($field, $val);

        $data = $model->findAll($take, $skip);

        return  [
            'results' => $data,
            'pagination' => [
                'more' => ($skip + $take < $total),
                'page' => intval($page),
                'totalRows' => $total,
                'totalPages' => intval($total / $take + ($total % $take > 0 ? 1 : 0)),
            ],
            'inputs' => $inputs,
        ];
    }
}

if (!function_exists('toSelect2BuilderResult')) {

    /**
     * @param Builder $model
     * @param array $columns Columns to search for request
     * @param array $inputs Request input data
     * @param function $callback Callback to modify each result
     */
    function toSelect2BuilderResult(Builder $model, array $columns, array $inputs, $select = "*", $joins = null, $countSelect = "*"): array
    {
        $term = isset($inputs['term']) ? $inputs['term'] : '';
        $take = 10;
        $page = isset($inputs['page']) ? $inputs['page'] : 1;
        $skip = ($page - 1) * $take;

        if (isset($inputs['filter']) && is_array($inputs['filter']))
            foreach ($inputs['filter'] as $field => $val)
                if (isSafeDbIdentifier($field) && is_scalar($val))
                    $model->where($field, $val);

        if ($joins)
            foreach ($joins as $key => $join)
                $model->join($join['table'], $join['cond'], $join['type'] ?? '', null);

        $total = $model->countAll(false);

        $model->select($select, false);
        $model->groupStart();
        foreach ($columns as $row) $model->orLike($row, $term);
        $model->groupEnd();
        $model->limit($take, $skip);

        if (isset($inputs['filter']) && is_array($inputs['filter']))
            foreach ($inputs['filter'] as $field => $val)
                if (isSafeDbIdentifier($field) && is_scalar($val))
                    $model->where($field, $val);

        if (isset($inputs['fields']) && is_array($inputs['fields'])) {
            foreach ($inputs['fields'] as $field => $val) {
                if (!isSafeDbIdentifier($field) || !is_scalar($val)) {
                    continue;
                }

                $val = trim((string) $val);

                if ($val === '') {
                    continue;
                }

                if (in_array($field, [
                    'type', 'user_id', 'payment_type',
                    'customer_id', 'customer_ledgers.customer_id', 'supplier_ledgers.supplier_id',
                    'customer_legers.store_id','supplier_ledgers.store_id', 'supplier_id'
                ], true)) {
                    $model->where($field, $val);
                } else {
                    $model->like($field, $val);
                }
            }
        }

        $data = $model->get()->getResult();

        return  [
            'results' => $data,
            'pagination' => [
                'more' => ($skip + $take < $total),
                'page' => intval($page),
                'totalRows' => $total,
                'totalPages' => intval($total / $take + ($total % $take > 0 ? 1 : 0)),
            ],
            'inputs' => $inputs,
        ];
    }
}

if (!function_exists('getActiveUrl')) {
    function getActiveUrl(string $match, $return = 'active')
    {
        return url_is($match) ? $return : null;
    }
}

if (!function_exists('report_money')) {
    function report_money($amount, int $decimals = 2): string
    {
        return number_format((float) $amount, $decimals);
    }
}

if (!function_exists('report_trend_badge')) {
    /**
     * Renders a period-over-period change badge.
     * Set $inverse to true for metrics where an increase is bad (e.g. expenses).
     */
    function report_trend_badge(?float $current, ?float $previous, bool $inverse = false): string
    {
        $change = \App\Libraries\ReportPeriod::change($current, $previous);

        if ($change === null) {
            return '<span class="trend-badge trend-up"><i class="fa fa-arrow-up"></i> New</span>';
        }

        if (abs($change) < 0.05) {
            return '<span class="trend-badge trend-flat"><i class="fa fa-minus"></i> 0%</span>';
        }

        $up    = $change > 0;
        $good  = $inverse ? ! $up : $up;
        $class = $good ? 'trend-up' : 'trend-down';
        $icon  = $up ? 'fa-arrow-up' : 'fa-arrow-down';

        return '<span class="trend-badge ' . $class . '"><i class="fa ' . $icon . '"></i> '
            . number_format(abs($change), 1) . '%</span>';
    }
}
