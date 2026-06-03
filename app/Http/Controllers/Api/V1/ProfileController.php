<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Profile\UpdatePasswordRequest;
use App\Http\Requests\Api\Profile\UpdateProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(
    name: 'Profile',
    description: 'Endpoints para consultar y actualizar el perfil del usuario autenticado.'
)]
class ProfileController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/profile
    |--------------------------------------------------------------------------
    |
    | Devuelve los datos del usuario autenticado.
    | Requiere Authorization: Bearer {token}.
    |
    */

    #[OA\Get(
        path: '/api/v1/profile',
        summary: 'Obtener perfil del usuario autenticado',
        description: 'Devuelve los datos básicos del cliente autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Perfil obtenido correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Perfil obtenido correctamente.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'user',
                                    type: 'object',
                                    properties: [
                                        new OA\Property(property: 'id', type: 'integer', example: 1),
                                        new OA\Property(property: 'name', type: 'string', example: 'Juan Pérez'),
                                        new OA\Property(property: 'email', type: 'string', example: 'juan@example.com'),
                                        new OA\Property(property: 'phone', type: 'string', nullable: true, example: '987654321'),
                                        new OA\Property(property: 'role', type: 'string', example: 'customer'),
                                        new OA\Property(property: 'address', type: 'string', nullable: true, example: 'Av. Los Olivos 123, Lima'),
                                    ]
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function show(Request $request): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Perfil obtenido correctamente.',
                'data' => [
                    'user' => $request->user(),
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al obtener perfil del usuario autenticado.', [
                'user_id' => optional($request->user())->id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener el perfil.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PUT /api/v1/profile
    |--------------------------------------------------------------------------
    |
    | Actualiza los datos básicos del usuario autenticado.
    | No actualizamos email ni role desde este endpoint.
    |
    */

    #[OA\Put(
        path: '/api/v1/profile',
        summary: 'Actualizar perfil del usuario autenticado',
        description: 'Actualiza nombre, teléfono y dirección general del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Profile'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Juan Pérez Actualizado'),
                    new OA\Property(property: 'phone', type: 'string', nullable: true, example: '987654321'),
                    new OA\Property(property: 'address', type: 'string', nullable: true, example: 'Av. Los Olivos 123, Lima'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Perfil actualizado correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Perfil actualizado correctamente.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'user', type: 'object'),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 422, description: 'Error de validación'),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        try {
            $user = $request->user();

            $user->update([
                'name' => $request->name,
                'phone' => $request->phone,
                'address' => $request->address,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Perfil actualizado correctamente.',
                'data' => [
                    'user' => $user->fresh(),
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al actualizar perfil del usuario autenticado.', [
                'user_id' => optional($request->user())->id,
                'payload' => $request->safe()->except([]),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al actualizar el perfil.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PUT /api/v1/profile/password
    |--------------------------------------------------------------------------
    |
    | Cambia la contraseña del usuario autenticado.
    | Primero valida que current_password sea correcta.
    |
    */

    #[OA\Put(
        path: '/api/v1/profile/password',
        summary: 'Cambiar contraseña del usuario autenticado',
        description: 'Permite cambiar la contraseña del usuario autenticado validando primero la contraseña actual.',
        security: [['bearerAuth' => []]],
        tags: ['Profile'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['current_password', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'current_password', type: 'string', format: 'password', example: 'password123'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'newpassword123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'newpassword123'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Contraseña actualizada correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Contraseña actualizada correctamente.'),
                    ]
                )
            ),
            new OA\Response(response: 400, description: 'La contraseña actual no es correcta'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 422, description: 'Error de validación'),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (! Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La contraseña actual no es correcta.',
                ], 400);
            }

            $user->update([
                'password' => Hash::make($request->password),
            ]);

            /*
            |--------------------------------------------------------------------------
            | Recomendación de seguridad
            |--------------------------------------------------------------------------
            |
            | Eliminamos los tokens anteriores después de cambiar contraseña.
            | Así obligamos a iniciar sesión nuevamente en otros dispositivos.
            |
            | Mantenemos activo el token actual para no cerrar la sesión actual.
            |
            */

            $currentTokenId = $user->currentAccessToken()?->id;

            $user->tokens()
                ->when($currentTokenId, function ($query) use ($currentTokenId) {
                    $query->where('id', '!=', $currentTokenId);
                })
                ->delete();

            return response()->json([
                'success' => true,
                'message' => 'Contraseña actualizada correctamente.',
            ]);
        } catch (Throwable $e) {
            Log::error('Error al actualizar contraseña del usuario autenticado.', [
                'user_id' => optional($request->user())->id,
                /*
                |--------------------------------------------------------------------------
                | Importante
                |--------------------------------------------------------------------------
                |
                | No registramos current_password, password ni password_confirmation
                | para evitar guardar datos sensibles en logs.
                |
                */
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al actualizar la contraseña.',
            ], 500);
        }
    }
}
