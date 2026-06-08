<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Ecommerce API',
    description: 'Documentación API REST para el proyecto Ecommerce en Laravel 13'
)]
#[OA\Server(
    url: L5_SWAGGER_CONST_HOST,
    description: 'Servidor de desarrollo'
)]
class TestController extends Controller
{
    #[OA\Get(
        path: '/test',
        summary: 'Endpoint de prueba',
        tags: ['Test'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'API funcionando correctamente',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'success',
                            type: 'boolean',
                            example: true
                        ),
                        new OA\Property(
                            property: 'message',
                            type: 'string',
                            example: 'API Ecommerce Laravel 13 funcionando correctamente'
                        ),
                        new OA\Property(
                            property: 'database',
                            type: 'string',
                            example: 'ecommerce'
                        )
                    ]
                )
            )
        ]
    )]
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'API Ecommerce Laravel 13 funcionando correctamente',
            'database' => 'ecommerce',
        ]);
    }
}
