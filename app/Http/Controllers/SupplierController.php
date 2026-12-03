<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupplierController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $sortOptions = ['name_asc' => 'Nama A–Z', 'name_desc' => 'Nama Z–A', 'newest' => 'Terbaru', 'oldest' => 'Terlama', 'products_desc' => 'Barang terbanyak', 'products_asc' => 'Barang tersedikit'];
        $validator = Validator::make($request->query(), ['q' => ['nullable', 'string', 'max:150'], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', Rule::in([5, 10, 20, 50])], 'sort' => ['nullable', 'string', Rule::in(array_keys($sortOptions))], 'usage' => ['nullable', 'string', Rule::in(['used', 'unused'])], 'phone_state' => ['nullable', 'string', Rule::in(['filled', 'empty'])], 'address_state' => ['nullable', 'string', Rule::in(['filled', 'empty'])]]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            return redirect()->route('suppliers.index')->withErrors($validator);
        }
        $filters = array_filter($validator->validated(), fn ($value, $key): bool => $key !== 'page' && $value !== null && $value !== '', ARRAY_FILTER_USE_BOTH);
        $filters['q'] = trim($filters['q'] ?? '');
        $filters['per_page'] = (int) ($filters['per_page'] ?? 10);
        $filters['sort'] = $filters['sort'] ?? 'name_asc';
        $query = DB::table('suppliers')->select('suppliers.*')->selectSub(DB::table('products')->selectRaw('COUNT(*)')->whereColumn('products.supplier_id', 'suppliers.id'), 'products_count');
        $total = DB::table('suppliers')->count();
        if ($filters['q'] !== '') {
            $needle = '%'.$filters['q'].'%';
            $query->where(fn (Builder $query) => $query->where('suppliers.name', 'like', $needle)->orWhere('suppliers.phone', 'like', $needle)->orWhere('suppliers.address', 'like', $needle));
        }
        if (isset($filters['usage'])) {
            $query->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('products')->whereColumn('products.supplier_id', 'suppliers.id'), 'and', $filters['usage'] === 'unused');
        }
        foreach (['phone', 'address'] as $column) {
            if (isset($filters[$column.'_state'])) {
                $query->whereRaw("TRIM(COALESCE(suppliers.$column, '')) ".($filters[$column.'_state'] === 'empty' ? '=' : '<>')." ''");
            }
        }
        [$column, $direction] = ['name_asc' => ['suppliers.name', 'asc'], 'name_desc' => ['suppliers.name', 'desc'], 'newest' => ['suppliers.created_at', 'desc'], 'oldest' => ['suppliers.created_at', 'asc'], 'products_desc' => ['products_count', 'desc'], 'products_asc' => ['products_count', 'asc']][$filters['sort']];

        return view('suppliers.index', ['suppliers' => $query->orderBy($column, $direction)->orderBy('suppliers.id')->paginate($filters['per_page'])->appends($filters), 'filters' => $filters, 'sortOptions' => $sortOptions, 'total' => $total, 'fields' => ['usage' => ['label' => 'Penggunaan', 'options' => ['used' => 'Digunakan barang', 'unused' => 'Belum digunakan']], 'phone_state' => ['label' => 'Telepon', 'options' => ['filled' => 'Terisi', 'empty' => 'Belum diisi']], 'address_state' => ['label' => 'Alamat', 'options' => ['filled' => 'Terisi', 'empty' => 'Belum diisi']]]]);
    }

    public function create(): View
    {
        return view('suppliers.form', ['supplier' => null]);
    }

    public function edit(int $supplier): View
    {
        $record = DB::table('suppliers')->where('id', $supplier)->first();
        abort_if($record === null, 404);

        return view('suppliers.form', ['supplier' => $record]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        DB::table('suppliers')->insert(array_merge($request->validated(), ['created_at' => now(), 'updated_at' => now()]));

        return redirect()->route($request->user()->can('suppliers.view') ? 'suppliers.index' : 'suppliers.create')
            ->with('status', 'Supplier berhasil ditambahkan.');
    }

    public function update(SupplierRequest $request, int $supplier): RedirectResponse
    {
        DB::table('suppliers')->where('id', $supplier)->update(array_merge($request->validated(), ['updated_at' => now()]));

        return $request->user()->can('suppliers.view')
            ? redirect()->route('suppliers.index')->with('status', 'Supplier berhasil diperbarui.')
            : redirect()->route('suppliers.edit', $supplier)->with('status', 'Supplier berhasil diperbarui.');
    }

    public function destroy(int $supplier): RedirectResponse|Response|JsonResponse
    {
        abort_unless(DB::table('suppliers')->where('id', $supplier)->exists(), 404);
        if (DB::table('products')->where('supplier_id', $supplier)->exists()) {
            return $this->supplierInUse();
        }

        try {
            $deleted = DB::table('suppliers')->where('id', $supplier)->delete();
        } catch (QueryException $exception) {
            $driver = DB::connection()->getDriverName();
            $code = (int) ($exception->errorInfo[1] ?? 0);
            $foreignKeyConflict = ($driver === 'mysql' && $code === 1451)
                || ($driver === 'sqlite' && $code === 19 && str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed'));
            if (! $foreignKeyConflict) {
                throw $exception;
            }

            return $this->supplierInUse();
        }

        abort_if($deleted === 0, 404);

        return auth()->user()->can('suppliers.view')
            ? redirect()->route('suppliers.index')->with('status', 'Supplier berhasil dihapus.')
            : response('', 204);
    }

    private function supplierInUse(): RedirectResponse|JsonResponse
    {
        $message = 'Supplier masih digunakan oleh barang dan tidak dapat dihapus.';

        return auth()->user()->can('suppliers.view')
            ? redirect()->route('suppliers.index')->withErrors(['supplier' => $message])
            : response()->json(['message' => $message], 422);
    }
}
