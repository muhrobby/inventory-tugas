<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can($this->isMethod('POST') ? 'users.create' : 'users.update') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $unique = Rule::unique('users', 'email');
        if ($this->route('user') !== null) {
            $account = DB::table('users')->where('id', $this->route('user'))->first();
            abort_if($account === null, 404);
            $unique->ignore($account->id);
        }

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', $unique],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => [$this->isMethod('POST') ? 'required' : 'nullable', 'string', 'min:12', 'max:72',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail('Password maksimal 72 byte.');
                    }
                }],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'Nama', 'email' => 'Email', 'role_id' => 'Role', 'password' => 'Password'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'email' => 'Format email tidak valid.',
            'integer' => ':attribute tidak valid.',
            'exists' => 'Role tidak tersedia. Pilih role yang ada.',
            'unique' => 'Email sudah digunakan.',
            'min.string' => ':attribute minimal :min karakter.',
            'max.string' => ':attribute maksimal :max karakter.',
        ];
    }
}
