<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\PayPalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(
    name: 'PayPal',
    description: 'Endpoints para crear y capturar pagos con PayPal Sandbox.'
)]
class PayPalController extends Controller
{
    public function __construct(
        private readonly PayPalService $payPalService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | POST /api/v1/payments/paypal/create/{order_id}
    |--------------------------------------------------------------------------
    |
    | Crea una orden de PayPal para una orden local pendiente.
    |
    */

    #[OA\Post(
        path: '/api/v1/payments/paypal/create/{order_id}',
        summary: 'Crear orden PayPal',
        description: 'Crea una orden en PayPal para una orden local pendiente y devuelve la URL de aprobación.',
        security: [['bearerAuth' => []]],
        tags: ['PayPal'],
        parameters: [
            new OA\Parameter(
                name: 'order_id',
                in: 'path',
                required: true,
                description: 'ID de la orden local pendiente.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Orden PayPal creada correctamente'),
            new OA\Response(response: 400, description: 'La orden no está pendiente o ya fue pagada'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Orden no encontrada'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function create(Request $request, int $orderId): JsonResponse
    {
        try {
            $user = $request->user();

            $order = Order::query()
                ->with(['latestPayment', 'items.product'])
                ->where('user_id', $user->id)
                ->find($orderId);

            if (! $order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Orden no encontrada.',
                ], 404);
            }

            if (! $order->isPending()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se puede pagar una orden pendiente.',
                    'data' => [
                        'current_status' => $order->status,
                    ],
                ], 400);
            }

            $payment = $order->latestPayment;

            if (! $payment || $payment->status !== Payment::STATUS_PENDING) {
                return response()->json([
                    'success' => false,
                    'message' => 'La orden no tiene un pago pendiente disponible.',
                ], 400);
            }

            /*
            |--------------------------------------------------------------------------
            | Si ya existe una orden PayPal pendiente
            |--------------------------------------------------------------------------
            |
            | Si payment.transaction_id ya tiene un valor, puede ser un PayPal Order ID.
            | Para evitar confusión en pruebas, crearemos una nueva orden PayPal
            | y actualizaremos transaction_id con el nuevo ID.
            |
            */

            $paypalResult = $this->payPalService->createOrder($order);

            $payment->update([
                'transaction_id' => $paypalResult['paypal_order_id'],
                'transaction_json' => [
                    'create_order_response' => $paypalResult['paypal_order'],
                ],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Orden PayPal creada correctamente.',
                'data' => [
                    'order_id' => $order->id,
                    'payment_id' => $payment->id,
                    'paypal_order_id' => $paypalResult['paypal_order_id'],
                    'approval_url' => $paypalResult['approval_url'],
                    'next_step' => 'Redirige al usuario a approval_url para aprobar el pago en PayPal.',
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al crear orden PayPal.', [
                'user_id' => optional($request->user())->id,
                'order_id' => $orderId,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al crear la orden de PayPal.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/payments/paypal/success
    |--------------------------------------------------------------------------
    |
    | PayPal redirige aquí después de que el usuario aprueba el pago.
    | Query esperada:
    | - token: PayPal Order ID.
    |
    */

    #[OA\Get(
        path: '/api/v1/payments/paypal/success',
        summary: 'Retorno exitoso PayPal',
        description: 'Captura el pago aprobado en PayPal y actualiza la orden local a paid.',
        tags: ['PayPal'],
        parameters: [
            new OA\Parameter(
                name: 'token',
                in: 'query',
                required: true,
                description: 'PayPal Order ID devuelto por PayPal.',
                schema: new OA\Schema(type: 'string', example: '9XY123456789')
            ),
            new OA\Parameter(
                name: 'PayerID',
                in: 'query',
                required: false,
                description: 'ID del pagador devuelto por PayPal.',
                schema: new OA\Schema(type: 'string', example: 'ABC123')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Pago capturado correctamente'),
            new OA\Response(response: 400, description: 'Token faltante o pago no completado'),
            new OA\Response(response: 404, description: 'Pago local no encontrado'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function success(Request $request): JsonResponse
    {
        try {
            $paypalOrderId = $request->query('token');

            if (! $paypalOrderId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token de PayPal no recibido.',
                ], 400);
            }

            $payment = Payment::query()
                ->with(['order.items.product', 'order.user'])
                ->where('transaction_id', $paypalOrderId)
                ->first();

            if (! $payment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pago local no encontrado para esta orden PayPal.',
                ], 404);
            }

            $order = $payment->order;

            if (! $order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Orden local no encontrada.',
                ], 404);
            }

            /*
            |--------------------------------------------------------------------------
            | Idempotencia básica
            |--------------------------------------------------------------------------
            |
            | Si por alguna razón PayPal redirige dos veces, no volvemos a descontar
            | stock ni a procesar el pedido si ya está pagado.
            |
            */

            if ($order->isPaid() && $payment->isCompleted()) {
                return response()->json([
                    'success' => true,
                    'message' => 'El pago ya había sido procesado correctamente.',
                    'data' => [
                        'order' => $order->load(['items.product', 'latestPayment']),
                        'payment' => $payment,
                    ],
                ]);
            }

            $captureResponse = $this->payPalService->captureOrder($paypalOrderId);

            $paypalStatus = $captureResponse['status'] ?? null;

            if ($paypalStatus !== 'COMPLETED') {
                $payment->markAsFailed([
                    'paypal_order_id' => $paypalOrderId,
                    'capture_response' => $captureResponse,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'PayPal no confirmó el pago como completado.',
                    'data' => [
                        'paypal_status' => $paypalStatus,
                    ],
                ], 400);
            }

            /*
            |--------------------------------------------------------------------------
            | Extraer Capture ID
            |--------------------------------------------------------------------------
            |
            | PayPal suele devolver el ID de captura dentro de purchase_units.
            | Lo guardaremos dentro de transaction_json para auditoría.
            |
            */

            $captureId = data_get(
                $captureResponse,
                'purchase_units.0.payments.captures.0.id'
            );

            DB::transaction(function () use ($order, $payment, $paypalOrderId, $captureId, $captureResponse) {
                /*
                |--------------------------------------------------------------------------
                | Descontar stock
                |--------------------------------------------------------------------------
                |
                | Bloqueamos cada producto para evitar inconsistencias si existen
                | compras simultáneas.
                |
                */

                foreach ($order->items as $item) {
                    $product = Product::query()
                        ->lockForUpdate()
                        ->find($item->product_id);

                    if (! $product) {
                        throw new \RuntimeException('Producto no encontrado al descontar stock.');
                    }

                    if ($product->stock < $item->quantity) {
                        throw new \RuntimeException('Stock insuficiente al confirmar pago.');
                    }

                    $product->decrement('stock', $item->quantity);
                }

                /*
                |--------------------------------------------------------------------------
                | Marcar pago como completado
                |--------------------------------------------------------------------------
                |
                | Conservamos el PayPal Order ID y Capture ID en transaction_json.
                |
                */

                $payment->markAsCompleted($paypalOrderId, [
                    'paypal_order_id' => $paypalOrderId,
                    'capture_id' => $captureId,
                    'capture_response' => $captureResponse,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Marcar orden como pagada
                |--------------------------------------------------------------------------
                */

                $order->markAsPaid();

                /*
                |--------------------------------------------------------------------------
                | Eliminar del carrito solo los productos pagados
                |--------------------------------------------------------------------------
                |
                | Como el usuario pudo elegir productos específicos del carrito,
                | no vaciamos todo el carrito.
                |
                */

                $paidProductIds = $order->items->pluck('product_id')->values();

                Cart::query()
                    ->where('user_id', $order->user_id)
                    ->whereIn('product_id', $paidProductIds)
                    ->delete();
            });

            return response()->json([
                'success' => true,
                'message' => 'Pago capturado correctamente. Orden marcada como pagada.',
                'data' => [
                    'order' => $order->fresh(['items.product', 'shippingAddress', 'latestPayment']),
                    'payment' => $payment->fresh(),
                    'paypal_order_id' => $paypalOrderId,
                    'capture_id' => $captureId,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al procesar retorno exitoso de PayPal.', [
                'query' => $request->query(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al capturar el pago de PayPal.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/payments/paypal/cancel
    |--------------------------------------------------------------------------
    |
    | PayPal redirige aquí si el usuario cancela el pago.
    |
    */

    #[OA\Get(
        path: '/api/v1/payments/paypal/cancel',
        summary: 'Retorno cancelado PayPal',
        description: 'Retorno usado cuando el usuario cancela el flujo de pago en PayPal.',
        tags: ['PayPal'],
        parameters: [
            new OA\Parameter(
                name: 'token',
                in: 'query',
                required: false,
                description: 'PayPal Order ID si PayPal lo envía.',
                schema: new OA\Schema(type: 'string', example: '9XY123456789')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Pago cancelado por el usuario'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function cancel(Request $request): JsonResponse
    {
        try {
            $paypalOrderId = $request->query('token');

            if ($paypalOrderId) {
                $payment = Payment::query()
                    ->where('transaction_id', $paypalOrderId)
                    ->where('status', Payment::STATUS_PENDING)
                    ->first();

                if ($payment) {
                    $payment->update([
                        'transaction_json' => array_merge($payment->transaction_json ?? [], [
                            'cancel_response' => [
                                'paypal_order_id' => $paypalOrderId,
                                'message' => 'El usuario canceló el pago en PayPal.',
                                'query' => $request->query(),
                            ],
                        ]),
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Pago cancelado por el usuario. La orden continuará pendiente.',
                'data' => [
                    'paypal_order_id' => $paypalOrderId,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al procesar cancelación PayPal.', [
                'query' => $request->query(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al procesar la cancelación de PayPal.',
            ], 500);
        }
    }
}
