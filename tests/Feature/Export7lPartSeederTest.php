<?php

namespace Tests\Feature;

use App\Models\DeliveryHeader;
use App\Models\Part;
use App\Services\DeliveryScanService;
use Database\Seeders\DeliveryHeaderSeeder;
use Database\Seeders\Export7lPartSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Export7lPartSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_parts_are_cloned_from_dock_1l_with_their_own_images(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('parts/tmmin/82715-0K461-1L-A.jpg', 'ilustrasi');
        Storage::disk('public')->put('parts/tmmin/82715-0K461-1L-B.JPG', 'keypoint');

        $source = Part::factory()->tmmin()->withSpecialPacking(20)->create([
            'part_no' => '82715-0K461',
            'kanban_code' => '827150K4610012',
            'dock' => '1L',
            'unique_no' => '1508',
            'unique_step' => 'P0239',
            'qty_per_box' => 200,
            'illustration' => 'parts/tmmin/82715-0K461-1L-A.jpg',
        ]);
        $source->keypoints()->create(['sequence' => 1, 'material' => 'PLASTIK', 'qty' => 20, 'image' => 'parts/tmmin/82715-0K461-1L-B.JPG']);

        $this->seed(Export7lPartSeeder::class);
        $this->seed(Export7lPartSeeder::class);

        $part = Part::query()->where('kanban_code', '827150K4610052')->sole();
        $this->assertSame(['7L', 'P0239', 200, 20], [$part->dock, $part->unique_step, $part->qty_per_box, $part->tag_count]);
        $this->assertSame('parts/tmmin/82715-0K461-7L-A.jpg', $part->illustration);
        $this->assertSame('parts/tmmin/82715-0K461-7L-B.JPG', $part->keypoints->sole()->image);
        Storage::disk('public')->assertExists(['parts/tmmin/82715-0K461-7L-A.jpg', 'parts/tmmin/82715-0K461-7L-B.JPG']);
        Storage::disk('public')->assertExists('parts/tmmin/82715-0K461-1L-A.jpg');

        // Tanpa part sumber dock 1L: tidak dibuat. Part baru dari kanban child tetap dibuat.
        $this->assertDatabaseMissing('parts', ['kanban_code' => '827150K4700052']);
        $this->assertDatabaseHas('parts', ['kanban_code' => '464510K0510052', 'dock' => '7L', 'unique_no' => '5913', 'qty_per_box' => 10]);
    }

    public function test_seeded_7l_part_matches_its_master_header(): void
    {
        Part::factory()->tmmin()->create(['part_no' => '68948-0K050', 'kanban_code' => '689480K0500012', 'dock' => '1L', 'unique_no' => '7121']);

        $this->seed([Export7lPartSeeder::class, DeliveryHeaderSeeder::class]);

        $kanbanPart = app(DeliveryScanService::class)->findKanbanPart('689480K0500052');
        $this->assertSame('7L', $kanbanPart->dock);
        $this->assertNotNull(DeliveryHeader::findForCode('5007-1-811C-AR-C4-109')->findPart($kanbanPart->part_no));
    }
}
