<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Checkout\PlaceOrderRequest;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ShippingAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(
    name: 'Checkout',
    description: 'Endpoints privados para validar carrito, dirección y crear órdenes pendientes de pago.'
)]
class CheckoutController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/checkout
    |--------------------------------------------------------------------------
    |
    | Devuelve el resumen previo a la compra.
    |
    | Este endpoint será usado por el frontend antes de confirmar el pedido.
    | Permite mostrar:
    | - items del carrito
    | - dirección seleccionada, si se envía shipping_address_id
    | - subtotal
    | - total
    |
    */

    #[OA\Get(
        path: '/api/v1/checkout',
        summary: 'Obtener resumen de checkout',
        description: 'Devuelve el resumen del carrito y opcionalmente la dirección de envío seleccionada.',
        security: [['bearerAuth' => []]],
        tags: ['Checkout'],
        parameters: [
            new OA\Parameter(
                name: 'shipping_address_id',
                in: 'query',
                required: false,
                description: 'ID de la dirección de envío seleccionada.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Resumen de checkout obtenido correctamente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Dirección no encontrada'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function show(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $cartItems = Cart::query()
                ->with(['product.category', 'product.brand'])
                ->where('user_id', $user->id)
                ->get();

            $shippingAddress = null;

            if ($request->filled('shipping_address_id')) {
                $shippingAddress = ShippingAddress::query()
                    ->where('user_id', $user->id)
                    ->find($request->shipping_address_id);

                if (! $shippingAddress) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Dirección de envío no encontrada.',
                    ], 404);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Resumen de checkout obtenido correctamente.',
                'data' => [
                    'cart_items' => $cartItems,
                    'shipping_address' => $shippingAddress,
                    'summary' => $this->buildCheckoutSummary($cartItems),
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al obtener resumen de checkout.', [
                'user_id' => optional($request->user())->id,
                'filters' => $request->all(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener el resumen de checkout.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | POST /api/v1/checkout/place-order
    |--------------------------------------------------------------------------
    |
    | Crea una orden pendiente desde el carrito del usuario autenticado.
    |
    | Flujo:
    | 1. Validar dirección de envío.
    | 2. Validar que el carrito no esté vacío.
    | 3. Validar productos activos.
    | 4. Validar stock disponible.
    | 5. Crear order con status pending.
    | 6. Crear order_items.
    | 7. Crear payment pending con método paypal.
    |
    | Importante:
    | En este paso todavía NO marcamos la orden como pagada.
    | Eso se hará cuando PayPal confirme el pago.
    |
    */

    #[OA\Post(
        path: '/api/v1/checkout/place-order',
        summary: 'Crear orden desde productos seleccionados del carrito',
        description: 'Crea una orden pendiente usando solo los items seleccionados del carrito del usuario autenticado y genera un pago pendiente con método PayPal.',
        security: [['bearerAuth' => []]],
        tags: ['Checkout'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['shipping_address_id', 'payment_method', 'cart_item_ids'],
                properties: [
                    new OA\Property(property: 'shipping_address_id', type: 'integer', example: 1),
                    new OA\Property(property: 'payment_method', type: 'string', example: 'paypal'),
                    new OA\Property(
                        property: 'cart_item_ids',
                        type: 'array',
                        description: 'IDs de los items seleccionados de la tabla cart.',
                        items: new OA\Items(type: 'integer'),
                        example: [3, 5, 8]
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Orden creada correctamente'),
            new OA\Response(response: 400, description: 'Carrito vacío, producto inactivo o stock insuficiente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 403, description: 'Uno o más items no pertenecen al usuario autenticado'),
            new OA\Response(response: 404, description: 'Dirección no encontrada'),
            new OA\Response(response: 422, description: 'Error de validación'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function placeOrder(PlaceOrderRequest $request): JsonResponse
    {
        try {
            $user = $request->user();

            /*
            |--------------------------------------------------------------------------
            | Validar dirección de envío
            |--------------------------------------------------------------------------
            |
            | Aunque el FormRequest valida que exista en la tabla,
            | aquí validamos que la dirección pertenezca al usuario autenticado.
            |
            */

            $shippingAddress = ShippingAddress::query()
                ->where('user_id', $user->id)
                ->find($request->shipping_address_id);

            if (! $shippingAddress) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dirección de envío no encontrada.',
                ], 404);
            }

            /*
            |--------------------------------------------------------------------------
            | Obtener únicamente los items seleccionados del carrito
            |--------------------------------------------------------------------------
            |
            | El frontend enviará cart_item_ids.
            |
            | Ejemplo:
            | cart_item_ids: [3, 5, 8]
            |
            | Importante:
            | Además de validar que existan, verificamos que pertenezcan
            | al usuario autenticado usando user_id.
            |
            */

            $selectedCartItemIds = $request->cart_item_ids;

            $cartItems = Cart::query()
                ->with('product')
                ->where('user_id', $user->id)
                ->whereIn('id', $selectedCartItemIds)
                ->get();

            /*
            |--------------------------------------------------------------------------
            | Validar propiedad de los items seleccionados
            |--------------------------------------------------------------------------
            |
            | Si el usuario envía IDs que existen en cart pero pertenecen
            | a otro usuario, no deben pasar.
            |
            */

            if ($cartItems->count() !== count($selectedCartItemIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Uno o más productos seleccionados no pertenecen a tu carrito.',
                ], 403);
            }

            if ($cartItems->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Debes seleccionar al menos un producto del carrito.',
                ], 400);
            }

            /*
            |--------------------------------------------------------------------------
            | Validaciones de negocio
            |--------------------------------------------------------------------------
            |
            | Validamos cada producto seleccionado antes de crear la orden.
            |
            | Reglas:
            | - El producto debe existir.
            | - El producto debe estar activo.
            | - Debe tener stock suficiente.
            |
            */

            foreach ($cartItems as $cartItem) {
                $product = $cartItem->product;

                if (! $product) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Uno de los productos seleccionados ya no existe.',
                        'data' => [
                            'cart_item_id' => $cartItem->id,
                        ],
                    ], 400);
                }

                if ($product->status !== 'active') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Uno de los productos seleccionados ya no está activo.',
                        'data' => [
                            'cart_item_id' => $cartItem->id,
                            'product_id' => $product->id,
                            'product_name' => $product->name,
                        ],
                    ], 400);
                }

                if ($cartItem->quantity > $product->stock) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Stock insuficiente para uno de los productos seleccionados.',
                        'data' => [
                            'cart_item_id' => $cartItem->id,
                            'product_id' => $product->id,
                            'product_name' => $product->name,
                            'requested_quantity' => $cartItem->quantity,
                            'available_stock' => $product->stock,
                        ],
                    ], 400);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Crear orden, detalle y pago pendiente
            |--------------------------------------------------------------------------
            |
            | Solo se crearán order_items con los productos seleccionados,
            | no con todo el carrito.
            |
            */

            $result = DB::transaction(function () use ($user, $request, $cartItems) {
                $totalPrice = 0;

                /*
                |--------------------------------------------------------------------------
                | Calcular total solo de los productos seleccionados
                |--------------------------------------------------------------------------
                |
                | Usamos el precio actual del producto.
                | Si price2 existe, se toma como precio promocional.
                |
                */

                foreach ($cartItems as $cartItem) {
                    $product = $cartItem->product;

                    $unitPrice = $product->price2 !== null
                        ? (float) $product->price2
                        : (float) $product->price;

                    $totalPrice += $unitPrice * $cartItem->quantity;
                }

                $order = Order::create([
                    'user_id' => $user->id,
                    'user_address_id' => $request->shipping_address_id,
                    'total_price' => $totalPrice,
                    'status' => Order::STATUS_PENDING,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Crear detalle de orden
                |--------------------------------------------------------------------------
                |
                | Guardamos price y subtotal para preservar el histórico.
                | Así, si el producto cambia de precio luego, esta compra
                | seguirá mostrando el precio original al momento del checkout.
                |
                */

                foreach ($cartItems as $cartItem) {
                    $product = $cartItem->product;

                    $unitPrice = $product->price2 !== null
                        ? (float) $product->price2
                        : (float) $product->price;

                    $subtotal = $unitPrice * $cartItem->quantity;

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'quantity' => $cartItem->quantity,
                        'price' => $unitPrice,
                        'subtotal' => $subtotal,
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Crear pago pendiente
                |--------------------------------------------------------------------------
                |
                | En este punto todavía no se ha pagado.
                | Solo dejamos el registro preparado para PayPal.
                |
                */

                $payment = Payment::create([
                    'order_id' => $order->id,
                    'payment_method' => Payment::METHOD_PAYPAL,
                    'amount' => $totalPrice,
                    'transaction_id' => null,
                    'transaction_json' => null,
                    'status' => Payment::STATUS_PENDING,
                ]);

                return [
                    'order' => $order->load(['user', 'shippingAddress', 'items.product', 'latestPayment']),
                    'payment' => $payment,
                    'selected_cart_item_ids' => $cartItems->pluck('id')->values(),
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Orden creada correctamente con los productos seleccionados. Continúa con el pago en PayPal.',
                'data' => [
                    'order' => $result['order'],
                    'payment' => $result['payment'],
                    'selected_cart_item_ids' => $result['selected_cart_item_ids'],
                    'next_step' => [
                        'method' => 'POST',
                        'endpoint' => '/api/v1/payments/paypal/create/' . $result['order']->id,
                        'description' => 'Usa este endpoint en el siguiente paso para generar la URL de aprobación de PayPal.',
                    ],
                ],
            ], 201);
        } catch (Throwable $e) {
            Log::error('Error al crear orden desde checkout con productos seleccionados.', [
                'user_id' => optional($request->user())->id,
                'payload' => $request->validated(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al crear la orden.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Método privado: resumen de checkout
    |--------------------------------------------------------------------------
    |
    | Centralizamos el cálculo de totales para reutilizarlo en show().
    |
    | Para el MVP:
    | - shipping = 0
    | - discount = 0
    | - total = subtotal
    |
    | Más adelante podremos agregar cupones, impuestos y costo de envío.
    |
    */

    private function buildCheckoutSummary($cartItems): array
    {
        $itemsCount = $cartItems->count();
        $productsCount = $cartItems->sum('quantity');
        $subtotal = (float) $cartItems->sum('sub_total');

        return [
            'items_count' => $itemsCount,
            'products_count' => $productsCount,
            'subtotal' => round($subtotal, 2),
            'shipping' => 0,
            'discount' => 0,
            'total' => round($subtotal, 2),
        ];
    }
}
