<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commodities', function (Blueprint $table) {
            $table->boolean('untuk_stok')->default(false)->after('dipantau');
        });

        Schema::create('stock_records', function (Blueprint $table) {
            $table->id();
            $table->string('bulan', 7); // format YYYY-MM
            $table->foreignId('commodity_id')->constrained()->cascadeOnDelete();
            $table->decimal('jumlah', 12, 2);
            $table->string('satuan', 30)->default('kg');
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['bulan', 'commodity_id'], 'stock_records_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_records');
        Schema::table('commodities', function (Blueprint $table) {
            $table->dropColumn('untuk_stok');
        });
    }
};
