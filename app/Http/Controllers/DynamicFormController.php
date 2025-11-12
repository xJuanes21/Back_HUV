<?php

namespace App\Http\Controllers;

use App\Models\DynamicForm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DynamicFormController extends Controller
{
    // Mapear tipos de datos frontend → MySQL
    private function mapColumnType($type)
    {
        return match ($type) {
            'string' => 'string',
            'text' => 'text',
            'number' => 'integer',
            'decimal' => 'decimal',
            'date' => 'date',
            'datetime' => 'datetime',
            'boolean' => 'boolean',
            'enum' => 'string',
            default => 'string'
        };
    }

    // Crear formulario y tabla física
    public function store(Request $request)
    {
        // Validar super admin (agrega tu lógica de roles aquí)
        // if (!$request->user()->isSuperAdmin()) {
        //     return response()->json(['error' => 'No autorizado'], 403);
        // }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|alpha_dash|unique:dynamic_forms,slug',
            'columns' => 'required|array|min:1',
            'columns.*.name' => 'required|string|alpha_dash',
            'columns.*.type' => 'required|string|in:string,text,number,decimal,date,datetime,boolean,enum',
            'columns.*.label' => 'required|string',
            'columns.*.required' => 'boolean',
            'columns.*.options' => 'array|required_if:columns.*.type,enum',
            'reminder_enabled' => 'sometimes|boolean',
            'reminder_frequency' => 'sometimes|string|in:daily,weekly,monthly',
            'reminder_time' => 'nullable|date_format:H:i',
        ]);

        // Generar nombre único para la tabla física
        $tableName = 'form_' . Str::slug($validated['slug'], '_') . '_' . time();

        // Crear tabla física
        Schema::create($tableName, function ($table) use ($validated) {
            $table->id();

            foreach ($validated['columns'] as $column) {
                $dbType = $this->mapColumnType($column['type']);
                $blueprint = $table->{$dbType}($column['name']);

                if (!($column['required'] ?? false)) {
                    $blueprint->nullable();
                }
            }

            $table->timestamps();
        });

        // Guardar metadata del formulario
        $form = DynamicForm::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'table_name' => $tableName,
            'columns_config' => $validated['columns'],
            'created_by' => $request->user()->id ?? null,  // ✅ Corregido
            'reminder_enabled' => $validated['reminder_enabled'] ?? false,
            'reminder_frequency' => $validated['reminder_frequency'] ?? 'daily',
            'reminder_time' => $validated['reminder_time'] ?? null,
        ]);

        return response()->json([
            'message' => 'Formulario y tabla creados exitosamente',
            'form' => $form,
            'table_name' => $tableName
        ], 201);
    }

    // Listar formularios
    public function index()
    {
        $forms = DynamicForm::all();
        return response()->json($forms);
    }

    // Obtener un formulario específico
    public function show($id)
    {
        $form = DynamicForm::findOrFail($id);
        return response()->json($form);
    }

    // Actualizar un formulario
    public function update(Request $request, $id)
    {
        $form = DynamicForm::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'slug' => ['sometimes', 'alpha_dash', Rule::unique('dynamic_forms')->ignore($id)],
            'reminder_enabled' => 'sometimes|boolean',
            'reminder_frequency' => 'sometimes|string|in:daily,weekly,monthly',
            'reminder_time' => 'nullable|date_format:H:i',
        ]);

        $form->update($validated);

        return response()->json([
            'message' => 'Formulario actualizado exitosamente',
            'form' => $form
        ]);
    }

    // Eliminar un formulario y su tabla física
    public function destroy($id)
    {
        $form = DynamicForm::findOrFail($id);

        // Eliminar la tabla física
        Schema::dropIfExists($form->table_name);

        // Eliminar el registro del formulario
        $form->delete();

        return response()->json([
            'message' => 'Formulario y tabla eliminados exitosamente'
        ]);
    }

    // ==========================================
    // MÉTODOS PARA GESTIONAR REGISTROS
    // ==========================================

    /**
     * Obtener todos los registros de un formulario
     * GET /api/forms/{id}/records
     */
    public function getRecords($formId)
    {
        $form = DynamicForm::findOrFail($formId);

        // Obtener todos los registros de la tabla dinámica
        $records = DB::table($form->table_name)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($records);
    }

    /**
     * Crear un nuevo registro
     * POST /api/forms/{id}/records
     */
    public function addRecord(Request $request, $formId)
    {
        $form = DynamicForm::findOrFail($formId);

        // Construir reglas de validación dinámicamente
        $rules = $this->buildValidationRules($form->columns_config);
        
        // Validar datos
        $validated = $request->validate($rules);

        // Preparar datos para inserción (agregar timestamps)
        $data = array_merge($validated, [
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Insertar en la tabla física
        $recordId = DB::table($form->table_name)->insertGetId($data);

        // Obtener el registro recién creado
        $record = DB::table($form->table_name)->where('id', $recordId)->first();

        return response()->json([
            'message' => 'Registro creado exitosamente',
            'record' => $record
        ], 201);
    }

    /**
     * Actualizar un registro existente
     * PUT /api/forms/{id}/records/{recordId}
     */
    public function updateRecord(Request $request, $formId, $recordId)
    {
        $form = DynamicForm::findOrFail($formId);

        // Verificar que el registro existe
        $exists = DB::table($form->table_name)->where('id', $recordId)->exists();
        if (!$exists) {
            return response()->json(['error' => 'Registro no encontrado'], 404);
        }

        // Construir reglas de validación dinámicamente
        $rules = $this->buildValidationRules($form->columns_config);
        
        // Validar datos
        $validated = $request->validate($rules);

        // Preparar datos para actualización
        $data = array_merge($validated, [
            'updated_at' => now()
        ]);

        // Actualizar en la tabla física
        DB::table($form->table_name)
            ->where('id', $recordId)
            ->update($data);

        // Obtener el registro actualizado
        $record = DB::table($form->table_name)->where('id', $recordId)->first();

        return response()->json([
            'message' => 'Registro actualizado exitosamente',
            'record' => $record
        ]);
    }

    /**
     * Eliminar un registro
     * DELETE /api/forms/{id}/records/{recordId}
     */
    public function deleteRecord($formId, $recordId)
    {
        $form = DynamicForm::findOrFail($formId);

        // Verificar que el registro existe
        $exists = DB::table($form->table_name)->where('id', $recordId)->exists();
        if (!$exists) {
            return response()->json(['error' => 'Registro no encontrado'], 404);
        }

        // Eliminar el registro
        DB::table($form->table_name)->where('id', $recordId)->delete();

        return response()->json([
            'message' => 'Registro eliminado exitosamente'
        ]);
    }

    /**
     * Construir reglas de validación dinámicamente según la configuración del formulario
     */
    private function buildValidationRules(array $columnsConfig): array
    {
        $rules = [];

        foreach ($columnsConfig as $column) {
            $columnRules = [];

            // Requerido o nullable
            if ($column['required'] ?? false) {
                $columnRules[] = 'required';
            } else {
                $columnRules[] = 'nullable';
            }

            // Agregar reglas según el tipo
            switch ($column['type']) {
                case 'string':
                    $columnRules[] = 'string';
                    $columnRules[] = 'max:255';
                    break;

                case 'text':
                    $columnRules[] = 'string';
                    break;

                case 'number':
                    $columnRules[] = 'integer';
                    break;

                case 'decimal':
                    $columnRules[] = 'numeric';
                    break;

                case 'date':
                    $columnRules[] = 'date';
                    break;

                case 'datetime':
                    $columnRules[] = 'date';
                    break;

                case 'boolean':
                    $columnRules[] = 'boolean';
                    break;

                case 'enum':
                    if (isset($column['options']) && is_array($column['options'])) {
                        $columnRules[] = Rule::in($column['options']);
                    }
                    break;
            }

            $rules[$column['name']] = $columnRules;
        }

        return $rules;
    }
}