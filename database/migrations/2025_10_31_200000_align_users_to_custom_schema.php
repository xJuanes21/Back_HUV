<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Intentar quitar índice único previo en 'correo' si existe (por ejecuciones parciales)
        try { DB::statement('ALTER TABLE users DROP INDEX users_correo_unique'); } catch (\Throwable $e) {}

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'nombre')) {
                $table->string('nombre')->nullable()->after('id');
            }
            if (!Schema::hasColumn('users', 'correo')) {
                $table->string('correo')->nullable()->after('nombre');
            }
            if (!Schema::hasColumn('users', 'telefono')) {
                $table->string('telefono')->nullable()->after('correo');
            }
            if (!Schema::hasColumn('users', 'rol')) {
                $table->string('rol')->default(UserRole::USER->value)->after('telefono');
            }
        });

        // Asegurar que columnas existentes sean NULLables (evitar necesidad de doctrine/dbal)
        if (Schema::hasColumn('users', 'nombre')) {
            try { DB::statement('ALTER TABLE users MODIFY nombre VARCHAR(255) NULL'); } catch (\Throwable $e) {}
        }
        if (Schema::hasColumn('users', 'correo')) {
            try { DB::statement('ALTER TABLE users MODIFY correo VARCHAR(255) NULL'); } catch (\Throwable $e) {}
        }

        // Backfill nombre/correo desde name/email si existen
        if (Schema::hasColumn('users', 'name')) {
            DB::statement('UPDATE users SET nombre = COALESCE(nombre, name)');
        }
        if (Schema::hasColumn('users', 'email')) {
            DB::statement('UPDATE users SET correo = COALESCE(correo, email)');
        }

        // Normalizar: strings vacíos a NULL para permitir índice único
        try { DB::statement("UPDATE users SET correo = NULL WHERE correo = ''"); } catch (\Throwable $e) {}

        // Índice único en correo
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'correo')) {
                // Crear índice único si aún no existe
                try { $table->unique('correo'); } catch (\Throwable $e) { /* ignore if already exists */ }
            }
        });

        // Opcional: eliminar columnas antiguas name/email para alinear con el modelo
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'email')) {
                try { $table->dropUnique('users_email_unique'); } catch (\Throwable $e) { /* ignore */ }
            }
        });
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'name')) {
                $table->dropColumn('name');
            }
            if (Schema::hasColumn('users', 'email')) {
                $table->dropColumn('email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Revertir: volver a name/email si fuera necesario
            if (!Schema::hasColumn('users', 'name')) {
                $table->string('name')->nullable()->after('id');
            }
            if (!Schema::hasColumn('users', 'email')) {
                $table->string('email')->nullable()->after('name');
            }
        });

        // Backfill inverso
        if (Schema::hasColumn('users', 'nombre')) {
            DB::statement('UPDATE users SET name = COALESCE(name, nombre)');
        }
        if (Schema::hasColumn('users', 'correo')) {
            DB::statement('UPDATE users SET email = COALESCE(email, correo)');
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'correo')) {
                try { $table->dropUnique('users_correo_unique'); } catch (\Throwable $e) {}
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
};
