<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Wishlist\WishlistRequest;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(
    name: 'Wishlist',
    description: 'Endpoints privados para gestionar la lista de deseos del usuario autenticado.'
)]
class WishlistController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/wishlist
    |--------------------------------------------------------------------------
    |
    | Devuelve todos los productos favoritos del usuario autenticado.
    |
    | Este endpoint será usado por el frontend para mostrar:
    | - página de favoritos
    | - lista de deseos
    | - productos guardados para comprar después
    |
    */

    #[OA\Get(
        path: '/api/v1/wishlist',
        summary: 'Ver lista de deseos',
        description: 'Devuelve los productos agregados a la lista de deseos del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Wishlist'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de deseos obtenida correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Lista de deseos obtenida correctamente.'),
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

            $wishlist = Wishlist::query()
                ->with(['product.category', 'product.brand'])
                ->where('user_id', $user->id)
                ->latest()
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Lista de deseos obtenida correctamente.',
                'data' => [
                    'items' => $wishlist,
                    'total_items' => $wishlist->count(),
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al obtener wishlist del usuario.', [
                'user_id' => optional($request->user())->id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener la lista de deseos.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | POST /api/v1/wishlist
    |--------------------------------------------------------------------------
    |
    | Agrega un producto activo a la lista de deseos.
    |
    | Regla:
    | Si el producto ya existe en la wishlist del usuario,
    | no lo duplicamos; solo devolvemos el registro existente.
    |
    */

    #[OA\Post(
        path: '/api/v1/wishlist',
        summary: 'Agregar producto a wishlist',
        description: 'Agrega un producto activo a la lista de deseos del usuario autenticado.',
        security: [['bearerAuth' => []]],
        tags: ['Wishlist'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['product_id'],
                properties: [
                    new OA\Property(property: 'product_id', type: 'integer', example: 1),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Producto agregado a wishlist'),
            new OA\Response(response: 200, description: 'El producto ya existía en wishlist'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Producto no encontrado o inactivo'),
            new OA\Response(response: 422, description: 'Error de validación'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function store(WishlistRequest $request): JsonResponse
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

            $existingWishlistItem = Wishlist::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->first();

            if ($existingWishlistItem) {
                return response()->json([
                    'success' => true,
                    'message' => 'El producto ya se encuentra en la lista de deseos.',
                    'data' => [
                        'item' => $existingWishlistItem->load(['product.category', 'product.brand']),
                        'is_favorite' => true,
                    ],
                ]);
            }

            $wishlistItem = DB::transaction(function () use ($user, $product) {
                return Wishlist::create([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                ])->load(['product.category', 'product.brand']);
            });

            return response()->json([
                'success' => true,
                'message' => 'Producto agregado a la lista de deseos correctamente.',
                'data' => [
                    'item' => $wishlistItem,
                    'is_favorite' => true,
                ],
            ], 201);
        } catch (Throwable $e) {
            Log::error('Error al agregar producto a wishlist.', [
                'user_id' => optional($request->user())->id,
                'payload' => $request->validated(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al agregar el producto a la lista de deseos.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE /api/v1/wishlist/{product_id}
    |--------------------------------------------------------------------------
    |
    | Elimina un producto de la wishlist usando product_id.
    |
    | Importante:
    | No usamos el ID del registro wishlist, sino el ID del producto,
    | porque para el frontend es más práctico eliminar por producto.
    |
    */

    #[OA\Delete(
        path: '/api/v1/wishlist/{product_id}',
        summary: 'Eliminar producto de wishlist',
        description: 'Elimina un producto de la lista de deseos del usuario autenticado usando el ID del producto.',
        security: [['bearerAuth' => []]],
        tags: ['Wishlist'],
        parameters: [
            new OA\Parameter(
                name: 'product_id',
                in: 'path',
                required: true,
                description: 'ID del producto que se eliminará de la wishlist.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Producto eliminado de wishlist'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Producto no encontrado en wishlist'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function destroy(Request $request, int $productId): JsonResponse
    {
        try {
            $user = $request->user();

            $wishlistItem = Wishlist::query()
                ->where('user_id', $user->id)
                ->where('product_id', $productId)
                ->first();

            if (! $wishlistItem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Producto no encontrado en la lista de deseos.',
                ], 404);
            }

            $wishlistItem->delete();

            return response()->json([
                'success' => true,
                'message' => 'Producto eliminado de la lista de deseos correctamente.',
                'data' => [
                    'product_id' => $productId,
                    'is_favorite' => false,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al eliminar producto de wishlist.', [
                'user_id' => optional($request->user())->id,
                'product_id' => $productId,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al eliminar el producto de la lista de deseos.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | POST /api/v1/wishlist/toggle
    |--------------------------------------------------------------------------
    |
    | Alterna el estado favorito de un producto.
    |
    | Si existe en wishlist:
    | - lo elimina
    | - devuelve is_favorite = false
    |
    | Si no existe:
    | - lo agrega
    | - devuelve is_favorite = true
    |
    | Este endpoint es ideal para botones tipo corazón en el frontend.
    |
    */

    #[OA\Post(
        path: '/api/v1/wishlist/toggle',
        summary: 'Alternar favorito',
        description: 'Agrega o elimina un producto de la wishlist según su estado actual.',
        security: [['bearerAuth' => []]],
        tags: ['Wishlist'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['product_id'],
                properties: [
                    new OA\Property(property: 'product_id', type: 'integer', example: 1),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Estado favorito actualizado'),
            new OA\Response(response: 401, description: 'No autenticado'),
            new OA\Response(response: 404, description: 'Producto no encontrado o inactivo'),
            new OA\Response(response: 422, description: 'Error de validación'),
            new OA\Response(response: 500, description: 'Error interno del servidor'),
        ]
    )]
    public function toggle(WishlistRequest $request): JsonResponse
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

            $wishlistItem = Wishlist::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->first();

            if ($wishlistItem) {
                DB::transaction(function () use ($wishlistItem) {
                    $wishlistItem->delete();
                });

                return response()->json([
                    'success' => true,
                    'message' => 'Producto eliminado de la lista de deseos.',
                    'data' => [
                        'product_id' => $product->id,
                        'is_favorite' => false,
                    ],
                ]);
            }

            $newWishlistItem = DB::transaction(function () use ($user, $product) {
                return Wishlist::create([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                ])->load(['product.category', 'product.brand']);
            });

            return response()->json([
                'success' => true,
                'message' => 'Producto agregado a la lista de deseos.',
                'data' => [
                    'item' => $newWishlistItem,
                    'is_favorite' => true,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al alternar producto en wishlist.', [
                'user_id' => optional($request->user())->id,
                'payload' => $request->validated(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al actualizar la lista de deseos.',
            ], 500);
        }
    }
}
