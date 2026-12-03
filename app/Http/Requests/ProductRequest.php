<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can($this->isMethod('POST') ? 'products.create' : 'products.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $unique = Rule::unique('products', 'sku');
        if ($this->route('product') !== null) {
            $product = DB::table('products')->where('id', $this->route('product'))->first();
            abort_if($product === null, 404);
            $unique->ignore($product->id);
        }

        return [
            'sku' => ['required', 'string', 'max:50', $unique],
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'minimum_stock' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'description' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'sku' => 'SKU', 'name' => 'nama barang', 'category_id' => 'kategori',
            'supplier_id' => 'supplier', 'price' => 'harga', 'stock' => 'stok',
            'minimum_stock' => 'stok minimum', 'description' => 'deskripsi',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.',
            'integer' => ':attribute harus berupa bilangan bulat.', 'numeric' => ':attribute harus berupa angka.',
            'min.numeric' => ':attribute minimal :min.', 'max.numeric' => ':attribute maksimal :max.',
            'max.string' => ':attribute maksimal :max karakter.',
            'exists' => ':attribute tidak tersedia. Pilih data yang ada.',
            'unique' => ':attribute sudah digunakan.', 'decimal' => ':attribute maksimal dua angka desimal.',
        ];
    }
}
