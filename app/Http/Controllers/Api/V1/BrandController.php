<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(
    name: 'Brands',
    description: 'Endpoints públicos para consultar marcas y productos por marca.'
)]
class BrandController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/brands
    |--------------------------------------------------------------------------
    |
    | Lista marcas del ecommerce.
    | Endpoint público, no requiere autenticación.
    |
    */

    #[OA\Get(
        path: '/api/v1/brands',
        summary: 'Listar marcas',
        description: 'Devuelve el listado paginado de marcas. Permite búsqueda opcional por nombre o descripción.',
        tags: ['Brands'],
        parameters: [
            new OA\Parameter(
                name: 'search',
                in: 'query',
                required: false,
                description: 'Texto para buscar marcas por nombre o descripción.',
                schema: new OA\Schema(type: 'string', example: 'samsung')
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
                description: 'Marcas obtenidas correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Marcas obtenidas correctamente.'),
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

            $brands = Brand::query()
                /*
                |--------------------------------------------------------------------------
                | Conteo de productos activos
                |--------------------------------------------------------------------------
                |
                | El frontend podrá usar active_products_count para mostrar
                | cuántos productos visibles tiene una marca.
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
                'message' => 'Marcas obtenidas correctamente.',
                'data' => $brands,
            ]);
        } catch (Throwable $e) {
            Log::error('Error al listar marcas.', [
                'filters' => $request->all(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener las marcas.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/brands/{slug}
    |--------------------------------------------------------------------------
    |
    | Muestra una marca específica usando su slug.
    |
    */

    #[OA\Get(
        path: '/api/v1/brands/{slug}',
        summary: 'Ver marca por slug',
        description: 'Devuelve el detalle de una marca usando su slug.',
        tags: ['Brands'],
        parameters: [
            new OA\Parameter(
                name: 'slug',
                in: 'path',
                required: true,
                description: 'Slug único de la marca.',
                schema: new OA\Schema(type: 'string', example: 'samsung')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Marca obtenida correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Marca obtenida correctamente.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Marca no encontrada'),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function show(string $slug): JsonResponse
    {
        try {
            $brand = Brand::query()
                ->withCount([
                    'products as active_products_count' => function ($query) {
                        $query->where('status', 'active');
                    }
                ])
                ->where('slug', $slug)
                ->first();

            if (! $brand) {
                return response()->json([
                    'success' => false,
                    'message' => 'Marca no encontrada.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Marca obtenida correctamente.',
                'data' => [
                    'brand' => $brand,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al obtener marca por slug.', [
                'slug' => $slug,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener la marca.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET /api/v1/brands/{slug}/products
    |--------------------------------------------------------------------------
    |
    | Lista productos activos pertenecientes a una marca.
    |
    */

    #[OA\Get(
        path: '/api/v1/brands/{slug}/products',
        summary: 'Listar productos por marca',
        description: 'Devuelve productos activos pertenecientes a una marca específica.',
        tags: ['Brands'],
        parameters: [
            new OA\Parameter(
                name: 'slug',
                in: 'path',
                required: true,
                description: 'Slug único de la marca.',
                schema: new OA\Schema(type: 'string', example: 'samsung')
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
                description: 'Productos de la marca obtenidos correctamente',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Productos de la marca obtenidos correctamente.'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Marca no encontrada'),
            new OA\Response(response: 500, description: 'Error interno del servidor')
        ]
    )]
    public function products(Request $request, string $slug): JsonResponse
    {
        try {
            $brand = Brand::where('slug', $slug)->first();

            if (! $brand) {
                return response()->json([
                    'success' => false,
                    'message' => 'Marca no encontrada.',
                ], 404);
            }

            $perPage = min((int) $request->get('per_page', 12), 100);
            $sort = $request->get('sort', 'latest');

            $productsQuery = $brand->products()
                ->with(['category', 'brand'])
                ->where('status', 'active');

            /*
            |--------------------------------------------------------------------------
            | Ordenamiento de productos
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
                'message' => 'Productos de la marca obtenidos correctamente.',
                'data' => [
                    'brand' => $brand,
                    'products' => $products,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Error al listar productos por marca.', [
                'slug' => $slug,
                'filters' => $request->all(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al obtener los productos de la marca.',
            ], 500);
        }
    }
}
