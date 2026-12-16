<?php

namespace Tests\Feature;

use App\Enums\Workstation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_login_with_nik_only(): void
    {
        $user = User::factory()->create(['nik' => '0932']);

        $this->post(route('login.store'), ['nik' => ' 0932 '])
            ->assertRedirect(route('workstation.select'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_unknown_or_inactive_nik_is_rejected(): void
    {
        User::factory()->inactive()->create(['nik' => '1111']);

        $this->post(route('login.store'), ['nik' => '1111'])->assertSessionHasErrors('nik');
        $this->post(route('login.store'), ['nik' => '9999'])->assertSessionHasErrors('nik');

        $this->assertGuest();
    }

    public function test_packing_page_shows_logged_in_pic(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Siska Nia Amelia']))
            ->atWorkstation(Workstation::Adm)
            ->get(route('packing.line', 'adm'))
            ->assertOk()
            ->assertSeeInOrder(['PIC CHECK', 'Siska Nia Amelia', 'Stop, Call, Wait']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('packing.index'))->assertRedirect(route('login'));
    }
}
