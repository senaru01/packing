<?php

namespace Database\Factories;

use App\Models\WeighingPart;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeighingPart>
 */
class WeighingPartFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $partNo = fake()->unique()->numerify('#####').'-KK'.fake()->numerify('###');
        $qty = fake()->randomElement([30, 50, 100]);
        $perPcs = fake()->randomFloat(3, 10, 300);
        $standard = round($qty * $perPcs, 2);

        return [
            'kanban_code' => str_replace('-', '', $partNo).'0062',
            'part_no' => $partNo,
            'part_name' => mb_strtoupper(fake()->words(3, true)),
            'label_pattern' => $partNo,
            'qty_per_box' => $qty,
            'weight_per_box' => $standard,
            'weight_min' => round($standard * 0.997, 2),
            'weight_max' => round($standard * 1.003, 2),
            'weight_per_pcs' => $perPcs,
            'is_active' => true,
        ];
    }
}
