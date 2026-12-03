<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $sortOptions = ['name_asc' => 'Nama A–Z', 'name_desc' => 'Nama Z–A', 'newest' => 'Terbaru', 'oldest' => 'Terlama', 'products_desc' => 'Barang terbanyak', 'products_asc' => 'Barang tersedikit'];
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:150'], 'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', Rule::in([5, 10, 20, 50])],
            'sort' => ['nullable', 'string', Rule::in(array_keys($sortOptions))],
            'usage' => ['nullable', 'string', Rule::in(['used', 'unused'])],
            'description_state' => ['nullable', 'string', Rule::in(['filled', 'empty'])],
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            return redirect()->route('categories.index')->withErrors($validator);
        }
        $filters = array_filter($validator->validated(), fn ($value, $key): bool => $key !== 'page' && $value !== null && $value !== '', ARRAY_FILTER_USE_BOTH);
        $filters['q'] = trim($filters['q'] ?? '');
        $filters['per_page'] = (int) ($filters['per_page'] ?? 10);
        $filters['sort'] = $filters['sort'] ?? 'name_asc';
        $query = DB::table('categories')->select('categories.*')->selectSub(DB::table('products')->selectRaw('COUNT(*)')->whereColumn('products.category_id', 'categories.id'), 'products_count');
        $total = DB::table('categories')->count();
        if ($filters['q'] !== '') {
            $needle = '%'.$filters['q'].'%';
            $query->where(fn (Builder $query) => $query->where('categories.name', 'like', $needle)->orWhere('categories.description', 'like', $needle));
        }
        if (isset($filters['usage'])) {
            $query->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('products')->whereColumn('products.category_id', 'categories.id'), 'and', $filters['usage'] === 'unused');
        }
        if (isset($filters['description_state'])) {
            $query->whereRaw("TRIM(COALESCE(categories.description, '')) ".($filters['description_state'] === 'empty' ? '=' : '<>')." ''");
        }
        [$column, $direction] = ['name_asc' => ['categories.name', 'asc'], 'name_desc' => ['categories.name', 'desc'], 'newest' => ['categories.created_at', 'desc'], 'oldest' => ['categories.created_at', 'asc'], 'products_desc' => ['products_count', 'desc'], 'products_asc' => ['products_count', 'asc']][$filters['sort']];

        return view('categories.index', ['categories' => $query->orderBy($column, $direction)->orderBy('categories.id')->paginate($filters['per_page'])->appends($filters), 'filters' => $filters, 'sortOptions' => $sortOptions, 'total' => $total, 'fields' => ['usage' => ['label' => 'Penggunaan', 'options' => ['used' => 'Digunakan barang', 'unused' => 'Belum digunakan']], 'description_state' => ['label' => 'Deskripsi', 'options' => ['filled' => 'Terisi', 'empty' => 'Belum diisi']]]]);
    }

    public function create(): View
    {
        return view('categories.form', ['category' => null]);
    }

    public function edit(int $category): View
    {
        $record = DB::table('categories')->where('id', $category)->first();
        abort_if($record === null, 404);

        return view('categories.form', ['category' => $record]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        try {
            DB::table('categories')->insert(array_merge($request->validated(), [
                'created_at' => now(), 'updated_at' => now(),
            ]));
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['name' => 'Nama kategori sudah digunakan.']);
        }

        return redirect()->route($request->user()->can('categories.view') ? 'categories.index' : 'categories.create')
            ->with('status', 'Kategori berhasil ditambahkan.');
    }

    public function update(CategoryRequest $request, int $category): RedirectResponse
    {
        try {
            DB::table('categories')->where('id', $category)->update(array_merge($request->validated(), [
                'updated_at' => now(),
            ]));
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['name' => 'Nama kategori sudah digunakan.']);
        }

        return $request->user()->can('categories.view')
            ? redirect()->route('categories.index')->with('status', 'Kategori berhasil diperbarui.')
            : redirect()->route('categories.edit', $category)->with('status', 'Kategori berhasil diperbarui.');
    }

    public function destroy(int $category): RedirectResponse|Response|JsonResponse
    {
        abort_unless(DB::table('categories')->where('id', $category)->exists(), 404);
        if (DB::table('products')->where('category_id', $category)->exists()) {
            return $this->categoryInUse();
        }

        try {
            $deleted = DB::table('categories')->where('id', $category)->delete();
        } catch (QueryException $exception) {
            $driver = DB::connection()->getDriverName();
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $foreignKeyConflict = ($driver === 'mysql' && $code === 1451)
                || ($driver === 'sqlite' && $code === 19 && str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed'));
            if (! $foreignKeyConflict) {
                throw $exception;
            }

            return $this->categoryInUse();
        }

        abort_if($deleted === 0, 404);

        return auth()->user()->can('categories.view')
            ? redirect()->route('categories.index')->with('status', 'Kategori berhasil dihapus.')
            : response('', 204);
    }

    private function categoryInUse(): RedirectResponse|JsonResponse
    {
        $message = 'Kategori masih digunakan oleh barang dan tidak dapat dihapus.';

        return auth()->user()->can('categories.view')
            ? redirect()->route('categories.index')->withErrors(['category' => $message])
            : response()->json(['message' => $message], 422);
    }
}
