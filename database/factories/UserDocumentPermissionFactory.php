<?php

namespace Database\Factories;

use App\Models\UserDocumentPermission;
use App\Models\User;
use App\Models\DynamicForm;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserDocumentPermissionFactory extends Factory
{
    protected $model = UserDocumentPermission::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'document_id' => DynamicForm::factory(),
            'can_view' => true,
            'can_edit' => $this->faker->boolean(40),
            'can_delete' => $this->faker->boolean(20),
        ];
    }
}
