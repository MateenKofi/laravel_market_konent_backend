<?php

namespace App\Filters\v1\Users;

use App\Filters\Base\BaseFilter;
use Illuminate\Database\Eloquent\Builder;

class UserFilter extends BaseFilter
{
    protected $safeParams = [
        'name' => ['eq', 'like'],
        'email' => ['eq', 'like'],
        'role' => ['eq'],
        'status' => ['eq'],
        'phone' => ['eq', 'like'],
    ];

    protected $columnMap = [
        'email' => 'email',
        'name' => 'name',
        'phone' => 'phone',
    ];

    protected $operatorMap = [
        'eq' => '=',
        'like' => 'LIKE',
        'ne' => '!=',
        'gt' => '>',
        'lt' => '<',
        'gte' => '>=',
        'lte' => '<=',
    ];

    /**
     * Apply role-based filtering
     */
    public function filterRole(Builder $query, $value)
    {
        return $query->where('role', '=', $value);
    }

    /**
     * Apply status filtering
     */
    public function filterStatus(Builder $query, $value)
    {
        return $query->where('status', '=', $value);
    }

    /**
     * Filter users by verification status (for providers)
     */
    public function filterVerificationStatus(Builder $query, $value)
    {
        return $query->whereHas('provider', function ($q) use ($value) {
            $q->where('verification_status', '=', $value);
        });
    }

    /**
     * Filter providers by business type
     */
    public function filterBusinessType(Builder $query, $value)
    {
        return $query->whereHas('provider', function ($q) use ($value) {
            $q->where('business_type', 'like', '%' . $value . '%');
        });
    }
}
