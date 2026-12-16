<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WeighingPartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $partNo = mb_strtoupper(trim((string) $this->input('part_no')));

        $this->merge([
            'kanban_code' => str_replace(' ', '', mb_strtoupper(trim((string) $this->input('kanban_code')))),
            'part_no' => $partNo,
            'label_pattern' => mb_strtoupper(trim((string) ($this->input('label_pattern') ?: $partNo))),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kanban_code' => ['required', 'string', 'max:30', Rule::unique('weighing_parts', 'kanban_code')->ignore($this->route('weighing_part'))],
            'part_no' => ['required', 'string', 'max:30'],
            'part_name' => ['nullable', 'string', 'max:255'],
            'label_pattern' => ['required', 'string', 'max:40'],
            'qty_per_box' => ['required', 'integer', 'min:1'],
            'weight_per_box' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'weight_min' => ['required', 'numeric', 'min:0', 'lte:weight_max'],
            'weight_max' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'weight_per_pcs' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'image_file' => ['nullable', 'image', 'max:10240'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kanban_code' => 'Kode Kanban',
            'part_no' => 'Part No',
            'label_pattern' => 'Part No Label',
            'qty_per_box' => 'Qty/Box',
            'weight_per_box' => 'Berat Standar / Box',
            'weight_min' => 'Berat Min',
            'weight_max' => 'Berat Max',
            'weight_per_pcs' => 'Berat / Pcs',
            'image_file' => 'Gambar',
        ];
    }
}
