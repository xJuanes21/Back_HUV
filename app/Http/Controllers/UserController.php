<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash; // 🔽 AGREGAR ESTE IMPORT

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::all();
        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'correo' => 'required|email|unique:users,correo',
            'password' => 'required|string|min:6',
            'telefono' => 'nullable|string|max:20',
            'rol' => 'required|in:' . implode(',', UserRole::values()),
            'document_permissions' => 'sometimes|array',
            'document_permissions.*.document_id' => 'required_with:document_permissions|exists:dynamic_forms,id',
            'document_permissions.*.can_view' => 'boolean',
            'document_permissions.*.can_edit' => 'boolean',
            'document_permissions.*.can_delete' => 'boolean',
            'document_permissions.*.requires_daily_submission' => 'boolean',
        ]);

        // 🔽 AGREGAR HASH DE CONTRASEÑA
        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        // 🔽 AGREGAR MANEJO DE PERMISOS DE DOCUMENTOS
        if ($request->has('document_permissions') && is_array($request->document_permissions)) {
            foreach ($request->document_permissions as $permission) {
                \App\Models\UserDocumentPermission::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'document_id' => $permission['document_id']
                    ],
                    [
                        'can_view' => $permission['can_view'] ?? false,
                        'can_edit' => $permission['can_edit'] ?? false,
                        'can_delete' => $permission['can_delete'] ?? false,
                        'requires_daily_submission' => $permission['requires_daily_submission'] ?? false,
                    ]
                );
            }
        }

        return response()->json([
            'id' => $user->id,
            'nombre' => $user->nombre,
            'correo' => $user->correo,
            'telefono' => $user->telefono,
            'rol' => $user->rol,
            'created_at' => $user->created_at,
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'id' => $user->id,
            'nombre' => $user->nombre,
            'correo' => $user->correo,
            'telefono' => $user->telefono,
            'rol' => $user->rol,
            'created_at' => $user->created_at,
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => 'sometimes|string|max:255',
            'correo' => 'sometimes|email|unique:users,correo,' . $user->id,
            'password' => 'sometimes|string|min:6',
            'telefono' => 'nullable|string|max:20',
            'rol' => 'sometimes|in:' . implode(',', UserRole::values()),
            'document_permissions' => 'sometimes|array',
            'document_permissions.*.document_id' => 'required_with:document_permissions|exists:dynamic_forms,id',
            'document_permissions.*.can_view' => 'boolean',
            'document_permissions.*.can_edit' => 'boolean',
            'document_permissions.*.can_delete' => 'boolean',
            'document_permissions.*.requires_daily_submission' => 'boolean',
        ]);

        // 🔽 AGREGAR HASH DE CONTRASEÑA SOLO SI SE PROPORCIONA
        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        // 🔽 AGREGAR ACTUALIZACIÓN DE PERMISOS DE DOCUMENTOS
        if ($request->has('document_permissions') && is_array($request->document_permissions)) {
            foreach ($request->document_permissions as $permission) {
                \App\Models\UserDocumentPermission::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'document_id' => $permission['document_id']
                    ],
                    [
                        'can_view' => $permission['can_view'] ?? false,
                        'can_edit' => $permission['can_edit'] ?? false,
                        'can_delete' => $permission['can_delete'] ?? false,
                    ]
                );
            }
        }

        return response()->json([
            'id' => $user->id,
            'nombre' => $user->nombre,
            'correo' => $user->correo,
            'telefono' => $user->telefono,
            'rol' => $user->rol,
            'updated_at' => $user->updated_at,
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        $user->delete();
        return response()->json(null, 204);
    }
}
