<?php

namespace App\Http\Controllers;

use App\Http\Requests\RolePermissionRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $sortOptions = ['name_asc' => 'Nama A–Z', 'name_desc' => 'Nama Z–A'];
        $permissionKeys = array_keys(config('inventory.permissions'));
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:150'],
            'sort' => ['nullable', 'string', Rule::in(array_keys($sortOptions))],
            'role_id' => ['nullable', 'integer', Rule::exists('roles', 'id')->whereIn('name', ['Admin', 'Staff', 'Manager'])],
            'permission_id' => ['nullable', 'integer', Rule::exists('permissions', 'id')->whereIn('key', $permissionKeys)],
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            return redirect()->route('roles.index')->withErrors($validator);
        }
        $filters = array_filter($validator->validated(), fn ($value): bool => $value !== null && $value !== '');
        $filters['q'] = trim($filters['q'] ?? '');
        $filters['sort'] = $filters['sort'] ?? 'name_asc';
        $query = DB::table('roles')->whereIn('name', ['Admin', 'Staff', 'Manager']);
        $total = (clone $query)->count();
        if ($filters['q'] !== '') {
            $query->where('name', 'like', '%'.$filters['q'].'%');
        }
        if (isset($filters['role_id'])) {
            $query->where('roles.id', $filters['role_id']);
        }
        if (isset($filters['permission_id'])) {
            $permission = $filters['permission_id'];
            $query->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('role_permissions')
                ->whereColumn('role_permissions.role_id', 'roles.id')->where('permission_id', $permission));
        }
        $roles = $query->orderBy('name', $filters['sort'] === 'name_desc' ? 'desc' : 'asc')->orderBy('id')->get(['id', 'name']);
        $fields = [
            'role_id' => ['label' => 'Role', 'options' => DB::table('roles')->whereIn('name', ['Admin', 'Staff', 'Manager'])->orderBy('name')->pluck('name', 'id')->all()],
            'permission_id' => ['label' => 'Memiliki permission', 'options' => DB::table('permissions')->whereIn('key', $permissionKeys)->orderBy('label')->pluck('label', 'id')->all()],
        ];

        return view('roles.index', compact('roles', 'filters', 'sortOptions', 'fields', 'total'));
    }

    public function edit(int $role): View
    {
        $record = DB::table('roles')->where('id', $role)->whereIn('name', ['Admin', 'Staff', 'Manager'])->first();
        abort_if($record === null, 404);

        $permissions = DB::table('permissions')->whereIn('key', array_keys(config('inventory.permissions')))->orderBy('id')->get();
        $selected = DB::table('role_permissions')->where('role_id', $role)->pluck('permission_id')->map(fn ($id): int => (int) $id)->all();
        $protected = $record->name === 'Admin'
            ? $permissions->whereIn('key', ['roles.view', 'roles.update'])->pluck('id')->map(fn ($id): int => (int) $id)->all()
            : [];

        return view('roles.edit', [
            'role' => $record,
            'groups' => $permissions->groupBy(fn ($permission): string => explode('.', $permission->key)[0]),
            'selected' => $selected,
            'protected' => $protected,
        ]);
    }

    public function update(RolePermissionRequest $request, int $role): RedirectResponse|Response
    {
        $ids = array_map('intval', $request->validated('permissions', []));

        DB::transaction(function () use ($role, &$ids): void {
            $record = DB::table('roles')->where('id', $role)->whereIn('name', ['Admin', 'Staff', 'Manager'])->lockForUpdate()->first();
            abort_if($record === null, 404);

            if ($record->name === 'Admin') {
                $protected = DB::table('permissions')->whereIn('key', ['roles.view', 'roles.update'])->pluck('id')->all();
                abort_unless(count($protected) === 2, 503, 'Konfigurasi permission Admin belum lengkap.');
                $ids = array_values(array_unique(array_merge($ids, array_map('intval', $protected))));
            }

            DB::table('role_permissions')->where('role_id', $role)->delete();

            if ($ids !== []) {
                DB::table('role_permissions')->insert(array_map(fn (int $id): array => ['role_id' => $role, 'permission_id' => $id], $ids));
            }
        });

        return $request->user()->can('roles.view')
            ? redirect()->route('roles.edit', $role)->with('status', 'Permission role berhasil diperbarui.')
            : response('', 204);
    }
}
