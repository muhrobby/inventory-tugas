<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $length = DB::getDriverName() === 'mysql' ? 'CHAR_LENGTH' : 'LENGTH';
        if (DB::table('users')->whereRaw("{$length}(name) > 100 OR {$length}(email) > 150")->exists()) {
            throw new RuntimeException('Nama/email pengguna lama melebihi batas; koreksi data sebelum migrasi.');
        }
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 100)->change();
            $table->string('email', 150)->change();
            $table->foreignId('role_id')->nullable()->constrained('roles')->restrictOnDelete();
        });
        DB::table('users')->whereNull('role_id')->update([
            'role_id' => DB::table('roles')->where('name', 'Manager')->value('id'),
        ]);
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->string('name', 255)->change();
            $table->string('email', 255)->change();
        });
    }
};
