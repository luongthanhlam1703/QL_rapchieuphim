<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('id');
            $table->string('so_dien_thoai', 20)->nullable()->unique()->after('email');
            $table->unsignedBigInteger('diem_tich_luy')->default(0)->after('password');
            $table->string('cap_bac', 50)->default('Chưa cập nhật')->after('diem_tich_luy');
        });

        DB::table('users')->orderBy('id')->get()->each(function ($user): void {
            $base = Str::slug($user->name ?: Str::before($user->email, '@'), '_') ?: 'user';
            $username = $base;
            $index = 1;

            while (DB::table('users')->where('username', $username)->where('id', '!=', $user->id)->exists()) {
                $username = $base . '_' . $index++;
            }

            DB::table('users')->where('id', $user->id)->update([
                'username' => $username,
                'name' => $username,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropUnique(['so_dien_thoai']);
            $table->dropColumn(['username', 'so_dien_thoai', 'diem_tich_luy', 'cap_bac']);
        });
    }
};
