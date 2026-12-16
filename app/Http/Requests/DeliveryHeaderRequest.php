<?php

namespace App\Http\Requests;

use App\Enums\HeaderMatchRule;
use App\Models\DeliveryHeader;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DeliveryHeaderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'destination' => mb_strtoupper(trim((string) $this->input('destination'))),
            'case_code' => mb_strtoupper(trim((string) $this->input('case_code'))),
            'box_no' => trim((string) $this->input('box_no')),
            'is_active' => $this->boolean('is_active'),
            'parts' => $this->parseParts((string) $this->input('parts_text')),
        ]);
    }

    /**
     * Textarea "PART NO | PART NAME" per baris → list part (part no unik, huruf besar).
     *
     * @return list<array{part_no: string, part_name: ?string}>
     */
    private function parseParts(string $text): array
    {
        $parts = [];

        foreach (preg_split('/\R/', $text) as $line) {
            [$partNo, $partName] = array_pad(array_map('trim', explode('|', $line, 2)), 2, null);
            $partNo = mb_strtoupper(str_replace(' ', '', (string) $partNo));

            if ($partNo !== '') {
                $parts[$partNo] = ['part_no' => $partNo, 'part_name' => $partName ? mb_strtoupper($partName) : null];
            }
        }

        return array_values($parts);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var DeliveryHeader|null $header */
        $header = $this->route('delivery_header');

        return [
            'destination' => ['required', 'string', 'max:10', 'alpha_num'],
            'case_code' => ['required', 'string', 'max:5', 'alpha_num'],
            'box_no' => [
                'required', 'string', 'max:5', 'regex:/^\d+$/',
                Rule::unique('delivery_headers')
                    ->where('destination', $this->input('destination'))
                    ->where('case_code', $this->input('case_code'))
                    ->ignore($header),
            ],
            'match_rule' => ['required', Rule::enum(HeaderMatchRule::class)],
            'note' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'parts' => ['required', 'array', 'min:1', 'max:20'],
            'parts.*.part_no' => ['required', 'string', 'max:30'],
            'parts.*.part_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Rule OR butuh minimal 2 part pilihan.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('match_rule') === HeaderMatchRule::Any->value && count($this->input('parts', [])) < 2) {
                    $validator->errors()->add('parts_text', 'Rule OR butuh minimal 2 part.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'box_no.unique' => 'Header dengan destination, case code & box no ini sudah ada.',
            'box_no.regex' => 'Box no hanya angka (mis. 108).',
            'parts.required' => 'Isi minimal 1 part (1 baris = 1 part).',
        ];
    }
}
