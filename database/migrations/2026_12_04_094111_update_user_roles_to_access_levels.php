<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Level akses baru: super_admin / admin / operator.
 * Role "leader" lama digabung ke admin, NIK 0932 menjadi Super Admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'leader')->update(['role' => 'admin']);
        DB::table('users')->where('nik', '0932')->update(['role' => 'super_admin']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'super_admin')->update(['role' => 'admin']);
    }
};
