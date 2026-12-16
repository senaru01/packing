<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Daftar NIK diambil dari FrmLog (ADM D40L Ver 2.5).
 * PIN default Admin/Super Admin untuk membuka kunci abnormal: 123456 (WAJIB diganti di menu User).
 */
class OperatorSeeder extends Seeder
{
    public const DEFAULT_ADMIN_PIN = '123456';

    public function run(): void
    {
        $operators = [
            ['nik' => '0932', 'name' => 'Ahmad Fatah', 'role' => Role::SuperAdmin],
            ['nik' => '0627', 'name' => 'Nanang Wahyu', 'role' => Role::Admin],
            ['nik' => '0903', 'name' => 'Andi Purnawanto', 'role' => Role::Operator],
            ['nik' => '3382', 'name' => 'Sri Rahayu', 'role' => Role::Operator],
            ['nik' => '0778', 'name' => 'Yudhi Umardin', 'role' => Role::Operator],
            ['nik' => '3134', 'name' => 'Nur Hikmah', 'role' => Role::Operator],
            ['nik' => '99054', 'name' => 'Siska Nia Amelia', 'role' => Role::Operator],
        ];

        foreach ($operators as $operator) {
            User::updateOrCreate(['nik' => $operator['nik']], [
                'name' => $operator['name'],
                'role' => $operator['role'],
                'pin' => $operator['role']->canUnlock() ? self::DEFAULT_ADMIN_PIN : null,
                'is_active' => true,
            ]);
        }
    }
}
