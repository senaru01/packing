<?php

namespace Tests\Feature;

use App\Enums\PackingLine;
use App\Enums\Workstation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkstationTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_chooses_menu_after_login(): void
    {
        User::factory()->create(['nik' => '1234']);

        $this->post(route('login.store'), ['nik' => '1234'])->assertRedirect(route('workstation.select'));

        $this->get(route('workstation.select'))
            ->assertOk()
            ->assertSee('PILIH MENU KERJA')
            ->assertSee('ADM D40L')
            ->assertSee('TMMIN PBOD')
            ->assertSee('EXPORT 7L')
            ->assertSee('DELIVERY 7L');

        $this->get(route('packing.line', PackingLine::Adm))->assertRedirect(route('workstation.select'));
        $this->postJson(route('packing.scan'), ['line' => 'adm', 'ekanban' => 'X', 'label' => 'Y'])->assertStatus(409);
    }

    public function test_operator_is_locked_to_the_chosen_menu(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('workstation.store'), ['workstation' => 'tmmin'])
            ->assertRedirect(route('packing.line', PackingLine::Tmmin));

        $this->get(route('packing.line', PackingLine::Tmmin))
            ->assertOk()
            ->assertSee('TMMIN PBOD')
            ->assertSee('Keluar / Ganti Menu')
            ->assertDontSee('Ciutkan menu')
            ->assertDontSee(route('packing.line', PackingLine::Adm))
            ->assertDontSee(route('delivery.index'));

        $this->get(route('packing.line', PackingLine::Adm))->assertRedirect(route('packing.line', PackingLine::Tmmin));
        $this->get(route('delivery.index'))->assertRedirect(route('packing.line', PackingLine::Tmmin));
        $this->postJson(route('packing.scan'), ['line' => 'adm', 'ekanban' => 'X', 'label' => 'Y'])->assertForbidden();

        // Tidak bisa ganti menu tanpa logout.
        $this->post(route('workstation.store'), ['workstation' => 'delivery7l'])
            ->assertRedirect(route('packing.line', PackingLine::Tmmin));
        $this->get(route('workstation.select'))->assertRedirect(route('packing.line', PackingLine::Tmmin));
    }

    public function test_delivery_operator_only_sees_delivery(): void
    {
        $this->actingAs(User::factory()->create())->atWorkstation(Workstation::Delivery7l);

        $this->get(route('delivery.index'))->assertOk()->assertSee('DELIVERY 7L');
        $this->get(route('packing.index'))->assertRedirect(route('delivery.index'));
        $this->postJson(route('packing.scan'), ['line' => 'export7l', 'label' => 'Y'])->assertForbidden();
    }

    public function test_logout_clears_the_menu(): void
    {
        $operator = User::factory()->create(['nik' => '4321']);
        $this->actingAs($operator)->atWorkstation(Workstation::Adm);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['nik' => '4321']);

        $this->get(route('packing.line', PackingLine::Adm))->assertRedirect(route('workstation.select'));
    }

    public function test_admin_skips_menu_choice_and_keeps_full_navigation(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('workstation.select'))->assertRedirect(route('packing.index'));
        $this->get(route('packing.line', PackingLine::Adm))
            ->assertOk()
            ->assertSee(route('delivery.index'))
            ->assertSee(route('summary.index'))
            ->assertSeeInOrder(['Stasiun Kerja', 'DELIVERY 7L', 'Laporan', 'Report 7L', 'Master Data', 'Master Part', 'Ciutkan menu'])
            ->assertSee('Ganti Operator');
        $this->get(route('delivery.index'))->assertOk();
    }
}
