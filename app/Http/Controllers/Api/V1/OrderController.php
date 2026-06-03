<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(
    name: 'Orders',
    description: 'Endpoints privados para consultar historial, detalle y cancelar órdenes del usuario autenticado.'
)]
class OrderController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/orders
    |--------------------------------------------------------------------------
    |
    | Lista las órdenes del usuario autenticado.
    |
    | Este endpoint será usado por el frontend para mostrar:
    | - historial de pedidos
    | - pedidos pendientes
    | - pedidos pagados
    | - pedidos cancelados
    |
    */

    #[OA\Get(
        path: '/api/v1/orders',
        summary: 'Listar órdenes del usuario',
        description: 'Devuelve el historial de órdenes del usuario autenticado con filtro opcional por estado.',
        security: [['bearerAuth' => []]],
        tags: ['Orders'],
        parameters: [
            new OA\Parameter(
                name: 'status',
                in: 'query',
                required: false,
                description: 'Filtrar por estado: pending, paid, shipped, cancelled.',
                schema: new OA\Schema(type: 'string', example: 'pending')
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                description: 'Cantidad de órdenes por página.',
                schema: new OA\Schema(type: 'integer', example: 10)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Órdenes obtenidas correctamente'),
            new OA\Response(response: 400, description: 'Estado no válido'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $perPage = min((int) $request->get('per_page', 10), 100);
            $status = $request->get('status');

            $allowedStatuses = [
                Order::STATUS_PENDING,
                Order::STATUS_PAID,
                Order::STATUS_SHIPPED,
                Order::STATUS_CANCELLED,
            ];

            if ($status && ! in_array($status, $allowedStatuses, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El estado enviado no es válido.',
                    'data' => [
                        'allowed_statuses' => $allowedStatuses,
                    ],
                ], 400);
            }

            $orders = Order::query()
                /*
                |--------------------------------------------------------------------------
                | Relaciones para el listado
                |--------------------------------------------------------------------------
                |
                | shippingAddress:
                | Dirección usada en el pedido.
                |
                | latestPayment:
                | Último intento de pago asociado a la orden.
                |
                | items_count:
                | Cantidad de líneas de detalle dentro del pedido.
                |
                */
                ->with(['shippingAddress', 'latestPayment'])
                ->withCount('items')
                ->where('user_id', $user->id)
                ->when($status, function ($query) use ($status) {
                    $query->where('status', $status);
                })
                ->latest()
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'Órdenes obtenidas correctamente.',
                'data' => [
                    'orders' => $orders,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al listar órdenes del usuario.', [
                'user_id' => optional($request->user())->id,
                'filters' => $request->all(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener las órdenes.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/orders/{id}
    |--------------------------------------------------------------------------
    |
    | Muestra el detalle completo de una orden del usuario autenticado.
    |
    | Regla:
    | El usuario solo puede ver órdenes que le pertenecen.
    |
    */

    #[OA\Get(
        path: '/api/v1/orders/{id}',
        summary: 'Ver detalle de orden',
        description: 'Devuelve el detalle completo de una orden propia del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Orders'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID de la orden.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Orden obtenida correctamente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Orden no encontrada'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();

            $order = Order::query()
                ->with([
                    'shippingAddress',
                    'items.product.category',
                    'items.product.brand',
                    'payments',
                    'latestPayment',
                ])
                ->where('user_id', $user->id)
                ->find($id);

            if (! $order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Orden no encontrada.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Orden obtenida correctamente.',
                'data' => [
                    'order' => $order,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al obtener detalle de orden.', [
                'user_id' => optional($request->user())->id,
                'order_id' => $id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener la orden.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | POST /api/v1/orders/{id}/cancel
    |--------------------------------------------------------------------------
    |
    | Cancela una orden pendiente del usuario autenticado.
    |
    | Reglas:
    | - Solo se puede cancelar una orden propia.
    | - Solo se puede cancelar si está en estado pending.
    | - Si tiene un pago pendiente, lo marcamos como failed.
    |
    | No se debe cancelar una orden paid desde el frontend cliente.
    | Eso debería gestionarse en un panel administrativo o soporte.
    |
    */

    #[OA\Post(
        path: '/api/v1/orders/{id}/cancel',
        summary: 'Cancelar orden pendiente',
        description: 'Cancela una orden propia siempre que todavía esté en estado pending.',
        security: [['bearerAuth' => []]],
        tags: ['Orders'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID de la orden.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Orden cancelada correctamente'),
            new OA\Response(response: 400, description: 'La orden no puede cancelarse'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Orden no encontrada'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function cancel(Request $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();

            $order = Order::query()
                ->with(['latestPayment'])
                ->where('user_id', $user->id)
                ->find($id);

            if (! $order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Orden no encontrada.',
                ], 404);
            }

            if (! $order->isPending()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se pueden cancelar órdenes pendientes.',
                    'data' => [
                        'current_status' => $order->status,
                    ],
                ], 400);
            }

            DB::transaction(function () use ($order) {
                /*
                |--------------------------------------------------------------------------
                | Cancelar orden
                |--------------------------------------------------------------------------
                |
                | Cambiamos el estado de la orden a cancelled.
                |
                */

                $order->markAsCancelled();

                /*
                |--------------------------------------------------------------------------
                | Marcar pago pendiente como fallido
                |--------------------------------------------------------------------------
                |
                | Si existe un último pago pendiente, lo marcamos como failed.
                | Esto evita que quede un payment pending colgado si el cliente
                | decidió cancelar la orden.
                |
                */

                $latestPayment = $order->latestPayment;

                if ($latestPayment && $latestPayment->status === Payment::STATUS_PENDING) {
                    $latestPayment->markAsFailed([
                        'reason' => 'Orden cancelada por el usuario antes del pago.',
                    ]);
                }
            });

            $order = $order->fresh([
                'shippingAddress',
                'items.product',
                'payments',
                'latestPayment',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Orden cancelada correctamente.',
                'data' => [
                    'order' => $order,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al cancelar orden.', [
                'user_id' => optional($request->user())->id,
                'order_id' => $id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al cancelar la orden.',
            ], 500);
        }
    }
}
