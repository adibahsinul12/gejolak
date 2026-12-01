<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('org_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('org_members')->nullOnDelete();
            $table->string('jabatan', 120);
            $table->string('nama', 120)->nullable();
            $table->text('tugas')->nullable();
            $table->string('foto_path', 255)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['parent_id', 'urutan'], 'org_members_parent_urutan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('org_members');
    }
};
