# Flujos de API

## Flujo de Autenticación (Registro y Login)

```mermaid
sequenceDiagram
    participant C as Cliente
    participant API as API
    participant DB as DB
    participant S as Sanctum

    Note over C,S: Registro
    C->>API: POST /api/v1/auth/register
    Note right of C: { name, email, password, password_confirmation }
    API->>DB: INSERT users (role='customer')
    API->>S: createToken('ecommerce-api-token')
    S-->>API: plainTextToken
    API-->>C: 201 { user, token, token_type: Bearer }

    Note over C,S: Login
    C->>API: POST /api/v1/auth/login
    Note right of C: { email, password }
    API->>DB: SELECT user WHERE email
    API->>API: Hash::check(password)
    API->>S: createToken('ecommerce-api-token')
    S-->>API: plainTextToken
    API-->>C: 200 { user, token, token_type: Bearer }

    Note over C,S: Requests autenticados
    C->>API: GET /api/v1/auth/me
    Note right of C: Authorization: Bearer {token}
    API->>S: Validate token
    S-->>API: User
    API-->>C: 200 { user }

    Note over C,S: Logout
    C->>API: POST /api/v1/auth/logout
    Note right of C: Authorization: Bearer {token}
    API->>S: currentAccessToken()->delete()
    API-->>C: 200 { message: "Sesión cerrada" }
```

## Flujo de Catálogo (Navegación y Búsqueda)

```mermaid
sequenceDiagram
    participant C as Cliente
    participant API as API
    participant DB as DB

    Note over C,DB: Listado general con filtros
    C->>API: GET /api/v1/products?search=laptop&category_id=1&sort=price_asc&per_page=12
    API->>DB: SELECT products WHERE status='active' AND name LIKE '%laptop%' AND category_id=1 ORDER BY price ASC LIMIT 12
    DB-->>API: Productos + category + brand + reviews_count + reviews_avg_rating
    API-->>C: 200 { data: { products: [...], pagination } }

    Note over C,DB: Detalle de producto
    C->>API: GET /api/v1/products/iphone-15-pro
    API->>DB: SELECT product WHERE slug='iphone-15-pro' AND status='active'
    API->>DB: SELECT related WHERE category_id=X AND id!=Y LIMIT 4
    DB-->>API: Producto + relacionados
    API-->>C: 200 { data: { product, related_products, reviews_summary } }

    Note over C,DB: Búsqueda rápida
    C->>API: GET /api/v1/products/search?q=iphone&limit=5
    API->>DB: SELECT WHERE name LIKE '%iphone%' OR description LIKE '%iphone%' OR category.name LIKE '%iphone%' OR brand.name LIKE '%iphone%'
    DB-->>API: Resultados
    API-->>C: 200 { data: { query, products } }

    Note over C,DB: Productos por categoría
    C->>API: GET /api/v1/categories/laptops/products
    API->>DB: SELECT category WHERE slug='laptops'
    API->>DB: SELECT products FROM category WHERE status='active'
    DB-->>API: Categoría + productos
    API-->>C: 200 { data: { category, products } }
```

## Flujo de Carrito de Compras

```mermaid
sequenceDiagram
    participant C as Cliente
    participant API as API
    participant DB as DB

    Note over C,DB: Agregar producto al carrito
    C->>API: POST /api/v1/cart
    Note right of C: Authorization: Bearer {token}
    Note right of C: { product_id: 1, quantity: 2 }
    API->>DB: SELECT product WHERE id=1 AND status='active'
    DB-->>API: Producto
    API->>DB: SELECT cart WHERE user_id=X AND product_id=1
    DB-->>API: Item existente (o null)

    alt Producto ya existe en carrito
        API->>API: newQuantity = existing.quantity + 2
    else Nuevo item
        API->>API: newQuantity = 2
    end

    API->>API: Validar newQuantity <= product.stock
    API->>DB: INSERT or UPDATE cart (user_id, product_id, quantity, price, sub_total)
    DB-->>API: Item actualizado
    API-->>C: 201 { data: { item } }

    Note over C,DB: Ver carrito
    C->>API: GET /api/v1/cart
    API->>DB: SELECT cart WHERE user_id=X WITH product.category, product.brand
    DB-->>API: Items del carrito
    API->>API: Calcular summary (items_count, products_count, subtotal, total)
    API-->>C: 200 { data: { items, summary } }

    Note over C,DB: Actualizar cantidad
    C->>API: PUT /api/v1/cart/{id}
    Note right of C: { quantity: 3 }
    API->>DB: SELECT cart WHERE id=X AND user_id=Y
    API->>API: Validar nueva cantidad <= product.stock
    API->>DB: UPDATE cart SET quantity=3, sub_total=price*3
    DB-->>API: Item actualizado
    API-->>C: 200 { data: { item } }

    Note over C,DB: Eliminar item
    C->>API: DELETE /api/v1/cart/{id}
    API->>DB: DELETE cart WHERE id=X AND user_id=Y
    API-->>C: 200 { message: "Item eliminado" }

    Note over C,DB: Vaciar carrito
    C->>API: DELETE /api/v1/cart/clear
    API->>DB: DELETE cart WHERE user_id=X
    API-->>C: 200 { message: "Carrito vaciado" }
```

## Flujo de Checkout y Pago (Completo)

```mermaid
sequenceDiagram
    participant C as Cliente
    participant API as API
    participant DB as DB
    participant PP as PayPal

    Note over C,PP: 1. Resumen de checkout
    C->>API: GET /api/v1/checkout?shipping_address_id=1
    API->>DB: SELECT cart WHERE user_id=X WITH product
    API->>DB: SELECT shipping_address WHERE id=1 AND user_id=X
    DB-->>API: Items + dirección
    API->>API: buildCheckoutSummary()
    API-->>C: 200 { data: { cart_items, shipping_address, summary } }

    Note over C,PP: 2. Crear orden (place order)
    C->>API: POST /api/v1/checkout/place-order
    Note right of C: { shipping_address_id: 1, payment_method: "paypal", cart_item_ids: [3,5] }
    API->>DB: Validar dirección pertenece al usuario
    API->>DB: SELECT cart WHERE id IN [3,5] AND user_id=X WITH product
    DB-->>API: Items seleccionados

    loop Validar cada item
        API->>API: product.exists && product.status == 'active' && quantity <= stock
    end

    API->>DB: BEGIN TRANSACTION
    API->>DB: INSERT orders (user_id, user_address_id, total_price, status='pending')
    API->>DB: INSERT order_items (order_id, product_id, quantity, price, subtotal)
    API->>DB: INSERT payments (order_id, method='paypal', amount, status='pending')
    API->>DB: COMMIT

    DB-->>API: Orden creada + payment
    API-->>C: 201 { data: { order, payment, next_step: "POST /payments/paypal/create/{id}" } }

    Note over C,PP: 3. Crear orden PayPal
    C->>API: POST /api/v1/payments/paypal/create/{order_id}
    API->>DB: SELECT order WHERE id=X AND user_id=Y
    API->>API: Validar order.isPending()
    API->>DB: SELECT latestPayment WHERE status='pending'
    API->>PP: PayPalService::createOrder($order)
    Note right of API: POST /v2/checkout/orders
    PP-->>API: { id: "PAYPAL_ORDER_ID", status: "CREATED", links: [approval_url] }
    API->>DB: UPDATE payments (transaction_id, transaction_json)
    API-->>C: 200 { data: { paypal_order_id, approval_url } }

    Note over C,PP: 4. Redirección a PayPal
    C->>PP: Redirige a approval_url
    PP->>PP: Usuario autentica y aprueba
    PP-->>C: Redirige a /api/v1/payments/paypal/success?token=PAYPAL_ORDER_ID&PayerID=XXX

    Note over C,PP: 5. Capturar pago
    C->>API: GET /api/v1/payments/paypal/success?token=PAYPAL_ORDER_ID
    API->>DB: SELECT payments WHERE transaction_id='PAYPAL_ORDER_ID' WITH order.items.product
    DB-->>API: Payment + Order

    alt Ya está pagado (idempotencia)
        API-->>C: 200 { message: "Pago ya procesado" }
    else Primer pago
        API->>PP: PayPalService::captureOrder('PAYPAL_ORDER_ID')
        Note right of API: POST /v2/checkout/orders/{id}/capture
        PP-->>API: { status: "COMPLETED", purchase_units: [{ payments: { captures: [{ id: "CAPTURE_ID" }] } }] }
        API->>API: Validar status == 'COMPLETED'

        API->>DB: BEGIN TRANSACTION
        loop Descontar stock con lock pesimista
            API->>DB: SELECT product WHERE id=X FOR UPDATE
            API->>DB: UPDATE products SET stock = stock - quantity
        end
        API->>DB: UPDATE payments SET status='completed', transaction_id, transaction_json
        API->>DB: UPDATE orders SET status='paid'
        API->>DB: DELETE cart WHERE user_id=X AND product_id IN (productos pagados)
        API->>DB: COMMIT

        API-->>C: 200 { data: { order, payment, paypal_order_id, capture_id } }
    end

    Note over C,PP: 6. Cancelación
    C->>PP: Usuario cancela en PayPal
    PP-->>C: Redirige a /api/v1/payments/paypal/cancel?token=PAYPAL_ORDER_ID
    C->>API: GET /api/v1/payments/paypal/cancel?token=...
    API->>DB: UPDATE payments.transaction_json (guardar cancel)
    API-->>C: 200 { message: "Pago cancelado. Orden continúa pendiente." }
```

## Flujo de Gestión de Órdenes

```mermaid
sequenceDiagram
    participant C as Cliente
    participant API as API
    participant DB as DB

    Note over C,DB: Historial de órdenes
    C->>API: GET /api/v1/orders?status=pending&per_page=10
    Note right of C: Authorization: Bearer {token}
    API->>DB: SELECT orders WHERE user_id=X AND status='pending' WITH shippingAddress, latestPayment WITH_COUNT items
    DB-->>API: Órdenes paginadas
    API-->>C: 200 { data: { orders } }

    Note over C,DB: Detalle de orden
    C->>API: GET /api/v1/orders/{id}
    API->>DB: SELECT order WHERE id=X AND user_id=Y WITH shippingAddress, items.product.category, items.product.brand, payments, latestPayment
    DB-->>API: Orden completa
    API-->>C: 200 { data: { order } }

    Note over C,DB: Cancelar orden
    C->>API: POST /api/v1/orders/{id}/cancel
    API->>DB: SELECT order WHERE id=X AND user_id=Y WITH latestPayment
    API->>API: Validar order.isPending()

    API->>DB: BEGIN TRANSACTION
    API->>DB: UPDATE orders SET status='cancelled'

    alt Tiene pago pendiente
        API->>DB: UPDATE payments SET status='failed', transaction_json
    end

    API->>DB: COMMIT
    DB-->>API: Orden cancelada
    API-->>C: 200 { data: { order } }
```

## Flujo de Wishlist (Lista de Deseos)

```mermaid
sequenceDiagram
    participant C as Cliente
    participant API as API
    participant DB as DB

    Note over C,DB: Agregar a wishlist
    C->>API: POST /api/v1/wishlist
    Note right of C: { product_id: 1 }
    API->>DB: SELECT wishlist WHERE user_id=X AND product_id=1
    alt Ya existe
        API-->>C: 409 { message: "Producto ya está en wishlist" }
    else Nueva
        API->>DB: INSERT wishlists (user_id, product_id)
        DB-->>API: Item creado
        API-->>C: 201 { data: { item } }
    end

    Note over C,DB: Alternar (toggle)
    C->>API: POST /api/v1/wishlist/toggle
    Note right of C: { product_id: 1 }
    API->>DB: SELECT wishlist WHERE user_id=X AND product_id=1
    alt Existe
        API->>DB: DELETE wishlist
        API-->>C: 200 { message: "Eliminado de wishlist", data: { added: false } }
    else No existe
        API->>DB: INSERT wishlists
        API-->>C: 200 { message: "Agregado a wishlist", data: { added: true } }
    end

    Note over C,DB: Ver wishlist
    C->>API: GET /api/v1/wishlist
    API->>DB: SELECT wishlists WHERE user_id=X WITH product
    DB-->>API: Items
    API-->>C: 200 { data: { items } }
```

## Mapa de Estado de Respuestas HTTP

```mermaid
graph LR
    A[Request] --> B{Validación}
    B -->|Falla| C[422 Unprocessable]
    B -->|Pasa| D{Autenticación}

    D -->|No requiere| E{Existencia}
    D -->|Requiere y falla| F[401 Unauthorized]
    D -->|Requiere y pasa| E

    E -->|No existe| G[404 Not Found]
    E -->|Existe| H{Reglas de Negocio}

    H -->|Stock insuficiente| I[400 Bad Request]
    H -->|No propietario| J[403 Forbidden]
    H -->|Cumple| K[200 OK / 201 Created]

    style C fill:#f9d,stroke:#333
    style F fill:#f9d,stroke:#333
    style G fill:#f9d,stroke:#333
    style I fill:#f9d,stroke:#333
    style J fill:#f9d,stroke:#333
    style K fill:#9f9,stroke:#333
```
