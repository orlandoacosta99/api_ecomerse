<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\LoginRequest;
use App\Http\Requests\Api\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Auth',
    description: 'Endpoints para registro, inicio de sesión y gestión del usuario autenticado.'
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum'
)]
class AuthController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | POST /api/v1/auth/register
    |--------------------------------------------------------------------------
    |
    | Registra un nuevo cliente en la tabla users.
    |
    | Por defecto, todo usuario registrado desde la API será customer.
    | Luego se genera un token personal usando Laravel Sanctum.
    |
    */

    #[OA\Post(
        path: '/api/v1/auth/register',
        summary: 'Registrar cliente',
        description: 'Crea una cuenta de cliente y devuelve el usuario registrado junto con un token Bearer de Sanctum.',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Juan Pérez'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'juan@example.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'password123'),
                    new OA\Property(property: 'phone', type: 'string', nullable: true, example: '987654321'),
                    new OA\Property(property: 'address', type: 'string', nullable: true, example: 'Av. Los Olivos 123, Lima'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Cliente registrado correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Usuario registrado correctamente.'),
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
                                new OA\Property(property: 'token', type: 'string', example: '1|abc123token'),
                                new OA\Property(property: 'token_type', type: 'string', example: 'Bearer'),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Error de validación')
        ]
    )]
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'address' => $request->address,
            'role' => 'customer',
        ]);

        $token = $user->createToken('ecommerce-api-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Usuario registrado correctamente.',
            'data' => [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | POST /api/v1/auth/login
    |--------------------------------------------------------------------------
    |
    | Valida credenciales del usuario.
    |
    | Si el email y password son correctos, genera un nuevo token
    | de acceso para consumir los endpoints privados.
    |
    */

    #[OA\Post(
        path: '/api/v1/auth/login',
        summary: 'Iniciar sesión',
        description: 'Autentica al usuario y devuelve un token Bearer de Sanctum.',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'juan@example.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Login correcto',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Inicio de sesión correcto.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'user', type: 'object'),
                                new OA\Property(property: 'token', type: 'string', example: '1|abc123token'),
                                new OA\Property(property: 'token_type', type: 'string', example: 'Bearer'),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Credenciales incorrectas'),
            new OA\Response(response: 422, description: 'Error de validación')
        ]
    )]
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Credenciales incorrectas.',
            ], 401);
        }

        $token = $user->createToken('ecommerce-api-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Inicio de sesión correcto.',
            'data' => [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/auth/me
    |--------------------------------------------------------------------------
    |
    | Devuelve la información del usuario autenticado.
    |
    | Requiere token Bearer válido.
    |
    */

    #[OA\Get(
        path: '/api/v1/auth/me',
        summary: 'Obtener usuario autenticado',
        description: 'Devuelve los datos del usuario autenticado mediante token Bearer.',
        security: [['bearerAuth' => []]],
        tags: ['Auth'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Usuario autenticado',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Usuario autenticado.'),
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
            new OA\Response(response: 401, description: 'No autenticado')
        ]
    )]
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Usuario autenticado.',
            'data' => [
                'user' => $request->user(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | POST /api/v1/auth/logout
    |--------------------------------------------------------------------------
    |
    | Revoca el token actual del usuario autenticado.
    |
    | Esto permite cerrar sesión desde el frontend.
    |
    */

    #[OA\Post(
        path: '/api/v1/auth/logout',
        summary: 'Cerrar sesión',
        description: 'Revoca el token actual del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Auth'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Sesión cerrada correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Sesión cerrada correctamente.'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'No autenticado')
        ]
    )]
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }
}
