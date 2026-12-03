<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can($this->isMethod('POST') ? 'suppliers.create' : 'suppliers.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->route('supplier') !== null) {
            abort_unless(DB::table('suppliers')->where('id', $this->route('supplier'))->exists(), 404);
        }

        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'Nama supplier', 'phone' => 'Nomor telepon', 'address' => 'Alamat'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max.string' => ':attribute maksimal :max karakter.',
        ];
    }
}
