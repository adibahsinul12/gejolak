<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_alerts', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('commodity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('market_id')->constrained()->cascadeOnDelete();
            $table->string('jenis', 20);
            $table->string('metode', 30); // persen | zscore | isolation_forest
            $table->decimal('nilai', 10, 4);
            $table->string('tingkat', 20); // sedang | tinggi
            $table->timestamps();

            $table->unique(['tanggal', 'commodity_id', 'market_id', 'jenis', 'metode'], 'price_alerts_unik');
            $table->index(['jenis', 'market_id', 'tanggal'], 'price_alerts_filter');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_alerts');
    }
};
