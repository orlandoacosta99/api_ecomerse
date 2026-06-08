# Visión General de la Arquitectura

## Diagrama C4 - Contexto (Nivel 1)

```mermaid
C4Context
    title System Context - Ecommerce API

    Person(cliente, "Cliente", "Usuario que navega y compra productos")
    Person(admin, "Administrador", "Gestiona catálogo y pedidos")

    System(ecommerce, "Ecommerce API", "API RESTful para ecommerce")

    System_Ext(paypal, "PayPal Sandbox", "Procesador de pagos externo")
    System_Ext(frontend, "Frontend", "SPA / Mobile App que consume la API")

    Rel(cliente, frontend, "Navega y compra", "HTTPS")
    Rel(admin, frontend, "Administra", "HTTPS")
    Rel(frontend, ecommerce, "Consume API", "HTTPS/JSON")
    Rel(ecommerce, paypal, "Procesa pagos", "HTTPS/REST")
```

## Diagrama C4 - Containers (Nivel 2)

```mermaid
C4Container
    title Container Diagram - Ecommerce API

    System_Ext(frontend, "Frontend", "React/Vue/Mobile")

    Boundary(api, "Ecommerce API (Laravel 13)") {
        Container(web, "Laravel Routes", "PHP", "api.php - Define rutas y middleware")
        Container(auth, "Auth Module", "PHP", "Sanctum - Register, Login, Logout")
        Container(catalog, "Catalog Module", "PHP", "Products, Categories, Brands, Reviews")
        Container(cart, "Cart Module", "PHP", "Cart, Wishlist, ShippingAddresses")
        Container(checkout, "Checkout Module", "PHP", "Order, OrderItem, Payment")
        Container(paypal_mod, "PayPal Module", "PHP", "PayPalService - createOrder, captureOrder")
        Container(queue, "Queue Worker", "PHP", "Cola de trabajos (database)")
    }

    System_Ext(paypal, "PayPal Sandbox API")
    System_Ext(mysql, "MySQL", "Base de datos relacional")

    Rel(frontend, web, "HTTPS / JSON")
    Rel(web, auth, "Rutas auth")
    Rel(web, catalog, "Rutas catálogo")
    Rel(web, cart, "Rutas carrito")
    Rel(web, checkout, "Rutas checkout")
    Rel(web, paypal_mod, "Rutas PayPal")

    Rel(auth, mysql, "users, personal_access_tokens")
    Rel(catalog, mysql, "products, categories, brands, reviews")
    Rel(cart, mysql, "cart, wishlists, shipping_addresses")
    Rel(checkout, mysql, "orders, order_items, payments")

    Rel(paypal_mod, paypal, "REST API")
    Rel(paypal_mod, mysql, "payments")
```

## Stack Tecnológico

```mermaid
quadrantChart
    title Tech Stack
    x-axis "Bajo nivel" --> "Alto nivel"
    y-axis "Infraestructura" --> "Aplicación"
    quadrant-1 "Core Application"
    quadrant-2 "Web Layer"
    quadrant-3 "Data Layer"
    quadrant-4 "Infrastructure"
    "Laravel 13": [0.35, 0.8]
    "PHP 8.3": [0.25, 0.7]
    "Sanctum": [0.45, 0.65]
    "MySQL": [0.3, 0.25]
    "PayPal API": [0.7, 0.5]
    "Swagger": [0.65, 0.75]
    "Vite+Tailwind": [0.8, 0.85]
    "Queue DB": [0.4, 0.3]
    "Cache DB": [0.35, 0.2]
    "PHPUnit": [0.5, 0.6]
```

## Decisiones Arquitectónicas (ADR)

### ADR-001: Monolito MVC con Laravel
- **Contexto**: Equipo pequeño, MVP temprano
- **Decisión**: Arquitectura monolítica con Laravel MVC
- **Consecuencias**: Fácil desarrollo inicial, escalabilidad horizontal por instancias

### ADR-002: API Versionada por URL Prefix
- **Contexto**: Múltiples clientes pueden coexistir
- **Decisión**: `/api/v1/` como prefijo de ruta
- **Consecuencias**: Evolución de API sin romper clientes existentes

### ADR-003: Sanctum para Autenticación API
- **Contexto**: API stateless para SPA/mobile
- **Decisión**: Tokens Bearer personales con Laravel Sanctum
- **Consecuencias**: Sin sesiones, token en cada request, fácil integración

### ADR-004: Transacciones con Lock Pesimista
- **Contexto**: Concurrencia en descuento de stock
- **Decisión**: `DB::transaction` + `lockForUpdate()` en productos durante captura de pago
- **Consecuencias**: Consistencia de stock, bloqueo de filas durante la transacción

### ADR-005: Preservación de Precios Históricos
- **Contexto**: Precios de productos cambian con el tiempo
- **Decisión**: Guardar `price` y `subtotal` en `order_items` al momento de la compra
- **Consecuencias**: Historial de compras inalterable, ligeramente más almacenamiento
