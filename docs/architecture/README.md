# Documentación de Arquitectura - Ecommerce API

Índice de la documentación arquitectónica del proyecto.

## Contenido

| Documento | Descripción |
|-----------|-------------|
| [Visión General](overview.md) | Diagrama C4 de contexto y containers, stack tecnológico, decisiones arquitectónicas |
| [Modelo de Datos](data-model.md) | ERD detallado, especificación de tablas, índices, relaciones, restricciones |
| [Flujos de API](api-flows.md) | Diagramas de secuencia para cada flujo: auth, catálogo, carrito, checkout, pagos |
| [Arquitectura de Seguridad](security.md) | Autenticación Sanctum, autorización, validación, protección de datos |
| [Casos de Uso](use-cases.md) | Especificación detallada de cada caso de uso con actores, precondiciones y flujos |

## Convenciones del Proyecto

- **API Versioning**: URL prefix `/api/v1/`
- **Autenticación**: Bearer tokens via Laravel Sanctum
- **Formato Respuesta**: `{ success: bool, message: string, data: mixed }`
- **Códigos HTTP**: 200, 201, 400, 401, 403, 404, 422, 500
- **Paginación**: Parámetro `per_page` (default 10-12, max 100)
- **Logging**: Centralizado con contexto (user_id, payload, trace)
- **Transacciones**: `DB::transaction` en operaciones críticas (checkout, pagos)
