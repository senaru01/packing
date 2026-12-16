<?php

namespace Database\Factories;

use App\Enums\HeaderMatchRule;
use App\Models\DeliveryHeader;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryHeader>
 */
class DeliveryHeaderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'destination' => '811C',
            'case_code' => 'C4',
            'box_no' => fake()->unique()->numerify('1##'),
            'match_rule' => HeaderMatchRule::All,
            'note' => null,
            'is_active' => true,
        ];
    }

    /**
     * Header OR: cukup 1 kanban child dari salah satu part.
     */
    public function anyPart(): static
    {
        return $this->state(fn (array $attributes): array => ['match_rule' => HeaderMatchRule::Any]);
    }

    /**
     * @param  list<string>  $partNos
     */
    public function withParts(array $partNos): static
    {
        return $this->afterCreating(function (DeliveryHeader $header) use ($partNos): void {
            foreach ($partNos as $partNo) {
                $header->parts()->create(['part_no' => $partNo]);
            }
        });
    }
}
