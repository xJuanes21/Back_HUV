<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DynamicFormController;
use App\Http\Controllers\UserDocumentPermissionController; // 🔽 AGREGAR ESTA LÍNEA
use App\Http\Controllers\UserDocumentsController;
use Illuminate\Support\Facades\Route;

// Rutas públicas (sin autenticación)
Route::post('/login', [AuthController::class, 'login']);

// Rutas protegidas (requieren autenticación)
Route::middleware('auth:sanctum')->group(function () {
    // Rutas de usuarios (protegidas)
    Route::apiResource('users', UserController::class);

    // Rutas de autenticación protegidas
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Rutas de formularios dinámicos
    Route::apiResource('forms', DynamicFormController::class);

    // RUTA PARA INSERTAR REGISTROS
    Route::post('/forms/{id}/records', [DynamicFormController::class, 'addRecord']);
    Route::get('/forms/{id}/records', [DynamicFormController::class, 'getRecords']);


    // Gestión de permisos de documentos por usuario
    Route::get('/users/{user}/document-permissions', [UserDocumentPermissionController::class, 'getUserPermissions']);
    Route::put('/users/{user}/document-permissions', [UserDocumentPermissionController::class, 'updateUserPermissions']);
    Route::delete('/users/{user}/document-permissions/{document}', [UserDocumentPermissionController::class, 'deleteUserPermission']);

    // Documentos disponibles para asignar permisos
    Route::get('/documents', [UserDocumentPermissionController::class, 'getAllDocuments']);
    // Documentos del usuario actual
    Route::get('/my-documents', [UserDocumentsController::class, 'myDocuments']);
    Route::get('/my-documents/{document}', [UserDocumentsController::class, 'showDocument']);
});
