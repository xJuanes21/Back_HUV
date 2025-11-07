<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
 <a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
 <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
 <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
 <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# Back_HUV - Backend API

## Resumen
- **Framework**: Laravel 12 (PHP 8.2).
- **Autenticación**: Laravel Sanctum (tokens Bearer).
- **Dominio**: Usuarios, Formularios Dinámicos y Permisos por Documento.
- **Estructura**: Rutas en `routes/api.php`, controladores en `app/Http/Controllers`, modelos en `app/Models`, migraciones en `database/migrations`.

## Instalación y Configuración
- Crear `.env` (o usar el generado por scripts). Configurar `DB_*`, `APP_URL` y Sanctum si aplica.
- Instalar dependencias: `composer install` y `npm install` (si hay front).
- Generar key: `php artisan key:generate`.
- Migraciones: `php artisan migrate`.
- Ejecutar en dev: `composer run dev` o `php artisan serve`.

### Dependencias principales
- `laravel/framework` ^12
- `laravel/sanctum` ^4.2

## Arquitectura
- **Rutas**: `routes/api.php` con `auth:sanctum` para rutas protegidas.
- **Controladores**:
  - `AuthController`: login/logout/user.
  - `UserController`: CRUD de usuarios + seteo/actualización de permisos opcionales en alta/edición.
  - `DynamicFormController`: CRUD de formularios y gestión de registros en tablas físicas.
  - `UserDocumentPermissionController`: gestión de permisos por usuario/documento.
  - `UserDocumentsController`: documentos visibles del usuario autenticado.
- **Modelos**:
  - `User` (Authenticatable, roles `UserRole`, relaciones con permisos y documentos).
  - `DynamicForm` (metadatos del formulario, `columns_config`, relaciones con permisos y usuarios).
  - `UserDocumentPermission` (pivote booleans `can_view/edit/delete`).
- **Enum**:
  - `UserRole`: `admin`, `user`, `editor`.

## Esquema de Datos (resumen)
- `users`: `id`, `nombre`, `correo` (único), `password`, `telefono`, `rol`, timestamps.
- `dynamic_forms`: `id`, `name`, `slug` (único), `table_name` (único), `columns_config` (json), `created_by` (FK users), timestamps.
- `user_document_permissions`: `id`, `user_id` (FK), `document_id` (FK), `can_view` (default true), `can_edit` (false), `can_delete` (false), único `(user_id, document_id)`, timestamps.
- `personal_access_tokens` (Sanctum).

## Autenticación
- Login con `correo` y `password`.
- Usar cabecera `Authorization: Bearer <token>` en rutas protegidas.

## Endpoints (TODAS las rutas actuales)
Base: `/api`

### Público
- **POST `/api/login`**
  - Body: `{ correo: string(email), password: string }`
  - 200: `{ user, access_token, token_type: "Bearer" }`
  - 422: credenciales inválidas.

### Protegidos (auth:sanctum)
- **POST `/api/logout`**
  - Revoca token actual.
  - 200: `{ message }`
- **GET `/api/user`**
  - Retorna usuario autenticado.

#### Usuarios (`Route::apiResource('users', UserController)`) 
- **GET `/api/users`** → lista usuarios.
- **POST `/api/users`** → crea usuario.
  - Campos: `nombre`, `correo` (único), `password` (min 6), `telefono?`, `rol` in (`admin,user,editor`), `document_permissions?` array.
- **GET `/api/users/{id}`** → muestra usuario.
- **PUT/PATCH `/api/users/{id}`** → actualiza usuario.
  - Acepta `document_permissions` para `updateOrCreate`.
- **DELETE `/api/users/{id}`** → elimina usuario.

#### Formularios Dinámicos (`Route::apiResource('forms', DynamicFormController)`) 
- **GET `/api/forms`** → lista formularios.
- **POST `/api/forms`** → crea formulario y tabla física.
  - `columns[*]` con `name`, `type` (`string,text,number,decimal,date,datetime,boolean,enum`), `label`, `required?`, `options?` para `enum`.
- **GET `/api/forms/{id}`** → muestra formulario.
- **PUT `/api/forms/{id}`** → actualiza `name`/`slug`.
- **DELETE `/api/forms/{id}`** → borra formulario y tabla física.

##### Registros de un formulario
- **POST `/api/forms/{id}/records`** → inserta registro validado dinámicamente.
- **GET `/api/forms/{id}/records`** → lista registros (orden por `created_at` desc).

> Nota: el controlador define `updateRecord` y `deleteRecord`, pero no tienen rutas registradas actualmente. Si se desean, agregar:
> - PUT `/api/forms/{id}/records/{recordId}`
> - DELETE `/api/forms/{id}/records/{recordId}`

#### Permisos de Documentos por Usuario
- **GET `/api/users/{user}/document-permissions`** → lista permisos del usuario con `document_name` y `document_slug`.
- **PUT `/api/users/{user}/document-permissions`** → setea/actualiza permisos en lote.
  - Body: `permissions[]` con `document_id`, `can_view?`, `can_edit?`, `can_delete?`.
- **DELETE `/api/users/{user}/document-permissions/{document}`** → elimina permiso puntual.

#### Documentos del Usuario Autenticado
- **GET `/api/documents`** → lista todos los documentos (para UI de asignación).
- **GET `/api/my-documents`** → documentos visibles del usuario; `admin` ve todos con permisos totales.
- **GET `/api/my-documents/{document}`** → detalle de documento con verificación de `can_view`.

## Códigos de Estado y Errores
- 200 OK, 201 Created, 204 No Content, 403 Forbidden, 404 Not Found, 422 Validation, 500 Error interno.
- Mensajes de validación relevantes (p.ej., login: "Las credenciales son incorrectas.")

## Ejemplos cURL
```bash
# Login
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"correo":"admin@demo.com","password":"secret"}'

# Crear usuario con permisos
curl -X POST http://localhost:8000/api/users \
  -H "Authorization: Bearer <TOKEN>" \
  -H "Content-Type: application/json" \
  -d '{
    "nombre":"Juan",
    "correo":"juan@demo.com",
    "password":"secret123",
    "rol":"user",
    "document_permissions":[{"document_id":1,"can_view":true}]
  }'

# Crear formulario dinámico
curl -X POST http://localhost:8000/api/forms \
  -H "Authorization: Bearer <TOKEN>" \
  -H "Content-Type: application/json" \
  -d '{
    "name":"Historia Clínica",
    "slug":"historia-clinica",
    "columns":[
      {"name":"paciente","type":"string","label":"Paciente","required":true},
      {"name":"prioridad","type":"enum","label":"Prioridad","required":true,"options":["alta","media","baja"]}
    ]
  }'

# Insertar registro
curl -X POST http://localhost:8000/api/forms/1/records \
  -H "Authorization: Bearer <TOKEN>" \
  -H "Content-Type: application/json" \
  -d '{"paciente":"María","prioridad":"media"}'

# Mis documentos
curl -X GET http://localhost:8000/api/my-documents \
  -H "Authorization: Bearer <TOKEN>"
```

## Consideraciones
- Añadir reglas de autorización por rol para crear/editar/eliminar formularios si se requiere.
- Posible adición de rutas `PUT/DELETE` de registros (ver nota arriba).
- Indexar columnas de tablas dinámicas según uso.

## License

 The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
