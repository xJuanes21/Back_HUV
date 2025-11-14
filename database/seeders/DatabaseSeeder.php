<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\DynamicForm;
use App\Models\UserDocumentPermission;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Usuarios base
        $users = User::factory(10)->create();

        // Usuario admin de ejemplo (usar campos personalizados)
        User::factory()->create([
            'nombre' => 'Admin User',
            'correo' => 'admin@example.com',
        ]);

        // Formularios dinámicos vinculados a usuarios existentes
        $forms = DynamicForm::factory()
            ->count(5)
            ->make()
            ->each(function ($form) use ($users) {
                $form->created_by = $users->random()->id;
                $form->save();
            });

        // Permisos: para cada formulario, asignar 3 usuarios aleatorios con permisos variados
        foreach ($forms as $form) {
            $assignedUsers = $users->random(3);
            foreach ($assignedUsers as $user) {
                UserDocumentPermission::create([
                    'user_id' => $user->id,
                    'document_id' => $form->id,
                    'can_view' => true,
                    'can_edit' => (bool)random_int(0, 1),
                    'can_delete' => (bool)random_int(0, 1),
                ]);
            }
        }
    }
}
