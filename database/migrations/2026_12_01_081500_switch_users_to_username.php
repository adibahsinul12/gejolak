<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->after('name');
        });

        // Isi username untuk pengguna lama yang sudah ada (ambil bagian sebelum '@' pada email)
        $users = DB::table('users')->select('id', 'email', 'username')->get();
        $terpakai = [];

        foreach ($users as $u) {
            if (! empty($u->username)) {
                $terpakai[$u->username] = true;
                continue;
            }

            $dasar = strtolower(preg_replace('/[^a-z0-9_.-]/i', '', explode('@', (string) $u->email)[0] ?: 'user'.$u->id));
            $calon = $dasar;
            $n = 1;
            while (isset($terpakai[$calon])) {
                $calon = $dasar.$n;
                $n++;
            }
            $terpakai[$calon] = true;

            DB::table('users')->where('id', $u->id)->update(['username' => $calon]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable(false)->unique()->change();
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
