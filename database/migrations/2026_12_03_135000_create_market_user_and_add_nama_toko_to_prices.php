<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('market_id')->constrained('markets')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'market_id'], 'market_user_unique');
        });

        // Salin penugasan pasar lama (users.market_id) ke tabel pivot market_user
        $usersWithMarket = DB::table('users')
            ->whereNotNull('market_id')
            ->get(['id', 'market_id']);

        $now = now();
        foreach ($usersWithMarket as $u) {
            DB::table('market_user')->insertOrIgnore([
                'user_id'    => $u->id,
                'market_id'  => $u->market_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('prices', function (Blueprint $table) {
            $table->string('nama_toko', 120)->nullable()->after('market_id');
        });
    }

    public function down(): void
    {
        Schema::table('prices', function (Blueprint $table) {
            $table->dropColumn('nama_toko');
        });

        Schema::dropIfExists('market_user');
    }
};
