<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OperatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nik' => trim((string) $this->input('nik')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $operator = $this->route('operator');
        $needsPin = $this->input('role') !== Role::Operator->value && ! $operator?->pin;
        $isEditingSelf = $operator?->is($this->user()) ?? false;

        return [
            'nik' => ['required', 'string', 'max:20', Rule::unique('users', 'nik')->ignore($operator)],
            'name' => ['required', 'string', 'max:100'],
            'role' => $isEditingSelf
                ? ['required', Rule::in([Role::SuperAdmin->value])]
                : ['required', Rule::enum(Role::class)],
            'pin' => [$needsPin ? 'required' : 'nullable', 'digits_between:4,8'],
            'photo_file' => ['nullable', 'image', 'max:5120'],
            'is_active' => $isEditingSelf ? ['accepted'] : ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pin.required' => 'Admin / Super Admin wajib punya PIN untuk membuka kunci abnormal.',
            'role.in' => 'Anda tidak bisa menurunkan level akses akun sendiri.',
            'is_active.accepted' => 'Anda tidak bisa menonaktifkan akun sendiri.',
        ];
    }
}
