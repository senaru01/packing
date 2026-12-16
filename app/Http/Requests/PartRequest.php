<?php

namespace App\Http\Requests;

use App\Enums\PackingLine;
use App\Models\Part;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PartRequest extends FormRequest
{
    public const MAX_KEYPOINTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'line' => $this->input('line', PackingLine::Adm->value),
            'part_no' => mb_strtoupper(trim((string) $this->input('part_no'))),
            'kanban_code' => filled($this->input('kanban_code')) ? str_replace(' ', '', mb_strtoupper(trim((string) $this->input('kanban_code')))) : null,
            'adm_code' => $this->input('adm_code') ?: '-00-KZ',
            'label_pattern' => mb_strtoupper(trim((string) ($this->input('label_pattern') ?: $this->input('part_no')))),
            'is_active' => $this->boolean('is_active'),
            'ships_without_header' => $this->boolean('ships_without_header'),
            'rack_address' => filled($this->input('rack_address')) ? mb_strtoupper(trim((string) $this->input('rack_address'))) : null,
        ]);

        // TMMIN: jumlah tag tidak diisi manual, selalu qty ÷ qty special (ADM tetap manual seperti Excel ADM).
        if ($this->input('line') === PackingLine::Tmmin->value) {
            $this->merge([
                'tag_count' => Part::splitTagCount((int) $this->input('qty_per_box'), (int) $this->input('special_packing_qty')),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isAdm = $this->input('line') === PackingLine::Adm->value;

        return [
            'line' => ['required', Rule::enum(PackingLine::class)->only(PackingLine::masterLines())],
            // ADM dicari dari part no (harus unik per line); TMMIN dicari dari kode kanban, part no boleh kembar.
            'part_no' => array_filter([
                'required', 'string', 'max:30',
                $isAdm ? Rule::unique('parts', 'part_no')->where('line', PackingLine::Adm->value)->ignore($this->route('part')) : null,
            ]),
            'kanban_code' => [
                Rule::requiredIf(! $isAdm), 'nullable', 'string', 'max:30',
                Rule::unique('parts', 'kanban_code')->ignore($this->route('part')),
            ],
            'adm_code' => ['required', 'string', 'max:20'],
            'dock' => ['nullable', 'string', 'max:10'],
            'part_name' => ['nullable', 'string', 'max:255'],
            'unique_no' => ['nullable', 'string', 'max:30'],
            'label_pattern' => ['required', 'string', 'max:40'],
            'qty_per_box' => ['required', 'integer', 'min:0'],
            'box_type' => ['nullable', 'string', 'max:30'],
            'customer' => ['required', 'string', 'max:50'],
            'cycle_time_seconds' => ['required', 'integer', 'min:0', 'max:3600'],
            'unique_step' => ['nullable', 'string', 'max:20'],
            'special_packing_qty' => ['nullable', 'integer', 'min:1'],
            'special_packing_type' => ['nullable', 'string', 'max:50'],
            'anti_rust_oil' => ['nullable', Rule::in(['SEBELUM PACKING', 'SESUDAH PACKING'])],
            'tag_count' => ['required', 'integer', 'min:0', 'max:99'],
            'stock_min' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'stock_max' => ['nullable', 'integer', 'min:0', 'max:100000', 'gte:stock_min'],
            'rack_address' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
            'ships_without_header' => ['boolean'],
            'illustration_file' => ['nullable', 'image', 'max:10240'],
            'keypoints' => ['array', 'max:'.self::MAX_KEYPOINTS],
            'keypoints.*.material' => ['nullable', 'string', 'max:100'],
            'keypoints.*.packing_type' => ['nullable', 'string', 'max:50'],
            'keypoints.*.qty' => ['nullable', 'integer', 'min:0'],
            'keypoints.*.image_file' => ['nullable', 'image', 'max:10240'],
            'keypoints.*.remove_image' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'part_no' => 'Part No',
            'kanban_code' => 'Kode Kanban TMMIN',
            'label_pattern' => 'Part No Label',
            'qty_per_box' => 'Qty/Box',
            'cycle_time_seconds' => 'Cycle Time',
            'illustration_file' => 'Gambar Ilustrasi',
            'stock_min' => 'Stok Min',
            'stock_max' => 'Stok Max',
            'rack_address' => 'Alamat Rak',
            'keypoints.*.image_file' => 'Gambar Keypoint',
        ];
    }
}
