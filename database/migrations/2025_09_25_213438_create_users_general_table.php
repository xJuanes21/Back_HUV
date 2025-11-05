<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Si por alguna razón NO existe la tabla 'users', la creamos con tu estructura
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('nombre');
                $table->string('correo')->unique();
                $table->string('telefono')->nullable();
                $table->enum('rol', UserRole::values())->default(UserRole::USER->value);
                $table->timestamps();
            });
            return;
        }

        // Si la tabla 'users' ya existe (caso normal en Laravel), solo agregamos/ajustamos columnas
        Schema::table('users', function (Blueprint $table) {
            // nombre
            if (!Schema::hasColumn('users', 'nombre')) {
                // posiciona después de 'name' si existe; si no, simplemente lo agrega
                $table->string('nombre')->nullable()->after('name');
            }

            // correo (único)
            if (!Schema::hasColumn('users', 'correo')) {
                // si tu tabla ya tiene 'email' único, no choca; es otra columna única
                $table->string('correo')->nullable()->unique()->after('email');
            } else {
                // Asegura índice único si la columna ya existía sin índice
                // Nota: usar nombre de índice por columnas evita adivinar el nombre
                $sm = Schema::getConnection()->getDoctrineSchemaManager();
                try {
                    // si falla Doctrine en tu instalación, puedes comentar este bloque
                    $indexes = $sm->listTableIndexes('users');
                    $hasUniqueCorreo = false;
                    foreach ($indexes as $idx) {
                        if ($idx->isUnique() && in_array('correo', $idx->getColumns(), true)) {
                            $hasUniqueCorreo = true;
                            break;
                        }
                    }
                    if (!$hasUniqueCorreo) {
                        $table->unique('correo');
                    }
                } catch (\Throwable $e) {
                    // fallback simple: intenta crear el índice único (si ya existe, MySQL lo ignorará/fallará benignamente en fresh)
                    $table->unique('correo');
                }
            }

            // telefono
            if (!Schema::hasColumn('users', 'telefono')) {
                $table->string('telefono')->nullable()->after('correo');
            }

            // rol (enum con tus valores)
            if (!Schema::hasColumn('users', 'rol')) {
                $table->enum('rol', UserRole::values())->default(UserRole::USER->value)->after('telefono');
            }
        });
    }

    public function down(): void
    {
        // No borramos la tabla 'users' (porque es la base de Laravel)
        // Solo removemos lo que agregamos en esta migración
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                // si creaste índice único en 'correo', elimínalo antes de dropear la columna
                if (Schema::hasColumn('users', 'correo')) {
                    // El nombre del índice por convención suele ser 'users_correo_unique'
                    $table->dropUnique(['correo']);
                }
                if (Schema::hasColumn('users', 'rol')) {
                    $table->dropColumn('rol');
                }
                if (Schema::hasColumn('users', 'telefono')) {
                    $table->dropColumn('telefono');
                }
                if (Schema::hasColumn('users', 'correo')) {
                    $table->dropColumn('correo');
                }
                if (Schema::hasColumn('users', 'nombre')) {
                    $table->dropColumn('nombre');
                }
            });
        }
    }
};
