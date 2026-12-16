<?php

namespace Database\Factories;

use App\Enums\PackingLine;
use App\Models\Part;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Part>
 */
class PartFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $partNo = fake()->unique()->numerify('#####').'-BZ'.fake()->numerify('###');

        return [
            'line' => PackingLine::Adm,
            'part_no' => $partNo,
            'adm_code' => '-00-KZ',
            'part_name' => mb_strtoupper(fake()->words(3, true)),
            'unique_no' => '-',
            'label_pattern' => $partNo,
            'qty_per_box' => fake()->randomElement([10, 20, 50, 100]),
            'box_type' => fake()->randomElement(['TN-6', 'OC-13D', '113-A']),
            'customer' => 'PT ADM',
            'cycle_time_seconds' => 0,
            'unique_step' => fake()->bothify('?####'),
            'tag_count' => 0,
            'is_active' => true,
        ];
    }

    /**
     * Part TMMIN CEVD: dicari dari kode kanban (part no tanpa "-" + "00" + kode dock).
     */
    public function tmmin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'line' => PackingLine::Tmmin,
            'kanban_code' => str_replace('-', '', $attributes['part_no']).'0052',
            'dock' => '7L',
            'customer' => 'PT TMMIN',
        ]);
    }

    public function withSpecialPacking(int $tags = 2): static
    {
        return $this->state(fn (array $attributes): array => [
            'special_packing_qty' => 5,
            'special_packing_type' => 'POLLY BAG',
            'tag_count' => $tags,
        ]);
    }
}
