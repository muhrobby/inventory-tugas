<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $sortOptions = ['name_asc' => 'Nama A–Z', 'name_desc' => 'Nama Z–A', 'newest' => 'Terbaru', 'oldest' => 'Terlama'];
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:150'], 'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', Rule::in([5, 10, 20, 50])],
            'sort' => ['nullable', 'string', Rule::in(array_keys($sortOptions))],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'account' => ['nullable', 'string', Rule::in(['mine', 'others'])],
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            return redirect()->route('users.index')->withErrors($validator);
        }
        $filters = array_filter($validator->validated(), fn ($value, $key): bool => $key !== 'page' && $value !== null && $value !== '', ARRAY_FILTER_USE_BOTH);
        $filters['q'] = trim($filters['q'] ?? '');
        $filters['per_page'] = (int) ($filters['per_page'] ?? 10);
        $filters['sort'] = $filters['sort'] ?? 'name_asc';
        $query = DB::table('users')->join('roles', 'roles.id', '=', 'users.role_id')
            ->select('users.id', 'users.name', 'users.email', 'users.role_id', 'roles.name as role_name');
        $total = DB::table('users')->count();
        if ($filters['q'] !== '') {
            $needle = '%'.$filters['q'].'%';
            $query->where(fn (Builder $query) => $query->where('users.name', 'like', $needle)->orWhere('users.email', 'like', $needle));
        }
        if (isset($filters['role_id'])) {
            $query->where('users.role_id', $filters['role_id']);
        }
        if (isset($filters['account'])) {
            $query->where('users.id', $filters['account'] === 'mine' ? '=' : '<>', $request->user()->id);
        }
        [$column, $direction] = ['name_asc' => ['users.name', 'asc'], 'name_desc' => ['users.name', 'desc'], 'newest' => ['users.created_at', 'desc'], 'oldest' => ['users.created_at', 'asc']][$filters['sort']];
        $users = $query->orderBy($column, $direction)->orderBy('users.id')->paginate($filters['per_page'])->appends($filters);
        $fields = [
            'role_id' => ['label' => 'Role', 'options' => DB::table('roles')->orderBy('name')->pluck('name', 'id')->all()],
            'account' => ['label' => 'Akun', 'options' => ['mine' => 'Akun saya', 'others' => 'Akun lainnya']],
        ];

        return view('users.index', compact('users', 'filters', 'sortOptions', 'fields', 'total'));
    }

    public function create(): View
    {
        return view('users.form', ['account' => null, 'roles' => DB::table('roles')->select('id', 'name')->orderBy('id')->get()]);
    }

    public function edit(int $user): View
    {
        $account = DB::table('users')->select('id', 'name', 'email', 'role_id')->where('id', $user)->first();
        abort_if($account === null, 404);

        return view('users.form', ['account' => $account, 'roles' => DB::table('roles')->select('id', 'name')->orderBy('id')->get()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        try {
            DB::table('users')->insert(array_merge($data, ['created_at' => now(), 'updated_at' => now()]));
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => 'Email sudah digunakan.']);
        }

        return redirect()->route($request->user()->can('users.view') ? 'users.index' : 'users.create')
            ->with('status', 'Pengguna berhasil ditambahkan.');
    }

    public function update(UserRequest $request, int $user): RedirectResponse
    {
        $before = DB::table('users')->where('id', $user)->first();
        abort_if($before === null, 404);
        $data = $request->validated();
        $passwordChanged = filled($data['password'] ?? null);
        if ($passwordChanged) {
            $data['password'] = Hash::make($data['password']);
            $data['remember_token'] = null;
        } else {
            unset($data['password']);
        }
        try {
            DB::table('users')->where('id', $user)->update(array_merge($data, ['updated_at' => now()]));
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => 'Email sudah digunakan.']);
        }

        if ($user === (int) $request->user()->id && ($passwordChanged || (int) $before->role_id !== (int) $data['role_id'])) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Akun diperbarui. Silakan masuk kembali.');
        }

        return $request->user()->can('users.view')
            ? redirect()->route('users.index')->with('status', 'Pengguna berhasil diperbarui.')
            : redirect()->route('users.edit', $user)->with('status', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(int $user): RedirectResponse|Response|JsonResponse
    {
        if ($user === (int) auth()->id()) {
            $message = 'Akun yang sedang digunakan tidak dapat dihapus.';

            return auth()->user()->can('users.view')
                ? redirect()->route('users.index')->withErrors(['user' => $message])
                : response()->json(['message' => $message], 422);
        }

        $deleted = DB::table('users')->where('id', $user)->delete();
        abort_if($deleted === 0, 404);

        return auth()->user()->can('users.view')
            ? redirect()->route('users.index')->with('status', 'Pengguna berhasil dihapus.')
            : response('', 204);
    }
}
