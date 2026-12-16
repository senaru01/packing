<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\ScanStatus;
use App\Enums\Workstation;
use App\Models\PackingLog;
use App\Models\Part;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{Role, array<string, int>}>
     */
    public static function accessMatrix(): array
    {
        return [
            'operator: packing saja' => [Role::Operator, ['packing.index' => 302, 'report.index' => 403, 'parts.index' => 403, 'operators.index' => 403]],
            'admin: packing, report, master part' => [Role::Admin, ['packing.index' => 200, 'report.index' => 200, 'parts.index' => 200, 'operators.index' => 403]],
            'super admin: semua menu' => [Role::SuperAdmin, ['packing.index' => 200, 'report.index' => 200, 'parts.index' => 200, 'operators.index' => 200]],
        ];
    }

    /**
     * @param  array<string, int>  $expectations
     */
    #[DataProvider('accessMatrix')]
    public function test_menu_access_follows_role(Role $role, array $expectations): void
    {
        $this->actingAs(User::factory()->create(['role' => $role, 'pin' => '123456']))->atWorkstation(Workstation::Adm);

        foreach ($expectations as $routeName => $status) {
            $this->get(route($routeName))->assertStatus($status);
        }
    }

    public function test_navigation_only_shows_allowed_menus(): void
    {
        $this->actingAs(User::factory()->create())
            ->atWorkstation(Workstation::Adm)
            ->get(route('packing.line', 'adm'))
            ->assertDontSee(route('report.index'))
            ->assertDontSee(route('parts.index'))
            ->assertDontSee(route('operators.index'));

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('packing.index'))
            ->assertSee(route('report.index'))
            ->assertSee(route('parts.index'))
            ->assertDontSee(route('operators.index'));
    }

    public function test_operator_cannot_reprint_label_of_another_operator(): void
    {
        $owner = User::factory()->create();
        $log = PackingLog::create([
            'user_id' => $owner->id,
            'part_id' => Part::factory()->create()->id,
            'status' => ScanStatus::Ok,
            'ekanban_raw' => 'X',
            'ekanban_hash' => hash('sha256', 'X'),
            'label_raw' => 'Y',
            'casemark' => 'CASEMARK',
        ]);

        $this->atWorkstation(Workstation::Adm);
        $this->actingAs(User::factory()->create())->get(route('label.main', $log))->assertForbidden();
        $this->actingAs($owner)->get(route('label.main', $log))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('label.main', $log))->assertOk();
    }

    public function test_operator_cannot_unlock_station(): void
    {
        User::factory()->create(['nik' => '5555', 'pin' => '123456']);

        $this->actingAs(User::factory()->create())
            ->atWorkstation(Workstation::Adm)
            ->postJson(route('packing.unlock'), ['nik' => '5555', 'pin' => '123456'])
            ->assertStatus(422);
    }

    public function test_super_admin_cannot_demote_or_deactivate_self(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->put(route('operators.update', $superAdmin), [
                'nik' => $superAdmin->nik,
                'name' => $superAdmin->name,
                'role' => Role::Operator->value,
                'is_active' => '0',
            ])
            ->assertSessionHasErrors(['role', 'is_active']);

        $this->assertSame(Role::SuperAdmin, $superAdmin->fresh()->role);
    }

    public function test_super_admin_can_create_admin_with_pin(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('operators.store'), ['nik' => '7777', 'name' => 'Admin Baru', 'role' => Role::Admin->value, 'is_active' => '1'])
            ->assertSessionHasErrors('pin');

        $this->post(route('operators.store'), ['nik' => '7777', 'name' => 'Admin Baru', 'role' => Role::Admin->value, 'pin' => '2468', 'is_active' => '1'])
            ->assertRedirect(route('operators.index'));

        $this->assertTrue(User::firstWhere('nik', '7777')->canUnlock());
    }
}
