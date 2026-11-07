<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ve', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->string('guest_session_id')->nullable()->after('user_id');
            $table->string('khach_ten')->nullable()->after('guest_session_id');
            $table->string('khach_email')->nullable()->after('khach_ten');
            $table->string('khach_so_dien_thoai', 30)->nullable()->after('khach_email');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->index('guest_session_id', 've_guest_session_id_index');
        });

        Schema::table('thanh_toan_online', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->string('guest_session_id')->nullable()->after('user_id');
            $table->string('khach_ten')->nullable()->after('guest_session_id');
            $table->string('khach_email')->nullable()->after('khach_ten');
            $table->string('khach_so_dien_thoai', 30)->nullable()->after('khach_email');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->index('guest_session_id', 'thanh_toan_online_guest_session_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('thanh_toan_online', function (Blueprint $table): void {
            $table->dropIndex('thanh_toan_online_guest_session_id_index');
            $table->dropForeign(['user_id']);
            $table->dropColumn(['guest_session_id', 'khach_ten', 'khach_email', 'khach_so_dien_thoai']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('ve', function (Blueprint $table): void {
            $table->dropIndex('ve_guest_session_id_index');
            $table->dropForeign(['user_id']);
            $table->dropColumn(['guest_session_id', 'khach_ten', 'khach_email', 'khach_so_dien_thoai']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
