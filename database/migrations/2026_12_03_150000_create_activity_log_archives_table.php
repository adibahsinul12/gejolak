<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log_archives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('original_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name', 120)->nullable();
            $table->string('aksi', 60)->index();
            $table->string('keterangan', 255);
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('logged_at')->index();
            $table->dateTime('archived_at')->index();
            $table->dateTime('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log_archives');
    }
};
