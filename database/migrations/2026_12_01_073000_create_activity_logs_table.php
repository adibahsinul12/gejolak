<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('aksi', 60);
            $table->string('keterangan', 255);
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['aksi', 'created_at'], 'activity_logs_aksi_waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
