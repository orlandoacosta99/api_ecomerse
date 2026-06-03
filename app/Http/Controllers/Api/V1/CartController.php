<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Cart\AddCartRequest;
use App\Http\Requests\Api\Cart\UpdateCartRequest;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(
    name: 'Cart',
    description: 'Endpoints privados para gestionar el carrito de compras del usuario autenticado.'
)]
class CartController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/cart
    |--------------------------------------------------------------------------
    |
    | Devuelve todos los productos agregados al carrito del usuario autenticado.
    |
    */

    #[OA\Get(
        path: '/api/v1/cart',
        summary: 'Ver carrito del usuario',
        description: 'Devuelve los productos agregados al carrito del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Cart'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Carrito obtenido correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Carrito obtenido correctamente.'),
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

            $cartItems = Cart::query()
                ->with(['product.category', 'product.brand'])
                ->where('user_id', $user->id)
                ->latest()
                ->get();

            $summary = $this->buildCartSummary($cartItems);

            return response()->json([
                'success' => true,
                'message' => 'Carrito obtenido correctamente.',
                'data' => [
                    'items' => $cartItems,
                    'summary' => $summary,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al obtener carrito del usuario.', [
                'user_id' => optional($request->user())->id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener el carrito.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | POST /api/v1/cart
    |--------------------------------------------------------------------------
    |
    | Agrega un producto activo al carrito.
    |
    | Si el producto ya existe en el carrito del usuario, aumentamos la cantidad.
    | Validamos stock antes de guardar.
    |
    */

    #[OA\Post(
        path: '/api/v1/cart',
        summary: 'Agregar producto al carrito',
        description: 'Agrega un producto activo al carrito del usuario autenticado. Si ya existe, incrementa la cantidad.',
        security: [['bearerAuth' => []]],
        tags: ['Cart'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['product_id', 'quantity'],
                properties: [
                    new OA\Property(property: 'product_id', type: 'integer', example: 1),
                    new OA\Property(property: 'quantity', type: 'integer', example: 2),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Producto agregado al carrito'),
            new OA\Response(response: 400, description: 'Stock insuficiente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Producto no encontrado o inactivo'),
            new OA\Response(response: 422, description: 'Error de validación'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function store(AddCartRequest $request): JsonResponse
    {
        try {
            $user = $request->user();

            $product = Product::query()
                ->where('status', 'active')
                ->find($request->product_id);

            if (! $product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Producto no encontrado o inactivo.',
                ], 404);
            }

            $existingCartItem = Cart::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->first();

            $newQuantity = $existingCartItem
                ? $existingCartItem->quantity + (int) $request->quantity
                : (int) $request->quantity;

            if ($newQuantity > $product->stock) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stock insuficiente para agregar esa cantidad al carrito.',
                    'data' => [
                        'available_stock' => $product->stock,
                        'requested_quantity' => $newQuantity,
                    ],
                ], 400);
            }

            /*
            |--------------------------------------------------------------------------
            | Precio del carrito
            |--------------------------------------------------------------------------
            |
            | Si price2 tiene valor, lo tomamos como precio promocional.
            | Si no tiene valor, usamos price.
            |
            */

            $unitPrice = $product->price2 ?? $product->price;

            $cartItem = DB::transaction(function () use ($existingCartItem, $user, $product, $newQuantity, $unitPrice) {
                if ($existingCartItem) {
                    $existingCartItem->update([
                        'quantity' => $newQuantity,
                        'price' => $unitPrice,
                        'sub_total' => $unitPrice * $newQuantity,
                    ]);

                    return $existingCartItem->fresh(['product.category', 'product.brand']);
                }

                return Cart::create([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                    'quantity' => $newQuantity,
                    'price' => $unitPrice,
                    'sub_total' => $unitPrice * $newQuantity,
                ])->load(['product.category', 'product.brand']);
            });

            return response()->json([
                'success' => true,
                'message' => 'Producto agregado al carrito correctamente.',
                'data' => [
                    'item' => $cartItem,
                ],
            ], 201);
        } catch (Throwable $e) {
            Log::error('Error al agregar producto al carrito.', [
                'user_id' => optional($request->user())->id,
                'payload' => $request->validated(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al agregar el producto al carrito.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PUT /api/v1/cart/{id}
    |--------------------------------------------------------------------------
    |
    | Actualiza la cantidad de un item del carrito.
    |
    | Solo permite modificar items que pertenecen al usuario autenticado.
    |
    */

    #[OA\Put(
        path: '/api/v1/cart/{id}',
        summary: 'Actualizar cantidad de item del carrito',
        description: 'Actualiza la cantidad de un producto dentro del carrito del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Cart'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID del item del carrito.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['quantity'],
                properties: [
                    new OA\Property(property: 'quantity', type: 'integer', example: 3),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Item actualizado correctamente'),
            new OA\Response(response: 400, description: 'Stock insuficiente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Item no encontrado'),
            new OA\Response(response: 422, description: 'Error de validación'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function update(UpdateCartRequest $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();

            $cartItem = Cart::query()
                ->with('product')
                ->where('user_id', $user->id)
                ->find($id);

            if (! $cartItem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Item del carrito no encontrado.',
                ], 404);
            }

            $product = $cartItem->product;

            if (! $product || $product->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'El producto ya no está disponible.',
                ], 400);
            }

            $newQuantity = (int) $request->quantity;

            if ($newQuantity > $product->stock) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stock insuficiente para actualizar esa cantidad.',
                    'data' => [
                        'available_stock' => $product->stock,
                        'requested_quantity' => $newQuantity,
                    ],
                ], 400);
            }

            $unitPrice = $product->price2 ?? $product->price;

            DB::transaction(function () use ($cartItem, $newQuantity, $unitPrice) {
                $cartItem->update([
                    'quantity' => $newQuantity,
                    'price' => $unitPrice,
                    'sub_total' => $unitPrice * $newQuantity,
                ]);
            });

            $cartItem = $cartItem->fresh(['product.category', 'product.brand']);

            return response()->json([
                'success' => true,
                'message' => 'Item del carrito actualizado correctamente.',
                'data' => [
                    'item' => $cartItem,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al actualizar item del carrito.', [
                'user_id' => optional($request->user())->id,
                'cart_item_id' => $id,
                'payload' => $request->validated(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al actualizar el item del carrito.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE /api/v1/cart/{id}
    |--------------------------------------------------------------------------
    |
    | Elimina un producto del carrito del usuario autenticado.
    |
    */

    #[OA\Delete(
        path: '/api/v1/cart/{id}',
        summary: 'Eliminar item del carrito',
        description: 'Elimina un item específico del carrito del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Cart'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID del item del carrito.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Item eliminado correctamente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Item no encontrado'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();

            $cartItem = Cart::query()
                ->where('user_id', $user->id)
                ->find($id);

            if (! $cartItem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Item del carrito no encontrado.',
                ], 404);
            }

            $cartItem->delete();

            return response()->json([
                'success' => true,
                'message' => 'Item eliminado del carrito correctamente.',
            ]);
        } catch (Throwable $e) {
            Log::error('Error al eliminar item del carrito.', [
                'user_id' => optional($request->user())->id,
                'cart_item_id' => $id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al eliminar el item del carrito.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE /api/v1/cart/clear
    |--------------------------------------------------------------------------
    |
    | Vacía completamente el carrito del usuario autenticado.
    |
    */

    #[OA\Delete(
        path: '/api/v1/cart/clear',
        summary: 'Vaciar carrito',
        description: 'Elimina todos los items del carrito del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Cart'],
        responses: [
            new OA\Response(response: 200, description: 'Carrito vaciado correctamente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function clear(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            DB::transaction(function () use ($user) {
                Cart::query()
                    ->where('user_id', $user->id)
                    ->delete();
            });

            return response()->json([
                'success' => true,
                'message' => 'Carrito vaciado correctamente.',
            ]);
        } catch (Throwable $e) {
            Log::error('Error al vaciar carrito del usuario.', [
                'user_id' => optional($request->user())->id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al vaciar el carrito.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/cart/summary
    |--------------------------------------------------------------------------
    |
    | Devuelve resumen del carrito:
    | - cantidad de items distintos
    | - cantidad total de productos
    | - subtotal
    | - total
    |
    | Para el MVP, total será igual al subtotal.
    | Luego podemos agregar cupones, impuestos o costo de envío.
    |
    */

    #[OA\Get(
        path: '/api/v1/cart/summary',
        summary: 'Resumen del carrito',
        description: 'Devuelve totales y conteos del carrito del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Cart'],
        responses: [
            new OA\Response(response: 200, description: 'Resumen obtenido correctamente'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function summary(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $cartItems = Cart::query()
                ->where('user_id', $user->id)
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Resumen del carrito obtenido correctamente.',
                'data' => [
                    'summary' => $this->buildCartSummary($cartItems),
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al obtener resumen del carrito.', [
                'user_id' => optional($request->user())->id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener el resumen del carrito.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Método privado: resumen del carrito
    |--------------------------------------------------------------------------
    |
    | Centralizamos el cálculo para reutilizarlo en index y summary.
    |
    */

    private function buildCartSummary($cartItems): array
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
