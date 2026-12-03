<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RolePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('roles.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'permissions' => ['sometimes', 'required', 'array', 'list', 'max:19'],
            'permissions.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('permissions', 'id')->whereIn('key', array_keys(config('inventory.permissions'))),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'permissions.array' => 'Daftar permission harus berupa pilihan yang valid.',
            'permissions.max' => 'Maksimal 19 permission.',
            'permissions.*.required' => 'Permission tidak valid.',
            'permissions.*.integer' => 'Permission tidak valid.',
            'permissions.*.distinct' => 'Permission tidak boleh berulang.',
            'permissions.*.exists' => 'Permission tidak tersedia.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $permissions = $this->input('permissions');

            if (is_array($permissions) && ! array_is_list($permissions)) {
                $validator->errors()->add('permissions', 'Daftar permission harus berupa pilihan yang valid.');
            }
        }];
    }
}
