<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(
    name: 'Products',
    description: 'Endpoints públicos para consultar productos, filtros, búsqueda, destacados, detalle y reseñas.'
)]
class ProductController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/products
    |--------------------------------------------------------------------------
    |
    | Lista productos activos del ecommerce.
    |
    | Este endpoint es público y será usado por cualquier frontend para:
    | - catálogo principal
    | - tienda
    | - listado filtrado
    | - búsquedas con parámetros
    |
    | Solo se devuelven productos con status = active.
    |
    */

    #[OA\Get(
        path: '/api/v1/products',
        summary: 'Listar productos activos',
        description: 'Devuelve productos activos con paginación, filtros por categoría, marca, precio, búsqueda y ordenamiento.',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'search',
                in: 'query',
                required: false,
                description: 'Texto para buscar por nombre o descripción del producto.',
                schema: new OA\Schema(type: 'string', example: 'laptop')
            ),
            new OA\Parameter(
                name: 'category_id',
                in: 'query',
                required: false,
                description: 'ID de categoría.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'brand_id',
                in: 'query',
                required: false,
                description: 'ID de marca.',
                schema: new OA\Schema(type: 'integer', example: 2)
            ),
            new OA\Parameter(
                name: 'min_price',
                in: 'query',
                required: false,
                description: 'Precio mínimo.',
                schema: new OA\Schema(type: 'number', format: 'float', example: 100)
            ),
            new OA\Parameter(
                name: 'max_price',
                in: 'query',
                required: false,
                description: 'Precio máximo.',
                schema: new OA\Schema(type: 'number', format: 'float', example: 500)
            ),
            new OA\Parameter(
                name: 'sort',
                in: 'query',
                required: false,
                description: 'Ordenamiento: latest, price_asc, price_desc, name_asc, name_desc.',
                schema: new OA\Schema(type: 'string', example: 'latest')
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                description: 'Cantidad de productos por página.',
                schema: new OA\Schema(type: 'integer', example: 12)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Productos obtenidos correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Productos obtenidos correctamente.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = min((int) $request->get('per_page', 12), 100);
            $search = $request->get('search');
            $categoryId = $request->get('category_id');
            $brandId = $request->get('brand_id');
            $minPrice = $request->get('min_price');
            $maxPrice = $request->get('max_price');
            $sort = $request->get('sort', 'latest');

            $productsQuery = Product::query()
                /*
                |--------------------------------------------------------------------------
                | Relaciones principales
                |--------------------------------------------------------------------------
                |
                | Cargamos category y brand para que el frontend pueda mostrar:
                | - nombre de categoría
                | - nombre de marca
                | - datos completos del producto
                |
                */
                ->with(['category', 'brand'])
                /*
                |--------------------------------------------------------------------------
                | Conteo y promedio de reseñas
                |--------------------------------------------------------------------------
                |
                | reviews_count:
                | Cantidad de reseñas del producto.
                |
                | reviews_avg_rating:
                | Promedio de rating del producto.
                |
                */
                ->withCount('reviews')
                ->withAvg('reviews', 'rating')
                ->where('status', 'active');

            /*
            |--------------------------------------------------------------------------
            | Filtro por búsqueda
            |--------------------------------------------------------------------------
            |
            | Busca coincidencias por nombre o descripción.
            |
            */

            $productsQuery->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            });

            /*
            |--------------------------------------------------------------------------
            | Filtro por categoría y marca
            |--------------------------------------------------------------------------
            |
            | Estos filtros serán usados por el frontend para páginas de catálogo.
            |
            */

            $productsQuery->when($categoryId, function ($query) use ($categoryId) {
                $query->where('category_id', $categoryId);
            });

            $productsQuery->when($brandId, function ($query) use ($brandId) {
                $query->where('brand_id', $brandId);
            });

            /*
            |--------------------------------------------------------------------------
            | Filtro por rango de precios
            |--------------------------------------------------------------------------
            |
            | min_price:
            | Precio mínimo.
            |
            | max_price:
            | Precio máximo.
            |
            */

            $productsQuery->when($minPrice, function ($query) use ($minPrice) {
                $query->where('price', '>=', $minPrice);
            });

            $productsQuery->when($maxPrice, function ($query) use ($maxPrice) {
                $query->where('price', '<=', $maxPrice);
            });

            /*
            |--------------------------------------------------------------------------
            | Ordenamiento
            |--------------------------------------------------------------------------
            |
            | latest:
            | Productos más recientes primero.
            |
            | price_asc:
            | Precio de menor a mayor.
            |
            | price_desc:
            | Precio de mayor a menor.
            |
            | name_asc:
            | Nombre A-Z.
            |
            | name_desc:
            | Nombre Z-A.
            |
            */

            match ($sort) {
                'price_asc' => $productsQuery->orderBy('price', 'asc'),
                'price_desc' => $productsQuery->orderBy('price', 'desc'),
                'name_asc' => $productsQuery->orderBy('name', 'asc'),
                'name_desc' => $productsQuery->orderBy('name', 'desc'),
                default => $productsQuery->latest(),
            };

            $products = $productsQuery->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'Productos obtenidos correctamente.',
                'data' => $products,
            ]);
        } catch (Throwable $e) {
            Log::error('Error al listar productos.', [
                'filters' => $request->all(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener los productos.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/products/featured
    |--------------------------------------------------------------------------
    |
    | Lista productos destacados para el home.
    |
    | Como la tabla actual no tiene un campo "featured",
    | para el MVP tomaremos los productos activos más recientes.
    |
    */

    #[OA\Get(
        path: '/api/v1/products/featured',
        summary: 'Listar productos destacados',
        description: 'Devuelve productos activos destacados o recientes para la portada del ecommerce.',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'limit',
                in: 'query',
                required: false,
                description: 'Cantidad de productos destacados a devolver.',
                schema: new OA\Schema(type: 'integer', example: 8)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Productos destacados obtenidos correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Productos destacados obtenidos correctamente.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function featured(Request $request): JsonResponse
    {
        try {
            $limit = min((int) $request->get('limit', 8), 50);

            $products = Product::query()
                ->with(['category', 'brand'])
                ->withCount('reviews')
                ->withAvg('reviews', 'rating')
                ->where('status', 'active')
                ->latest()
                ->limit($limit)
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Productos destacados obtenidos correctamente.',
                'data' => [
                    'products' => $products,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al listar productos destacados.', [
                'filters' => $request->all(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener los productos destacados.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/products/search
    |--------------------------------------------------------------------------
    |
    | Búsqueda rápida de productos.
    |
    | Este endpoint será útil para:
    | - barra de búsqueda del frontend
    | - autocompletado
    | - resultados rápidos
    |
    */

    #[OA\Get(
        path: '/api/v1/products/search',
        summary: 'Buscar productos',
        description: 'Busca productos activos por nombre, descripción, categoría o marca.',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'q',
                in: 'query',
                required: true,
                description: 'Texto de búsqueda.',
                schema: new OA\Schema(type: 'string', example: 'iphone')
            ),
            new OA\Parameter(
                name: 'limit',
                in: 'query',
                required: false,
                description: 'Cantidad máxima de resultados.',
                schema: new OA\Schema(type: 'integer', example: 10)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Búsqueda realizada correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Búsqueda realizada correctamente.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 400, description: 'Parámetro de búsqueda requerido'),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function search(Request $request): JsonResponse
    {
        try {
            $q = trim((string) $request->get('q'));
            $limit = min((int) $request->get('limit', 10), 50);

            if ($q === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'El parámetro de búsqueda q es obligatorio.',
                ], 400);
            }

            $products = Product::query()
                ->with(['category', 'brand'])
                ->withCount('reviews')
                ->withAvg('reviews', 'rating')
                ->where('status', 'active')
                ->where(function ($query) use ($q) {
                    $query->where('name', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%")
                        ->orWhereHas('category', function ($categoryQuery) use ($q) {
                            $categoryQuery->where('name', 'like', "%{$q}%");
                        })
                        ->orWhereHas('brand', function ($brandQuery) use ($q) {
                            $brandQuery->where('name', 'like', "%{$q}%");
                        });
                })
                ->orderBy('name')
                ->limit($limit)
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Búsqueda realizada correctamente.',
                'data' => [
                    'query' => $q,
                    'products' => $products,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al buscar productos.', [
                'filters' => $request->all(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al buscar productos.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/products/{slug}
    |--------------------------------------------------------------------------
    |
    | Muestra el detalle completo de un producto activo usando su slug.
    |
    | Devuelve:
    | - producto
    | - categoría
    | - marca
    | - resumen de reseñas
    | - productos relacionados
    |
    */

    #[OA\Get(
        path: '/api/v1/products/{slug}',
        summary: 'Ver detalle de producto',
        description: 'Devuelve el detalle completo de un producto activo usando su slug.',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'slug',
                in: 'path',
                required: true,
                description: 'Slug único del producto.',
                schema: new OA\Schema(type: 'string', example: 'iphone-15-pro')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Producto obtenido correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Producto obtenido correctamente.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Producto no encontrado'),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function show(string $slug): JsonResponse
    {
        try {
            $product = Product::query()
                ->with(['category', 'brand'])
                ->withCount('reviews')
                ->withAvg('reviews', 'rating')
                ->where('status', 'active')
                ->where('slug', $slug)
                ->first();

            if (! $product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Producto no encontrado.',
                ], 404);
            }

            /*
            |--------------------------------------------------------------------------
            | Productos relacionados
            |--------------------------------------------------------------------------
            |
            | Para el MVP tomamos productos activos de la misma categoría,
            | excluyendo el producto actual.
            |
            */

            $relatedProducts = Product::query()
                ->with(['category', 'brand'])
                ->withCount('reviews')
                ->withAvg('reviews', 'rating')
                ->where('status', 'active')
                ->where('category_id', $product->category_id)
                ->where('id', '!=', $product->id)
                ->latest()
                ->limit(4)
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Producto obtenido correctamente.',
                'data' => [
                    'product' => $product,
                    'related_products' => $relatedProducts,
                    'reviews_summary' => [
                        'reviews_count' => $product->reviews_count,
                        'average_rating' => round((float) $product->reviews_avg_rating, 2),
                    ],
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al obtener producto por slug.', [
                'slug' => $slug,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener el producto.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/products/{product_id}/reviews
    |--------------------------------------------------------------------------
    |
    | Lista reseñas visibles de un producto.
    |
    | Este endpoint es público porque las reseñas se mostrarán en
    | el detalle del producto.
    |
    */

    #[OA\Get(
        path: '/api/v1/products/{product_id}/reviews',
        summary: 'Listar reseñas de producto',
        description: 'Devuelve las reseñas públicas de un producto activo.',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'product_id',
                in: 'path',
                required: true,
                description: 'ID del producto.',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                description: 'Cantidad de reseñas por página.',
                schema: new OA\Schema(type: 'integer', example: 10)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Reseñas obtenidas correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Reseñas obtenidas correctamente.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Producto no encontrado'),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function reviews(Request $request, int $productId): JsonResponse
    {
        try {
            $product = Product::query()
                ->where('status', 'active')
                ->find($productId);

            if (! $product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Producto no encontrado.',
                ], 404);
            }

            $perPage = min((int) $request->get('per_page', 10), 100);

            $reviews = Review::query()
                ->with([
                    /*
                    |--------------------------------------------------------------------------
                    | Cargamos solo datos públicos del usuario
                    |--------------------------------------------------------------------------
                    |
                    | No devolvemos email, phone, address ni datos sensibles.
                    |
                    */
                    'user:id,name',
                ])
                ->where('product_id', $product->id)
                ->latest()
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'Reseñas obtenidas correctamente.',
                'data' => [
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'slug' => $product->slug,
                    ],
                    'reviews' => $reviews,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al listar reseñas de producto.', [
                'product_id' => $productId,
                'filters' => $request->all(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener las reseñas del producto.',
            ], 500);
        }
    }
}
