<?php

namespace App\Filters\Base;

use Illuminate\Http\Request;

abstract class BaseFilter
{
    protected $safeParams = [];
    protected $columnMap = [];
    protected $operatorMap = [];

    /**
     * Transform the request into a query builder
     */
    public function transform(Request $request)
    {
        $eloQuery = [];

        foreach ($this->safeParams as $param => $operators) {
            $query = $request->query($param);

            if (!isset($query)) {
                continue;
            }

            $column = $this->columnMap[$param] ?? $param;

            foreach ($operators as $operator) {
                if (isset($query[$operator])) {
                    $eloQuery[] = [$column, $this->operatorMap[$operator], $query[$operator]];
                }
            }
        }

        return $eloQuery;
    }
}
