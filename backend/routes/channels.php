<?php

use App\Models\Branch;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('branch.{branchId}', function ($user, $branchId) {
    return $user->isSuperAdmin()
        || $user->branches()->where('branches.id', $branchId)->exists()
        || $user->restaurant_id === optional(Branch::find($branchId))->restaurant_id;
});

Broadcast::channel('branch.{branchId}.kitchen', function ($user, $branchId) {
    return $user->isSuperAdmin()
        || $user->branches()->where('branches.id', $branchId)->exists();
});

Broadcast::channel('branch.{branchId}.pos', function ($user, $branchId) {
    return $user->isSuperAdmin()
        || $user->branches()->where('branches.id', $branchId)->exists();
});
