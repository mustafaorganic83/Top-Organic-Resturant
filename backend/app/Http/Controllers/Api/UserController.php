<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    use TenantScoped;

    public function index(Request $request): JsonResponse
    {
        $query = User::query()->with('branches:id,name');

        $user = $request->user();
        if (!$user->isSuperAdmin()) {
            $query->where('restaurant_id', $user->restaurant_id);
        }
        if ($search = $request->input('search')) {
            $query->where(fn($q) => $q->where('name', 'ilike', "%$search%")->orWhere('email', 'ilike', "%$search%")->orWhere('phone', 'ilike', "%$search%"));
        }

        $users = $query->orderByDesc('id')->paginate($request->integer('per_page', 25));

        if ($user->restaurant_id) {
            setPermissionsTeamId($user->restaurant_id);
        }
        $users->getCollection()->transform(function (User $u) {
            $u->setAttribute('roles_names', $u->getRoleNames());
            return $u;
        });

        return response()->json($users);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $this->authorizeUser($request, $user);
        $user->load('branches');
        $user->setAttribute('roles_names', $user->getRoleNames());
        return response()->json(['user' => $user]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'string'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $tenantId = $this->tenantId($request);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'restaurant_id' => $tenantId,
            'is_active' => $data['is_active'] ?? true,
        ]);

        if ($tenantId) setPermissionsTeamId($tenantId);
        $user->syncRoles([$data['role']]);

        if (!empty($data['branch_ids'])) {
            $user->branches()->sync($data['branch_ids']);
        }

        return response()->json(['user' => $user->load('branches')], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorizeUser($request, $user);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'unique:users,email,' . $user->id],
            'phone' => ['sometimes', 'nullable', 'string'],
            'password' => ['sometimes', 'nullable', 'string', 'min:6'],
            'role' => ['sometimes', 'string'],
            'branch_ids' => ['sometimes', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (empty($data['password'])) unset($data['password']);

        $user->update(collect($data)->except(['role', 'branch_ids'])->toArray());

        if (!empty($data['role']) && $user->restaurant_id) {
            setPermissionsTeamId($user->restaurant_id);
            $user->syncRoles([$data['role']]);
        }
        if (isset($data['branch_ids'])) {
            $user->branches()->sync($data['branch_ids']);
        }

        return response()->json(['user' => $user->fresh('branches')]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorizeUser($request, $user);
        if ($user->id === $request->user()->id) {
            abort(422, 'لا يمكنك حذف نفسك');
        }
        $user->delete();
        return response()->json(['message' => 'تم الحذف بنجاح']);
    }

    private function authorizeUser(Request $request, User $user): void
    {
        $current = $request->user();
        if ($current->isSuperAdmin()) return;
        if ($user->restaurant_id !== $current->restaurant_id) {
            abort(403, 'غير مسموح');
        }
    }
}
