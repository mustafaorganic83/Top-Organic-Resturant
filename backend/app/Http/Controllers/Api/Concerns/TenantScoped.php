<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait TenantScoped
{
    protected function applyTenant(Builder $query, Request $request, string $column = 'restaurant_id'): Builder
    {
        $user = $request->user();
        if ($user && !$user->isSuperAdmin() && $user->restaurant_id) {
            $query->where($column, $user->restaurant_id);
        } elseif ($request->filled('restaurant_id')) {
            $query->where($column, $request->integer('restaurant_id'));
        }
        return $query;
    }

    protected function applyBranch(Builder $query, Request $request, string $column = 'branch_id'): Builder
    {
        $user = $request->user();
        if ($request->filled('branch_id')) {
            $query->where($column, $request->integer('branch_id'));
            return $query;
        }
        if ($user && !$user->isSuperAdmin()) {
            $branchIds = $user->branches()->pluck('branches.id');
            if ($branchIds->isNotEmpty()) {
                $query->whereIn($column, $branchIds);
            }
        }
        return $query;
    }

    protected function tenantId(Request $request): ?int
    {
        $user = $request->user();
        return $user?->restaurant_id ?? $request->integer('restaurant_id');
    }
}
