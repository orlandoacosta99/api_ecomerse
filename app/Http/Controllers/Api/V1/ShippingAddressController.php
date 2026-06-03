<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ShippingAddress\ShippingAddressRequest;
use App\Models\ShippingAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(
    name: 'Shipping Addresses',
    description: 'Endpoints privados para gestionar direcciones de envío del usuario autenticado.'
)]
class ShippingAddressController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/shipping-addresses
    |--------------------------------------------------------------------------
    |
    | Lista todas las direcciones de envío del usuario autenticado.
    |
    | Este endpoint será usado en:
    | - perfil del cliente
    | - checkout
    | - selección de dirección de envío
    |
    */

    #[OA\Get(
        path: '/api/v1/shipping-addresses',
        summary: 'Listar direcciones de envío',
        description: 'Devuelve todas las direcciones de envío del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Shipping Addresses'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Direcciones obtenidas correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Direcciones obtenidas correctamente.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $addresses = ShippingAddress::query()
                ->where('user_id', $user->id)
                ->latest()
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Direcciones obtenidas correctamente.',
                'data' => [
                    'addresses' => $addresses,
                    'total_addresses' => $addresses->count(),
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al listar direcciones de envío.', [
                'user_id' => optional($request->user())->id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener las direcciones de envío.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | POST /api/v1/shipping-addresses
    |--------------------------------------------------------------------------
    |
    | Crea una nueva dirección de envío para el usuario autenticado.
    |
    */

    #[OA\Post(
        path: '/api/v1/shipping-addresses',
        summary: 'Crear dirección de envío',
        description: 'Crea una nueva dirección de envío para el usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Shipping Addresses'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['address', 'city', 'state', 'zip_code', 'country'],
                properties: [
                    new OA\Property(property: 'address', type: 'string', example: 'Av. Los Olivos 123'),
                    new OA\Property(property: 'city', type: 'string', example: 'Lima'),
                    new OA\Property(property: 'state', type: 'string', example: 'Lima'),
                    new OA\Property(property: 'zip_code', type: 'string', example: '15001'),
                    new OA\Property(property: 'country', type: 'string', example: 'Perú'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Dirección creada correctamente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 422, description: 'Error de validación'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function store(ShippingAddressRequest $request): JsonResponse
    {
        try {
            $user = $request->user();

            $address = DB::transaction(function () use ($request, $user) {
                return ShippingAddress::create([
                    'user_id' => $user->id,
                    'address' => $request->address,
                    'city' => $request->city,
                    'state' => $request->state,
                    'zip_code' => $request->zip_code,
                    'country' => $request->country,
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Dirección de envío creada correctamente.',
                'data' => [
                    'address' => $address,
                ],
            ], 201);
        } catch (Throwable $e) {
            Log::error('Error al crear dirección de envío.', [
                'user_id' => optional($request->user())->id,
                'payload' => $request->validated(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al crear la dirección de envío.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/shipping-addresses/{id}
    |--------------------------------------------------------------------------
    |
    | Muestra una dirección específica del usuario autenticado.
    |
    | Regla:
    | El usuario solo puede consultar direcciones que le pertenecen.
    |
    */

    #[OA\Get(
        path: '/api/v1/shipping-addresses/{id}',
        summary: 'Ver dirección de envío',
        description: 'Devuelve una dirección de envío específica del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Shipping Addresses'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID de la dirección de envío.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Dirección obtenida correctamente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Dirección no encontrada'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();

            $address = ShippingAddress::query()
                ->where('user_id', $user->id)
                ->find($id);

            if (! $address) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dirección de envío no encontrada.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Dirección de envío obtenida correctamente.',
                'data' => [
                    'address' => $address,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al obtener dirección de envío.', [
                'user_id' => optional($request->user())->id,
                'address_id' => $id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener la dirección de envío.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PUT /api/v1/shipping-addresses/{id}
    |--------------------------------------------------------------------------
    |
    | Actualiza una dirección de envío del usuario autenticado.
    |
    | Regla:
    | El usuario solo puede actualizar direcciones que le pertenecen.
    |
    */

    #[OA\Put(
        path: '/api/v1/shipping-addresses/{id}',
        summary: 'Actualizar dirección de envío',
        description: 'Actualiza una dirección de envío específica del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Shipping Addresses'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID de la dirección de envío.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['address', 'city', 'state', 'zip_code', 'country'],
                properties: [
                    new OA\Property(property: 'address', type: 'string', example: 'Av. Nueva Dirección 456'),
                    new OA\Property(property: 'city', type: 'string', example: 'Lima'),
                    new OA\Property(property: 'state', type: 'string', example: 'Lima'),
                    new OA\Property(property: 'zip_code', type: 'string', example: '15001'),
                    new OA\Property(property: 'country', type: 'string', example: 'Perú'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Dirección actualizada correctamente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Dirección no encontrada'),
            new OA\Response(response: 422, description: 'Error de validación'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function update(ShippingAddressRequest $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();

            $address = ShippingAddress::query()
                ->where('user_id', $user->id)
                ->find($id);

            if (! $address) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dirección de envío no encontrada.',
                ], 404);
            }

            DB::transaction(function () use ($address, $request) {
                $address->update([
                    'address' => $request->address,
                    'city' => $request->city,
                    'state' => $request->state,
                    'zip_code' => $request->zip_code,
                    'country' => $request->country,
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Dirección de envío actualizada correctamente.',
                'data' => [
                    'address' => $address->fresh(),
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al actualizar dirección de envío.', [
                'user_id' => optional($request->user())->id,
                'address_id' => $id,
                'payload' => $request->validated(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al actualizar la dirección de envío.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE /api/v1/shipping-addresses/{id}
    |--------------------------------------------------------------------------
    |
    | Elimina una dirección del usuario autenticado.
    |
    | Nota:
    | En la BD, orders.user_address_id tiene ON DELETE SET NULL.
    | Eso permite eliminar una dirección sin eliminar la orden histórica.
    |
    */

    #[OA\Delete(
        path: '/api/v1/shipping-addresses/{id}',
        summary: 'Eliminar dirección de envío',
        description: 'Elimina una dirección de envío específica del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Shipping Addresses'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID de la dirección de envío.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Dirección eliminada correctamente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Dirección no encontrada'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();

            $address = ShippingAddress::query()
                ->where('user_id', $user->id)
                ->find($id);

            if (! $address) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dirección de envío no encontrada.',
                ], 404);
            }

            DB::transaction(function () use ($address) {
                $address->delete();
            });

            return response()->json([
                'success' => true,
                'message' => 'Dirección de envío eliminada correctamente.',
            ]);
        } catch (Throwable $e) {
            Log::error('Error al eliminar dirección de envío.', [
                'user_id' => optional($request->user())->id,
                'address_id' => $id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al eliminar la dirección de envío.',
            ], 500);
        }
    }
}
