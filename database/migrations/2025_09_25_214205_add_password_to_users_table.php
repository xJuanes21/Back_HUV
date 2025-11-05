<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Solo agregar la columna si no existe
        if (!Schema::hasColumn('users', 'password')) {
            Schema::table('users', function (Blueprint $table) {
                // La agregamos después de 'correo' si existe, o al final si no
                if (Schema::hasColumn('users', 'correo')) {
                    $table->string('password')->after('correo');
                } else {
                    $table->string('password');
                }
            });
        }
    }

    public function down(): void
    {
        // Solo eliminar la columna si existe
        if (Schema::hasColumn('users', 'password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('password');
            });
        }
    }
};
