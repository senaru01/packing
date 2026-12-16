<?php

namespace App\Http\Requests;

use App\Enums\PackingLine;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'line' => ['nullable', Rule::enum(PackingLine::class)],
            // Export 7L hanya scan label internal.
            'ekanban' => ['required_unless:line,'.PackingLine::Export7l->value, 'nullable', 'string', 'max:255'],
            'label' => ['required', 'string', 'max:255'],
        ];
    }

    public function line(): PackingLine
    {
        return PackingLine::tryFrom((string) $this->validated('line')) ?? PackingLine::Adm;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ekanban.required' => 'Scan QR E-Kanban terlebih dahulu.',
            'label.required' => 'Scan QR Label internal terlebih dahulu.',
        ];
    }
}
