<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can($this->isMethod('POST') ? 'categories.create' : 'categories.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $unique = Rule::unique('categories', 'name');
        if ($this->route('category') !== null) {
            $category = DB::table('categories')->where('id', $this->route('category'))->first();
            abort_if($category === null, 404);
            $unique->ignore($category->id);
        }

        return [
            'name' => ['required', 'string', 'max:100', $unique],
            'description' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'Nama kategori', 'description' => 'Deskripsi'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max.string' => ':attribute maksimal :max karakter.',
            'unique' => 'Nama kategori sudah digunakan.',
        ];
    }
}
