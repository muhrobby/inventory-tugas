<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $sortOptions = [
            'name_asc' => 'Nama A–Z', 'name_desc' => 'Nama Z–A',
            'stock_asc' => 'Stok terendah', 'stock_desc' => 'Stok tertinggi',
            'newest' => 'Terbaru', 'oldest' => 'Terlama',
        ];
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:150'],
            'per_page' => ['sometimes', 'integer', Rule::in([5, 10, 20, 50])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'sort' => ['nullable', 'string', Rule::in(array_keys($sortOptions))],
            'status' => ['nullable', 'string', Rule::in(['safe', 'low', 'out'])],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'supplier_id' => ['nullable', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === 'none') {
                    return;
                }

                if (! is_scalar($value) || ! ctype_digit((string) $value) || ! DB::table('suppliers')->where('id', $value)->exists()) {
                    $fail('Supplier tidak valid.');
                }
            }],
        ], ['in' => 'Pilihan :attribute tidak valid.', 'integer' => ':attribute harus berupa bilangan bulat.', 'exists' => 'Pilihan :attribute tidak tersedia.']);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            return redirect()->route('products.index')->withErrors($validator);
        }

        $filters = array_filter($validator->validated(), fn ($value, $key): bool => $key !== 'page' && $value !== null && $value !== '', ARRAY_FILTER_USE_BOTH);
        $filters['q'] = trim($filters['q'] ?? '');
        $filters['sort'] = $filters['sort'] ?? 'name_asc';
        $filters['per_page'] = (int) ($filters['per_page'] ?? 10);
        $search = $filters['q'];
        $query = DB::table('products')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'products.supplier_id')
            ->select('products.*', 'categories.name as category_name', 'suppliers.name as supplier_name');
        $total = DB::table('products')->count();

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('products.sku', 'like', '%'.$search.'%')->orWhere('products.name', 'like', '%'.$search.'%');
            });
        }

        if (isset($filters['category_id'])) {
            $query->where('products.category_id', $filters['category_id']);
        }

        if (isset($filters['supplier_id'])) {
            $filters['supplier_id'] === 'none'
                ? $query->whereNull('products.supplier_id')
                : $query->where('products.supplier_id', $filters['supplier_id']);
        }

        match ($filters['status'] ?? '') {
            'safe' => $query->whereColumn('products.stock', '>', 'products.minimum_stock'),
            'low' => $query->where('products.stock', '>', 0)->whereColumn('products.stock', '<=', 'products.minimum_stock'),
            'out' => $query->where('products.stock', 0),
            default => null,
        };

        [$column, $direction] = [
            'name_asc' => ['products.name', 'asc'], 'name_desc' => ['products.name', 'desc'],
            'stock_asc' => ['products.stock', 'asc'], 'stock_desc' => ['products.stock', 'desc'],
            'newest' => ['products.created_at', 'desc'], 'oldest' => ['products.created_at', 'asc'],
        ][$filters['sort']];
        $products = $query->orderBy($column, $direction)->orderBy('products.id')
            ->paginate($filters['per_page'])->appends($filters);
        $fields = [
            'status' => ['label' => 'Status', 'options' => ['safe' => 'Aman', 'low' => 'Menipis', 'out' => 'Habis']],
            'category_id' => ['label' => 'Kategori', 'options' => DB::table('categories')->orderBy('name')->pluck('name', 'id')->all()],
            'supplier_id' => ['label' => 'Supplier', 'options' => ['none' => 'Tanpa supplier'] + DB::table('suppliers')->orderBy('name')->pluck('name', 'id')->all()],
        ];

        return view('products.index', compact('products', 'search', 'filters', 'fields', 'sortOptions', 'total'));
    }

    public function create(): View
    {
        return view('products.form', [
            'product' => null,
            'categories' => DB::table('categories')->select('id', 'name')->orderBy('name')->get(),
            'suppliers' => DB::table('suppliers')->select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function edit(int $product): View
    {
        $record = DB::table('products')->where('id', $product)->first();
        abort_if($record === null, 404);

        return view('products.form', [
            'product' => $record,
            'categories' => DB::table('categories')->select('id', 'name')->orderBy('name')->get(),
            'suppliers' => DB::table('suppliers')->select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        try {
            DB::table('products')->insert(array_merge($request->validated(), [
                'created_at' => now(), 'updated_at' => now(),
            ]));
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['sku' => 'SKU sudah digunakan.']);
        }

        return redirect()->route($request->user()->can('products.view') ? 'products.index' : 'products.create')
            ->with('status', 'Barang berhasil ditambahkan.');
    }

    public function update(ProductRequest $request, int $product): RedirectResponse
    {
        try {
            DB::table('products')->where('id', $product)->update(array_merge($request->validated(), [
                'updated_at' => now(),
            ]));
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['sku' => 'SKU sudah digunakan.']);
        }

        return $request->user()->can('products.view')
            ? redirect()->route('products.index')->with('status', 'Barang berhasil diperbarui.')
            : redirect()->route('products.edit', $product)->with('status', 'Barang berhasil diperbarui.');
    }

    public function destroy(int $product): RedirectResponse|Response
    {
        $deleted = DB::table('products')->where('id', $product)->delete();
        abort_if($deleted === 0, 404);

        return auth()->user()->can('products.view')
            ? redirect()->route('products.index')->with('status', 'Barang berhasil dihapus.')
            : response('', 204);
    }
}
