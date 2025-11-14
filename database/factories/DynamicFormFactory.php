<?php

namespace Database\Factories;

use App\Models\DynamicForm;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DynamicFormFactory extends Factory
{
    protected $model = DynamicForm::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->words(2, true);
        $slug = Str::slug($name . ' ' . Str::random(5));

        return [
            'name' => ucfirst($name),
            'slug' => $slug,
            'table_name' => 'df_' . Str::slug($name, '_') . '_' . Str::lower(Str::random(4)),
            'columns_config' => [
                [
                    'key' => 'title',
                    'type' => 'string',
                    'required' => true,
                ],
                [
                    'key' => 'description',
                    'type' => 'text',
                    'required' => false,
                ],
                [
                    'key' => 'date',
                    'type' => 'date',
                    'required' => false,
                ],
            ],
            'created_by' => User::factory(),
        ];
    }
}
