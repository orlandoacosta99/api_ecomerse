# Modelo de Datos

## Diagrama Entidad-Relación

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name UK
        varchar email
        timestamp email_verified_at
        varchar password
        varchar phone
        enum role "admin | customer"
        text address
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    personal_access_tokens {
        bigint id PK
        varchar tokenable_type
        bigint tokenable_id
        varchar name
        varchar token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }

    categories {
        bigint id PK
        varchar name
        varchar slug UK
        text description
        timestamp created_at
        timestamp updated_at
    }

    brands {
        bigint id PK
        varchar name
        varchar slug UK
        text description
        timestamp created_at
        timestamp updated_at
    }

    products {
        bigint id PK
        bigint category_id FK
        bigint brand_id FK
        varchar name
        varchar slug UK
        text description
        decimal price
        decimal price2
        int stock
        varchar image
        enum status "active | inactive"
        timestamp created_at
        timestamp updated_at
    }

    cart {
        bigint id PK
        bigint user_id FK
        bigint product_id FK
        int quantity
        decimal price
        decimal sub_total
        timestamp created_at
        timestamp updated_at
    }

    wishlists {
        bigint id PK
        bigint user_id FK
        bigint product_id FK
        timestamp created_at
        timestamp updated_at
    }

    shipping_addresses {
        bigint id PK
        bigint user_id FK
        text address
        varchar city
        varchar state
        varchar zip_code
        varchar country
        timestamp created_at
        timestamp updated_at
    }

    orders {
        bigint id PK
        bigint user_id FK
        bigint user_address_id FK
        decimal total_price
        enum status "pending | paid | shipped | cancelled"
        timestamp created_at
        timestamp updated_at
    }

    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        int quantity
        decimal price
        decimal subtotal
        timestamp created_at
        timestamp updated_at
    }

    payments {
        bigint id PK
        bigint order_id FK
        enum payment_method "paypal | stripe | bank_transfer"
        decimal amount
        varchar transaction_id
        json transaction_json
        enum status "pending | completed | failed"
        timestamp created_at
        timestamp updated_at
    }

    reviews {
        bigint id PK
        bigint user_id FK
        bigint product_id FK
        int rating
        text comment
        timestamp created_at
        timestamp updated_at
    }

    %% RELACIONES
    users ||--o{ personal_access_tokens : "tiene"
    users ||--o{ cart : "tiene"
    users ||--o{ wishlists : "tiene"
    users ||--o{ shipping_addresses : "tiene"
    users ||--o{ orders : "realiza"
    users ||--o{ reviews : "escribe"

    categories ||--o{ products : "agrupa"
    brands ||--o{ products : "fabricante de"

    products ||--o{ cart : "agregado a"
    products ||--o{ wishlists : "deseado en"
    products ||--o{ order_items : "comprado en"
    products ||--o{ reviews : "recibe"

    shipping_addresses ||--o{ orders : "usada en"

    orders ||--o{ order_items : "compone"
    orders ||--o{ payments : "tiene"
```

## Especificación de Tablas

### Tablas del Sistema (Laravel Core)

| Tabla | Propósito | Motor | Charset |
|-------|-----------|-------|---------|
| `users` | Usuarios (admin/customer) | InnoDB | utf8mb4 |
| `personal_access_tokens` | Tokens Sanctum | InnoDB | utf8mb4 |
| `cache` | Caché DB | InnoDB | utf8mb4 |
| `cache_locks` | Lock de caché | InnoDB | utf8mb4 |
| `jobs` | Cola de trabajos | InnoDB | utf8mb4 |
| `job_batches` | Lotes de jobs | InnoDB | utf8mb4 |
| `failed_jobs` | Jobs fallidos | InnoDB | utf8mb4 |
| `sessions` | Sesiones web | InnoDB | utf8mb4 |
| `password_reset_tokens` | Reset de password | InnoDB | utf8mb4 |
| `migrations` | Control de migraciones | InnoDB | utf8mb4 |

### Tablas de Negocio

#### users

| Columna | Tipo | Restricciones | Descripción |
|---------|------|---------------|-------------|
| id | bigint unsigned | PK, AUTO_INCREMENT | Identificador único |
| name | varchar(255) | NOT NULL | Nombre completo |
| email | varchar(255) | NOT NULL, UNIQUE | Correo electrónico |
| email_verified_at | timestamp | NULL | Fecha de verificación |
| password | varchar(255) | NOT NULL | Hash bcrypt |
| phone | varchar(20) | NULL | Teléfono |
| role | enum('admin','customer') | NOT NULL, DEFAULT 'customer' | Rol del usuario |
| address | text | NULL | Dirección principal |
| remember_token | varchar(100) | NULL | Token de sesión (Laravel) |
| created_at | timestamp | NULL | Fecha creación |
| updated_at | timestamp | NULL | Fecha actualización |

#### categories

| Columna | Tipo | Restricciones | Descripción |
|---------|------|---------------|-------------|
| id | bigint unsigned | PK, AUTO_INCREMENT | Identificador único |
| name | varchar(255) | NOT NULL | Nombre de categoría |
| slug | varchar(255) | NOT NULL, UNIQUE | Slug URL |
| description | text | NULL | Descripción |
| created_at | timestamp | NULL | Fecha creación |
| updated_at | timestamp | NULL | Fecha actualización |

#### brands

| Columna | Tipo | Restricciones | Descripción |
|---------|------|---------------|-------------|
| id | bigint unsigned | PK, AUTO_INCREMENT | Identificador único |
| name | varchar(255) | NOT NULL | Nombre de marca |
| slug | varchar(255) | NOT NULL, UNIQUE | Slug URL |
| description | text | NULL | Descripción |
| created_at | timestamp | NULL | Fecha creación |
| updated_at | timestamp | NULL | Fecha actualización |

#### products

| Columna | Tipo | Restricciones | Descripción |
|---------|------|---------------|-------------|
| id | bigint unsigned | PK, AUTO_INCREMENT | Identificador único |
| category_id | bigint unsigned | NOT NULL, FK -> categories.id | Categoría |
| brand_id | bigint unsigned | NOT NULL, FK -> brands.id | Marca |
| name | varchar(255) | NOT NULL | Nombre del producto |
| slug | varchar(255) | NOT NULL, UNIQUE | Slug URL |
| description | text | NULL | Descripción detallada |
| price | decimal(10,2) | NOT NULL | Precio principal |
| price2 | decimal(10,2) | NULL | Precio promocional |
| stock | int | NOT NULL, DEFAULT 0 | Stock disponible |
| image | varchar(255) | NULL | Ruta de imagen |
| status | enum('active','inactive') | NOT NULL, DEFAULT 'active' | Estado del producto |
| created_at | timestamp | NULL | Fecha creación |
| updated_at | timestamp | NULL | Fecha actualización |

#### cart

| Columna | Tipo | Restricciones | Descripción |
|---------|------|---------------|-------------|
| id | bigint unsigned | PK, AUTO_INCREMENT | Identificador único |
| user_id | bigint unsigned | NOT NULL, FK -> users.id (CASCADE) | Usuario propietario |
| product_id | bigint unsigned | NOT NULL, FK -> products.id (CASCADE) | Producto agregado |
| quantity | int | NOT NULL, DEFAULT 1 | Cantidad |
| price | decimal(10,2) | NOT NULL | Precio unitario al agregar |
| sub_total | decimal(10,2) | NOT NULL | price * quantity |
| created_at | timestamp | NULL | Fecha creación |
| updated_at | timestamp | NULL | Fecha actualización |

#### wishlists

| Columna | Tipo | Restricciones | Descripción |
|---------|------|---------------|-------------|
| id | bigint unsigned | PK, AUTO_INCREMENT | Identificador único |
| user_id | bigint unsigned | NOT NULL, FK -> users.id (CASCADE) | Usuario propietario |
| product_id | bigint unsigned | NOT NULL, FK -> products.id (CASCADE) | Producto favorito |
| created_at | timestamp | NULL | Fecha creación |
| updated_at | timestamp | NULL | Fecha actualización |

#### shipping_addresses

| Columna | Tipo | Restricciones | Descripción |
|---------|------|---------------|-------------|
| id | bigint unsigned | PK, AUTO_INCREMENT | Identificador único |
| user_id | bigint unsigned | NOT NULL, FK -> users.id (CASCADE) | Usuario propietario |
| address | text | NOT NULL | Dirección |
| city | varchar(100) | NOT NULL | Ciudad |
| state | varchar(100) | NOT NULL | Estado/Región |
| zip_code | varchar(20) | NOT NULL | Código postal |
| country | varchar(100) | NOT NULL | País |
| created_at | timestamp | NULL | Fecha creación |
| updated_at | timestamp | NULL | Fecha actualización |

#### orders

| Columna | Tipo | Restricciones | Descripción |
|---------|------|---------------|-------------|
| id | bigint unsigned | PK, AUTO_INCREMENT | Identificador único |
| user_id | bigint unsigned | NOT NULL, FK -> users.id (CASCADE) | Usuario que compra |
| user_address_id | bigint unsigned | NULL, FK -> shipping_addresses.id (SET NULL) | Dirección de envío |
| total_price | decimal(10,2) | NOT NULL | Total de la orden |
| status | enum('pending','paid','shipped','cancelled') | NOT NULL, DEFAULT 'pending' | Estado |
| created_at | timestamp | NULL | Fecha creación |
| updated_at | timestamp | NULL | Fecha actualización |

#### order_items

| Columna | Tipo | Restricciones | Descripción |
|---------|------|---------------|-------------|
| id | bigint unsigned | PK, AUTO_INCREMENT | Identificador único |
| order_id | bigint unsigned | NOT NULL, FK -> orders.id (CASCADE) | Orden |
| product_id | bigint unsigned | NOT NULL, FK -> products.id (CASCADE) | Producto comprado |
| quantity | int | NOT NULL | Cantidad comprada |
| price | decimal(10,2) | NOT NULL | Precio unitario histórico |
| subtotal | decimal(10,2) | NOT NULL | price * quantity |
| created_at | timestamp | NULL | Fecha creación |
| updated_at | timestamp | NULL | Fecha actualización |

#### payments

| Columna | Tipo | Restricciones | Descripción |
|---------|------|---------------|-------------|
| id | bigint unsigned | PK, AUTO_INCREMENT | Identificador único |
| order_id | bigint unsigned | NOT NULL, FK -> orders.id (CASCADE) | Orden asociada |
| payment_method | enum('paypal','stripe','bank_transfer') | NOT NULL | Método de pago |
| amount | decimal(10,2) | NOT NULL | Monto |
| transaction_id | varchar(255) | NULL | ID transacción externa |
| transaction_json | json | NULL | Respuesta completa del gateway |
| status | enum('pending','completed','failed') | NOT NULL, DEFAULT 'pending' | Estado del pago |
| created_at | timestamp | NULL | Fecha creación |
| updated_at | timestamp | NULL | Fecha actualización |

#### reviews

| Columna | Tipo | Restricciones | Descripción |
|---------|------|---------------|-------------|
| id | bigint unsigned | PK, AUTO_INCREMENT | Identificador único |
| user_id | bigint unsigned | NOT NULL, FK -> users.id (CASCADE) | Usuario que reseña |
| product_id | bigint unsigned | NOT NULL, FK -> products.id (CASCADE) | Producto reseñado |
| rating | int unsigned | NOT NULL | Calificación (1-5) |
| comment | text | NULL | Comentario |
| created_at | timestamp | NULL | Fecha creación |
| updated_at | timestamp | NULL | Fecha actualización |

## Reglas de Negocio en Base de Datos

```mermaid
graph TD
    subgraph Restricciones_Integridad
        A[ON DELETE CASCADE] --> B[cart.user_id -> users.id]
        A --> C[wishlists.user_id -> users.id]
        A --> D[shipping_addresses.user_id -> users.id]
        A --> E[orders.user_id -> users.id]
        A --> F[order_items.order_id -> orders.id]
        A --> G[payments.order_id -> orders.id]
        A --> H[reviews.user_id -> users.id]
        A --> I[products.category_id -> categories.id]
        A --> J[products.brand_id -> brands.id]

        K[ON DELETE SET NULL] --> L[orders.user_address_id -> shipping_addresses.id]
    end

    subgraph Restricciones_UNIQUE
        M[slug único] --> categories
        M --> brands
        M --> products
        N[email único] --> users
    end

    subgraph Valores_por_Defecto
        O[DEFAULT 'customer'] --> users.role
        P[DEFAULT 'active'] --> products.status
        Q[DEFAULT 'pending'] --> orders.status
        R[DEFAULT 'pending'] --> payments.status
        S[DEFAULT 0] --> products.stock
        T[DEFAULT 1] --> cart.quantity
    end
```

## Índices Actuales

| Tabla | Índice | Tipo | Columnas |
|-------|--------|------|----------|
| users | PRIMARY | PK | id |
| users | users_email_unique | UNIQUE | email |
| categories | PRIMARY | PK | id |
| categories | categories_slug_unique | UNIQUE | slug |
| brands | PRIMARY | PK | id |
| brands | brands_slug_unique | UNIQUE | slug |
| products | PRIMARY | PK | id |
| products | products_slug_unique | UNIQUE | slug |
| products | products_category_id_foreign | INDEX | category_id |
| products | products_brand_id_foreign | INDEX | brand_id |
| cart | PRIMARY | PK | id |
| cart | cart_user_id_foreign | INDEX | user_id |
| cart | cart_product_id_foreign | INDEX | product_id |
| orders | PRIMARY | PK | id |
| orders | orders_user_id_foreign | INDEX | user_id |
| orders | orders_user_address_id_foreign | INDEX | user_address_id |
| order_items | PRIMARY | PK | id |
| order_items | order_items_order_id_foreign | INDEX | order_id |
| order_items | order_items_product_id_foreign | INDEX | product_id |
| payments | PRIMARY | PK | id |
| payments | payments_order_id_foreign | INDEX | order_id |
| reviews | PRIMARY | PK | id |
| reviews | reviews_user_id_foreign | INDEX | user_id |
| reviews | reviews_product_id_foreign | INDEX | product_id |
| shipping_addresses | PRIMARY | PK | id |
| shipping_addresses | shipping_addresses_user_id_foreign | INDEX | user_id |
| wishlists | PRIMARY | PK | id |
| wishlists | wishlists_user_id_foreign | INDEX | user_id |
| wishlists | wishlists_product_id_foreign | INDEX | product_id |
| personal_access_tokens | PRIMARY | PK | id |
| personal_access_tokens | personal_access_tokens_token_unique | UNIQUE | token |
| personal_access_tokens | tokenable_index | INDEX | tokenable_type, tokenable_id |

## Volúmenes de Datos (Producción)

| Tabla | Registros | Crecimiento Estimado |
|-------|-----------|---------------------|
| users | ~41 | +100/mes |
| products | ~1000 | +50/mes |
| categories | ~5 | +2/mes |
| brands | ~10 | +3/mes |
| cart | ~40 | +200/mes |
| orders | ~118 | +150/mes |
| order_items | ~812 | +600/mes |
| payments | ~51 | +150/mes |
| shipping_addresses | ~82 | +80/mes |
| reviews | ~3 | +30/mes |
| wishlists | ~13 | +50/mes |
