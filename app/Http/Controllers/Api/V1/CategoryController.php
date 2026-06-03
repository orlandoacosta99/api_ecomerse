<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(
    name: 'Categories',
    description: 'Endpoints públicos para consultar categorías y productos por categoría.'
)]
class CategoryController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/categories
    |--------------------------------------------------------------------------
    |
    | Lista las categorías del ecommerce.
    | Este endpoint es público y no requiere token.
    |
    | Permite búsqueda opcional por nombre o descripción.
    |
    */

    #[OA\Get(
        path: '/api/v1/categories',
        summary: 'Listar categorías',
        description: 'Devuelve el listado paginado de categorías. Permite búsqueda opcional por nombre o descripción.',
        tags: ['Categories'],
        parameters: [
            new OA\Parameter(
                name: 'search',
                in: 'query',
                required: false,
                description: 'Texto para buscar categorías por nombre o descripción.',
                schema: new OA\Schema(type: 'string', example: 'laptop')
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                description: 'Cantidad de registros por página.',
                schema: new OA\Schema(type: 'integer', example: 10)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Categorías obtenidas correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Categorías obtenidas correctamente.'),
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
            $perPage = min((int) $request->get('per_page', 10), 100);
            $search = $request->get('search');

            $categories = Category::query()
                /*
                |--------------------------------------------------------------------------
                | withCount de productos activos
                |--------------------------------------------------------------------------
                |
                | Agregamos products_count para que el frontend pueda mostrar
                | cuántos productos activos tiene cada categoría.
                |
                */
                ->withCount([
                    'products as active_products_count' => function ($query) {
                        $query->where('status', 'active');
                    }
                ])
                ->when($search, function ($query) use ($search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'Categorías obtenidas correctamente.',
                'data' => $categories,
            ]);
        } catch (Throwable $e) {
            Log::error('Error al listar categorías.', [
                'filters' => $request->all(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener las categorías.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/categories/{slug}
    |--------------------------------------------------------------------------
    |
    | Muestra una categoría usando su slug.
    | Ideal para frontends web con URL amigables.
    |
    */

    #[OA\Get(
        path: '/api/v1/categories/{slug}',
        summary: 'Ver categoría por slug',
        description: 'Devuelve el detalle de una categoría usando su slug.',
        tags: ['Categories'],
        parameters: [
            new OA\Parameter(
                name: 'slug',
                in: 'path',
                required: true,
                description: 'Slug único de la categoría.',
                schema: new OA\Schema(type: 'string', example: 'laptops')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Categoría obtenida correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Categoría obtenida correctamente.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Categoría no encontrada'),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function show(string $slug): JsonResponse
    {
        try {
            $category = Category::query()
                ->withCount([
                    'products as active_products_count' => function ($query) {
                        $query->where('status', 'active');
                    }
                ])
                ->where('slug', $slug)
                ->first();

            if (! $category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Categoría no encontrada.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Categoría obtenida correctamente.',
                'data' => [
                    'category' => $category,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al obtener categoría por slug.', [
                'slug' => $slug,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener la categoría.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/categories/{slug}/products
    |--------------------------------------------------------------------------
    |
    | Lista productos activos de una categoría.
    |
    | Este endpoint será usado cuando el frontend seleccione una categoría
    | y necesite mostrar sus productos.
    |
    */

    #[OA\Get(
        path: '/api/v1/categories/{slug}/products',
        summary: 'Listar productos por categoría',
        description: 'Devuelve productos activos pertenecientes a una categoría específica.',
        tags: ['Categories'],
        parameters: [
            new OA\Parameter(
                name: 'slug',
                in: 'path',
                required: true,
                description: 'Slug único de la categoría.',
                schema: new OA\Schema(type: 'string', example: 'laptops')
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                description: 'Cantidad de productos por página.',
                schema: new OA\Schema(type: 'integer', example: 12)
            ),
            new OA\Parameter(
                name: 'sort',
                in: 'query',
                required: false,
                description: 'Ordenamiento: latest, price_asc, price_desc, name_asc.',
                schema: new OA\Schema(type: 'string', example: 'latest')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Productos de la categoría obtenidos correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Productos de la categoría obtenidos correctamente.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Categoría no encontrada'),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function products(Request $request, string $slug): JsonResponse
    {
        try {
            $category = Category::where('slug', $slug)->first();

            if (! $category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Categoría no encontrada.',
                ], 404);
            }

            $perPage = min((int) $request->get('per_page', 12), 100);
            $sort = $request->get('sort', 'latest');

            $productsQuery = $category->products()
                ->with(['category', 'brand'])
                ->where('status', 'active');

            /*
            |--------------------------------------------------------------------------
            | Ordenamiento de productos
            |--------------------------------------------------------------------------
            |
            | latest:
            | Más recientes primero.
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
            */

            match ($sort) {
                'price_asc' => $productsQuery->orderBy('price', 'asc'),
                'price_desc' => $productsQuery->orderBy('price', 'desc'),
                'name_asc' => $productsQuery->orderBy('name', 'asc'),
                default => $productsQuery->latest(),
            };

            $products = $productsQuery->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'Productos de la categoría obtenidos correctamente.',
                'data' => [
                    'category' => $category,
                    'products' => $products,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al listar productos por categoría.', [
                'slug' => $slug,
                'filters' => $request->all(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener los productos de la categoría.',
            ], 500);
        }
    }
}
