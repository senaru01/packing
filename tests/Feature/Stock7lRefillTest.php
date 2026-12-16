<?php

namespace Tests\Feature;

use App\Enums\Workstation;
use App\Models\Part;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stock7lRefillTest extends TestCase
{
    use RefreshDatabase;

    private function part7l(array $attributes): Part
    {
        return Part::factory()->tmmin()->withSpecialPacking(3)->create([
            'dock' => '7L',
            'qty_per_box' => 30,
            'special_packing_qty' => 10,
            ...$attributes,
        ]);
    }

    private function addStock(Part $part, int $labels): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= $labels; $i++) {
            StockMovement::create(['part_id' => $part->id, 'user_id' => $user->id, 'type' => StockMovement::TYPE_IN, 'tag_no' => $i, 'bags' => 1, 'qty' => 10]);
        }
    }

    public function test_stock_page_lists_parts_below_minimum_with_rack_and_refill_need(): void
    {
        $low = $this->part7l(['part_no' => '51035-KK010', 'stock_min' => 5, 'stock_max' => 12, 'rack_address' => 'R7L-A-01']);
        $enough = $this->part7l(['part_no' => '51036-KK010', 'stock_min' => 2, 'stock_max' => 6, 'rack_address' => 'R7L-A-02']);
        $this->addStock($low, 2);
        $this->addStock($enough, 3);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('stock.index'))
            ->assertOk()
            ->assertViewHas('refillList', fn ($list): bool => $list->count() === 1
                && $list[0]['part']->is($low)
                && $list[0]['rack'] === 'R7L-A-01'
                && $list[0]['refill_labels'] === 10
                && $list[0]['refill_qty'] === 100)
            ->assertSee('Perintah Cek');
    }

    public function test_export_7l_station_shows_refill_command(): void
    {
        $this->part7l(['part_no' => '51035-KK010', 'stock_min' => 3, 'stock_max' => 6, 'rack_address' => 'R7L-B-09']);

        $this->actingAs(User::factory()->create())
            ->atWorkstation(Workstation::Export7l)
            ->get(route('packing.line', 'export7l'))
            ->assertOk()
            ->assertSee('Perintah Isi Stok (1)')
            ->assertSee('R7L-B-09');
    }

    public function test_admin_sets_min_max_and_rack_in_master_part(): void
    {
        $part = $this->part7l(['part_no' => '51035-KK010', 'kanban_code' => '51035KK0100052']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('parts.update', $part), [
                ...$part->only(['line', 'part_no', 'kanban_code', 'dock', 'label_pattern', 'qty_per_box', 'customer', 'cycle_time_seconds', 'special_packing_qty']),
                'line' => 'tmmin',
                'tag_count' => 3,
                'is_active' => 1,
                'stock_min' => 4,
                'stock_max' => 10,
                'rack_address' => 'r7l-a-03',
            ])
            ->assertRedirect();

        $part->refresh();
        $this->assertSame([4, 10, 'R7L-A-03'], [$part->stock_min, $part->stock_max, $part->rack_address]);
    }

    public function test_stock_max_must_not_be_below_min(): void
    {
        $part = $this->part7l(['part_no' => '51035-KK010', 'kanban_code' => '51035KK0100052']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('parts.update', $part), [
                ...$part->only(['part_no', 'kanban_code', 'dock', 'label_pattern', 'qty_per_box', 'customer', 'cycle_time_seconds']),
                'line' => 'tmmin',
                'tag_count' => 0,
                'stock_min' => 10,
                'stock_max' => 4,
            ])
            ->assertSessionHasErrors('stock_max');
    }
}
