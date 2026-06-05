# Ecommerce API

API RESTful para ecommerce desarrollada con **Laravel 13** + **Sanctum** + **PayPal Sandbox**. Arquitectura monolítica MVC con versionado de API vía URL prefix (`/api/v1`).

---

## Arquitectura del Sistema

```
┌─────────────────────────────────────────────────────────────┐
│                     CLIENTE (Frontend)                       │
│               React / Vue / Angular / Mobile                 │
└────────────────────┬────────────────────────────────────────┘
                     │  HTTPS / JSON
                     ▼
┌─────────────────────────────────────────────────────────────┐
│                   API GATEWAY (Laravel)                      │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌────────────┐  │
│  │ Auth     │  │ Catalog  │  │ Cart/    │  │ Payments   │  │
│  │ Sanctum  │  │ Products │  │ Checkout │  │ PayPal     │  │
│  └──────────┘  └──────────┘  └──────────┘  └────────────┘  │
└────────────────────┬────────────────────────────────────────┘
                     │
          ┌──────────┼──────────┐
          ▼          ▼          ▼
   ┌──────────┐ ┌──────────┐ ┌──────────┐
   │  MySQL   │ │  Queue   │ │  Cache   │
   │ Database │ │ (Jobs)   │ │ (DB)     │
   └──────────┘ └──────────┘ └──────────┘
```

### Flujo de Compra (Checkout + PayPal)

```mermaid
sequenceDiagram
    participant C as Cliente
    participant API as API (Laravel)
    participant DB as Base de Datos
    participant PP as PayPal Sandbox

    Note over C,PP: 1. Navegación y carrito
    C->>API: GET /api/v1/products
    API-->>C: Lista de productos
    C->>API: POST /api/v1/cart (product_id, quantity)
    API->>DB: Insert/Update cart
    API-->>C: Item agregado

    Note over C,PP: 2. Checkout
    C->>API: GET /api/v1/cart
    API-->>C: Items + resumen
    C->>API: POST /api/v1/checkout/place-order
    API->>DB: Crear Order (pending)
    API->>DB: Crear OrderItems
    API->>DB: Crear Payment (pending)
    API-->>C: Orden creada + next_step

    Note over C,PP: 3. Pago PayPal
    C->>API: POST /api/v1/payments/paypal/create/{order_id}
    API->>PP: createOrder()
    PP-->>API: approval_url
    API-->>C: URL de aprobación
    C->>PP: Redirige y aprueba pago
    PP-->>C: Redirige a /success?token=ORDER_ID

    Note over C,PP: 4. Captura
    C->>API: GET /api/v1/payments/paypal/success?token=...
    API->>PP: captureOrder()
    PP-->>API: Status COMPLETED
    API->>DB: Mark Payment as completed
    API->>DB: Mark Order as paid
    API->>DB: Decrement stock
    API->>DB: Delete purchased items from cart
    API-->>C: Pago exitoso
```

### Diagrama de Estados de Orden

```mermaid
stateDiagram-v2
    [*] --> pending: Crear orden (checkout)
    pending --> paid: PayPal success (captura)
    pending --> cancelled: Cliente cancela
    paid --> shipped: Admin envía
    paid --> cancelled: Admin/soporte
    shipped --> [*]
    cancelled --> [*]
```

---

## Modelo de Datos (ERD)

```mermaid
erDiagram
    users ||--o{ cart : "hasMany"
    users ||--o{ wishlists : "hasMany"
    users ||--o{ shipping_addresses : "hasMany"
    users ||--o{ orders : "hasMany"
    users ||--o{ reviews : "hasMany"

    categories ||--o{ products : "hasMany"
    brands ||--o{ products : "hasMany"

    products ||--o{ cart : "hasMany"
    products ||--o{ wishlists : "hasMany"
    products ||--o{ order_items : "hasMany"
    products ||--o{ reviews : "hasMany"

    shipping_addresses ||--o{ orders : "hasMany"

    orders ||--o{ order_items : "hasMany"
    orders ||--o{ payments : "hasMany"

    users {
        int id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string phone
        enum role "admin | customer"
        text address
    }

    categories {
        int id PK
        string name
        string slug UK
        text description
    }

    brands {
        int id PK
        string name
        string slug UK
        text description
    }

    products {
        int id PK
        int category_id FK
        int brand_id FK
        string name
        string slug UK
        text description
        decimal price
        decimal price2
        int stock
        string image
        enum status "active | inactive"
    }

    cart {
        int id PK
        int user_id FK
        int product_id FK
        int quantity
        decimal price
        decimal sub_total
    }

    wishlists {
        int id PK
        int user_id FK
        int product_id FK
    }

    shipping_addresses {
        int id PK
        int user_id FK
        string address
        string city
        string state
        string zip_code
        string country
    }

    orders {
        int id PK
        int user_id FK
        int user_address_id FK
        decimal total_price
        enum status "pending | paid | shipped | cancelled"
    }

    order_items {
        int id PK
        int order_id FK
        int product_id FK
        int quantity
        decimal price
        decimal subtotal
    }

    payments {
        int id PK
        int order_id FK
        enum payment_method "paypal | stripe | bank_transfer"
        decimal amount
        string transaction_id
        json transaction_json
        enum status "pending | completed | failed"
    }

    reviews {
        int id PK
        int user_id FK
        int product_id FK
        int rating
        text comment
    }
```

---

## Casos de Uso

### Actor: Cliente (customer)

| ID | Caso de Uso | Descripción | Endpoint |
|----|-------------|-------------|----------|
| UC-01 | Registrarse | Crear cuenta como cliente | `POST /api/v1/auth/register` |
| UC-02 | Iniciar sesión | Autenticarse y obtener token | `POST /api/v1/auth/login` |
| UC-03 | Ver perfil | Consultar datos propios | `GET /api/v1/profile` |
| UC-04 | Actualizar perfil | Modificar nombre, email, etc. | `PUT /api/v1/profile` |
| UC-05 | Cambiar contraseña | Actualizar contraseña | `PUT /api/v1/profile/password` |
| UC-06 | Explorar catálogo | Listar productos con filtros | `GET /api/v1/products` |
| UC-07 | Buscar productos | Búsqueda rápida por nombre | `GET /api/v1/products/search` |
| UC-08 | Ver producto | Detalle completo de producto | `GET /api/v1/products/{slug}` |
| UC-09 | Filtrar por categoría | Productos de una categoría | `GET /api/v1/categories/{slug}/products` |
| UC-10 | Filtrar por marca | Productos de una marca | `GET /api/v1/brands/{slug}/products` |
| UC-11 | Agregar al carrito | Agregar producto con cantidad | `POST /api/v1/cart` |
| UC-12 | Ver carrito | Listar items del carrito | `GET /api/v1/cart` |
| UC-13 | Actualizar cantidad | Cambiar cantidad en carrito | `PUT /api/v1/cart/{id}` |
| UC-14 | Eliminar del carrito | Quitar item del carrito | `DELETE /api/v1/cart/{id}` |
| UC-15 | Vaciar carrito | Eliminar todos los items | `DELETE /api/v1/cart/clear` |
| UC-16 | Agregar a wishlist | Guardar producto como favorito | `POST /api/v1/wishlist` |
| UC-17 | Ver wishlist | Listar favoritos | `GET /api/v1/wishlist` |
| UC-18 | Alternar favorito | Agregar/quitar con un solo endpoint | `POST /api/v1/wishlist/toggle` |
| UC-19 | Gestionar direcciones | CRUD de direcciones de envío | `GET/POST/PUT/DELETE /api/v1/shipping-addresses` |
| UC-20 | Ver resumen checkout | Previsualizar compra | `GET /api/v1/checkout` |
| UC-21 | Crear orden | Confirmar compra (genera orden pendiente) | `POST /api/v1/checkout/place-order` |
| UC-22 | Pagar con PayPal | Iniciar pago PayPal | `POST /api/v1/payments/paypal/create/{order_id}` |
| UC-23 | Ver historial | Listar órdenes realizadas | `GET /api/v1/orders` |
| UC-24 | Ver detalle de orden | Datos completos de una orden | `GET /api/v1/orders/{id}` |
| UC-25 | Cancelar orden | Cancelar orden pendiente | `POST /api/v1/orders/{id}/cancel` |
| UC-26 | Ver reseñas | Reseñas de un producto | `GET /api/v1/products/{id}/reviews` |

### Actor: Administrador (admin)

| ID | Caso de Uso | Descripción | Estado |
|----|-------------|-------------|--------|
| UC-27 | Gestionar productos | CRUD de productos | Pendiente |
| UC-28 | Gestionar categorías | CRUD de categorías | Pendiente |
| UC-29 | Gestionar marcas | CRUD de marcas | Pendiente |
| UC-30 | Gestionar órdenes | Ver, actualizar estado, cancelar | Pendiente |
| UC-31 | Gestionar usuarios | Listar, bloquear clientes | Pendiente |
| UC-32 | Dashboard | Reportes y estadísticas | Pendiente |

---

## Endpoints de la API

### Públicos (no requieren autenticación)

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| GET | `/api/test` | Health check |
| POST | `/api/v1/auth/register` | Registrar cliente |
| POST | `/api/v1/auth/login` | Iniciar sesión |
| GET | `/api/v1/categories` | Listar categorías |
| GET | `/api/v1/categories/{slug}` | Detalle de categoría |
| GET | `/api/v1/categories/{slug}/products` | Productos por categoría |
| GET | `/api/v1/brands` | Listar marcas |
| GET | `/api/v1/brands/{slug}` | Detalle de marca |
| GET | `/api/v1/brands/{slug}/products` | Productos por marca |
| GET | `/api/v1/products` | Listar productos (paginados) |
| GET | `/api/v1/products/featured` | Productos destacados |
| GET | `/api/v1/products/search` | Búsqueda rápida |
| GET | `/api/v1/products/{slug}` | Detalle de producto |
| GET | `/api/v1/products/{product_id}/reviews` | Reseñas de producto |
| GET | `/api/v1/payments/paypal/success` | Retorno PayPal exitoso |
| GET | `/api/v1/payments/paypal/cancel` | Retorno PayPal cancelado |

### Privados (requieren `Authorization: Bearer {token}`)

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| GET | `/api/v1/auth/me` | Usuario autenticado |
| POST | `/api/v1/auth/logout` | Cerrar sesión |
| GET | `/api/v1/profile` | Ver perfil |
| PUT | `/api/v1/profile` | Actualizar perfil |
| PUT | `/api/v1/profile/password` | Cambiar contraseña |
| GET | `/api/v1/cart` | Ver carrito |
| POST | `/api/v1/cart` | Agregar al carrito |
| GET | `/api/v1/cart/summary` | Resumen del carrito |
| PUT | `/api/v1/cart/{id}` | Actualizar cantidad |
| DELETE | `/api/v1/cart/{id}` | Eliminar item |
| DELETE | `/api/v1/cart/clear` | Vaciar carrito |
| GET | `/api/v1/wishlist` | Ver wishlist |
| POST | `/api/v1/wishlist` | Agregar a wishlist |
| POST | `/api/v1/wishlist/toggle` | Alternar favorito |
| DELETE | `/api/v1/wishlist/{product_id}` | Quitar de wishlist |
| GET | `/api/v1/shipping-addresses` | Listar direcciones |
| POST | `/api/v1/shipping-addresses` | Crear dirección |
| GET | `/api/v1/shipping-addresses/{id}` | Ver dirección |
| PUT | `/api/v1/shipping-addresses/{id}` | Actualizar dirección |
| DELETE | `/api/v1/shipping-addresses/{id}` | Eliminar dirección |
| GET | `/api/v1/checkout` | Resumen de checkout |
| POST | `/api/v1/checkout/place-order` | Crear orden |
| GET | `/api/v1/orders` | Historial de órdenes |
| GET | `/api/v1/orders/{id}` | Detalle de orden |
| POST | `/api/v1/orders/{id}/cancel` | Cancelar orden |
| POST | `/api/v1/payments/paypal/create/{order_id}` | Crear orden PayPal |

---

## Tech Stack

| Componente | Tecnología |
|---|---|
| **Backend** | Laravel 13, PHP ^8.3 |
| **Autenticación API** | Laravel Sanctum (tokens Bearer) |
| **Base de datos** | MySQL (producción), SQLite (testing) |
| **Pagos** | PayPal Sandbox |
| **Documentación API** | OpenAPI/Swagger (l5-swagger) |
| **Frontend (dev)** | Vite, Tailwind CSS 4, Axios |
| **Testing** | PHPUnit 12, Mockery |
| **Colas** | Database driver |
| **Caché** | Database driver |

---

## Instalación y Configuración

### Requisitos

- PHP ^8.3
- Composer
- MySQL
- Node.js + NPM

### Pasos

```bash
# 1. Clonar e instalar dependencias
composer install
npm install

# 2. Configurar entorno
cp .env.example .env
# Editar .env con credenciales de base de datos MySQL y PayPal

# 3. Generar key y migrar
php artisan key:generate
php artisan migrate

# 4. Poblar datos de prueba (cuando existan seeders)
# php artisan db:seed

# 5. Iniciar servidor de desarrollo
composer run dev
```

### Variables de Entorno Clave

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database
CACHE_STORE=database

SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1
SESSION_DRIVER=database
```

---

## Estructura del Proyecto

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Controller.php
│   │   └── Api/
│   │       ├── TestController.php
│   │       └── V1/
│   │           ├── AuthController.php
│   │           ├── BrandController.php
│   │           ├── CartController.php
│   │           ├── CategoryController.php
│   │           ├── CheckoutController.php
│   │           ├── OrderController.php
│   │           ├── PayPalController.php
│   │           ├── ProductController.php
│   │           ├── ProfileController.php
│   │           ├── ShippingAddressController.php
│   │           └── WishlistController.php
│   └── Requests/
│       └── Api/Auth/
│           ├── LoginRequest.php
│           └── RegisterRequest.php
├── Models/
│   ├── Brand.php
│   ├── Cart.php
│   ├── Category.php
│   ├── Order.php
│   ├── OrderItem.php
│   ├── Payment.php
│   ├── Product.php
│   ├── Review.php
│   ├── ShippingAddress.php
│   ├── User.php
│   └── Wishlist.php
└── Services/
    └── PayPalService.php        # Pendiente de implementar
routes/
├── api.php                      # Todas las rutas de la API
└── web.php                      # Ruta de bienvenida
database/
├── migrations/
│   ├── 0001_01_01_000000_create_users_table.php
│   ├── 0001_01_01_000001_create_cache_table.php
│   ├── 0001_01_01_000002_create_jobs_table.php
│   └── 2026_06_03_014315_create_personal_access_tokens_table.php
└── seeders/
    └── DatabaseSeeder.php
```

---

## Formato de Respuesta

Todas las respuestas siguen una estructura uniforme:

```json
{
  "success": true,
  "message": "Mensaje descriptivo.",
  "data": { ... }
}
```

En caso de error:

```json
{
  "success": false,
  "message": "Descripción del error.",
  "data": { ... }
}
```

---

## Pendientes / Próximos Pasos

| Área | Tarea |
|------|-------|
| **Migraciones** | Crear migraciones para categorías, marcas, productos, carrito, wishlist, direcciones, órdenes, items, pagos, reseñas |
| **PayPalService** | Implementar `app/Services/PayPalService.php` con `createOrder()` y `captureOrder()` |
| **FormRequests** | Crear `AddCartRequest`, `UpdateCartRequest`, `WishlistRequest`, `ShippingAddressRequest`, `PlaceOrderRequest`, `UpdateProfileRequest`, `UpdatePasswordRequest` |
| **Seeders** | Crear seeders para categorías, marcas, productos, direcciones de prueba |
| **Factories** | Crear factories para todas las entidades |
| **Panel Admin** | Implementar CRUD de productos, categorías, marcas, gestión de órdenes |
| **Tests** | Agregar tests para autenticación, carrito, checkout, órdenes, reseñas |
| **SoftDeletes** | Evaluar agregar borrado lógico en productos y direcciones |
| **Campo featured** | Agregar campo `featured` a productos en lugar de usar los más recientes |

---

## Licencia

MIT
