# Casos de Uso Detallados

## Actor: Cliente (customer)

### UC-01: Registrarse

| Atributo | Valor |
|----------|-------|
| **ID** | UC-01 |
| **Nombre** | Registrar nuevo cliente |
| **Actor** | Cliente (no autenticado) |
| **Precondición** | No existir una cuenta con el mismo email |
| **Endpoint** | `POST /api/v1/auth/register` |
| **Request** | `{ name, email, password, password_confirmation, phone?, address? }` |
| **Response** | `201 { user, token, token_type: Bearer }` |
| **Postcondición** | Usuario creado con role `customer`, token Sanctum generado |
| **Error** | `422` si validación falla (email duplicado, password no coincide, etc.) |

**Flujo:**
1. Cliente envía datos del formulario de registro
2. API valida con `RegisterRequest` (name required, email required|unique, password required|confirmed|min:8)
3. Se crea `User` con role `customer`, password hasheado
4. Se genera token Sanctum
5. Se devuelve usuario + token

---

### UC-02: Iniciar sesión

| Atributo | Valor |
|----------|-------|
| **ID** | UC-02 |
| **Nombre** | Iniciar sesión |
| **Actor** | Cliente (no autenticado) |
| **Precondición** | Cuenta existente |
| **Endpoint** | `POST /api/v1/auth/login` |
| **Request** | `{ email, password }` |
| **Response** | `200 { user, token, token_type: Bearer }` |
| **Postcondición** | Token Sanctum generado para el usuario |
| **Error** | `401` si credenciales incorrectas, `422` si validación falla |

---

### UC-03: Ver carrito

| Atributo | Valor |
|----------|-------|
| **ID** | UC-11 |
| **Nombre** | Ver contenido del carrito |
| **Actor** | Cliente autenticado |
| **Precondición** | Usuario autenticado con token válido |
| **Endpoint** | `GET /api/v1/cart` |
| **Response** | `200 { items: [...], summary: { items_count, products_count, subtotal, shipping, discount, total } }` |
| **Postcondición** | Se devuelven items del carrito con datos de producto, categoría y marca |

---

### UC-04: Agregar al carrito

| Atributo | Valor |
|----------|-------|
| **ID** | UC-12 |
| **Nombre** | Agregar producto al carrito |
| **Actor** | Cliente autenticado |
| **Precondición** | Producto existe y está activo, stock suficiente |
| **Endpoint** | `POST /api/v1/cart` |
| **Request** | `{ product_id, quantity }` |
| **Response** | `201 { item }` |
| **Postcondición** | Producto agregado al carrito (o cantidad incrementada si ya existe) |
| **Errores** | `404` producto no encontrado/inactivo, `400` stock insuficiente |

**Reglas de negocio:**
- Si el producto ya está en el carrito, se suma la cantidad
- Se valida `nueva cantidad <= stock disponible`
- Se usa `price2` como precio promocional si existe, si no `price`

---

### UC-05: Crear orden (Checkout)

| Atributo | Valor |
|----------|-------|
| **ID** | UC-21 |
| **Nombre** | Confirmar compra y crear orden |
| **Actor** | Cliente autenticado |
| **Precondición** | Carrito no vacío, productos activos, stock suficiente, dirección de envío propia |
| **Endpoint** | `POST /api/v1/checkout/place-order` |
| **Request** | `{ shipping_address_id, payment_method, cart_item_ids: [3,5,8] }` |
| **Response** | `201 { order, payment, selected_cart_item_ids, next_step }` |
| **Postcondición** | Order creada con status `pending`, Payment creado con status `pending` |

**Validaciones:**
1. Dirección de envío pertenece al usuario (`404` si no)
2. Items seleccionados existen y pertenecen al usuario (`403` si no)
3. Carrito no vacío (`400` si vacío)
4. Productos existen y están activos (`400` si no)
5. Stock suficiente para todos (`400` si no)

**Reglas de negocio:**
- Se usa `price2` como precio promocional si existe
- El total se calcula solo sobre los items seleccionados
- La orden inicia como `pending`, el pago como `pending` con método `paypal`

---

### UC-06: Pagar con PayPal

| Atributo | Valor |
|----------|-------|
| **ID** | UC-22 |
| **Nombre** | Pagar orden con PayPal |
| **Actor** | Cliente autenticado |
| **Precondición** | Orden propia en estado `pending`, pago `pending` |
| **Endpoints** | `POST /api/v1/payments/paypal/create/{order_id}` → `GET /api/v1/payments/paypal/success` |
| **Response Create** | `200 { paypal_order_id, approval_url }` |
| **Response Success** | `200 { order, payment, paypal_order_id, capture_id }` |
| **Postcondición** | Pago `completed`, orden `paid`, stock descontado, items pagados eliminados del carrito |

**Flujo de pago:**
1. Cliente solicita crear orden PayPal
2. API crea orden en PayPal vía API, devuelve `approval_url`
3. Cliente redirige a PayPal, autentica y aprueba
4. PayPal redirige a `/success?token=ORDER_ID`
5. API captura el pago en PayPal
6. Si `status === 'COMPLETED'`:
   - Descuenta stock con `lockForUpdate()`
   - Marca payment como `completed`
   - Marca orden como `paid`
   - Elimina items pagados del carrito

**Idempotencia:** Si el pago ya fue procesado, devuelve los datos sin volver a descontar stock.

---

### UC-07: Cancelar orden

| Atributo | Valor |
|----------|-------|
| **ID** | UC-25 |
| **Nombre** | Cancelar orden pendiente |
| **Actor** | Cliente autenticado |
| **Precondición** | Orden propia en estado `pending` |
| **Endpoint** | `POST /api/v1/orders/{id}/cancel` |
| **Response** | `200 { order }` |
| **Postcondición** | Orden `cancelled`, pago pendiente marcado como `failed` |
| **Errores** | `404` orden no encontrada, `400` orden no está `pending` |

---

### UC-08: Buscar productos

| Atributo | Valor |
|----------|-------|
| **ID** | UC-07 |
| **Nombre** | Buscar productos en el catálogo |
| **Actor** | Cliente (no autenticado o autenticado) |
| **Endpoint** | `GET /api/v1/products/search?q=...&limit=...` |
| **Response** | `200 { query, products }` |
| **Descripción** | Búsqueda por nombre, descripción, categoría o marca. Retorna resultados limitados (default 10, max 50). |

---

### UC-09: Alternar favorito (Toggle)

| Atributo | Valor |
|----------|-------|
| **ID** | UC-18 |
| **Nombre** | Alternar producto en wishlist |
| **Actor** | Cliente autenticado |
| **Endpoint** | `POST /api/v1/wishlist/toggle` |
| **Request** | `{ product_id }` |
| **Response** | `200 { added: true/false, message, item? }` |
| **Descripción** | Si el producto ya está en wishlist, lo elimina. Si no, lo agrega. Devuelve `added: true` si se agregó, `false` si se eliminó. |

---

### UC-10: Cambiar contraseña

| Atributo | Valor |
|----------|-------|
| **ID** | UC-05 |
| **Nombre** | Cambiar contraseña del perfil |
| **Actor** | Cliente autenticado |
| **Endpoint** | `PUT /api/v1/profile/password` |
| **Request** | `{ current_password, password, password_confirmation }` |
| **Response** | `200 { user, token }` |
| **Postcondición** | Contraseña actualizada, tokens existentes (excepto el actual) eliminados, nuevo token generado |
| **Error** | `400` si `current_password` no coincide |

---

## Actor: Administrador (admin)

### UC-27 a UC-32: Panel Administrativo

| ID | Caso de Uso | Endpoints | Estado |
|----|-------------|-----------|--------|
| UC-27 | Gestionar productos | CRUD `/api/admin/products` | Pendiente |
| UC-28 | Gestionar categorías | CRUD `/api/admin/categories` | Pendiente |
| UC-29 | Gestionar marcas | CRUD `/api/admin/brands` | Pendiente |
| UC-30 | Gestionar órdenes | Listar, actualizar estado | Pendiente |
| UC-31 | Gestionar usuarios | Listar, bloquear | Pendiente |
| UC-32 | Dashboard | Reportes y estadísticas | Pendiente |

> **Nota:** El panel administrativo no está implementado aún. La API actual solo expone funcionalidad para clientes.

## Matriz de Permisos

| Endpoint | Rol | Owner Check |
|----------|-----|-------------|
| Todos los endpoints privados | customer | Sí (userId == recurso.user_id) |
| Panel admin (pendiente) | admin | N/A |
| Catálogo público | todos | No requiere |
| Auth (register, login) | todos | No requiere |

## Diagrama de Casos de Uso

```mermaid
flowchart TD
    subgraph Cliente
        C((Cliente))
    end

    subgraph Sistema
        Auth[Autenticación]
        Catalog[Catálogo]
        Cart[Carrito]
        Wish[Wishlist]
        Checkout[Checkout]
        Orders[Órdenes]
        Profile[Perfil]
    end

    subgraph PayPal
        PP[PayPal Sandbox]
    end

    C -->|UC-01| Auth
    C -->|UC-02| Auth
    C -->|UC-03| Profile
    C -->|UC-04| Profile
    C -->|UC-05| Profile
    C -->|UC-06| Catalog
    C -->|UC-07| Catalog
    C -->|UC-08| Catalog
    C -->|UC-09| Catalog
    C -->|UC-10| Catalog
    C -->|UC-11| Cart
    C -->|UC-12| Cart
    C -->|UC-13| Cart
    C -->|UC-14| Cart
    C -->|UC-15| Cart
    C -->|UC-16| Wish
    C -->|UC-17| Wish
    C -->|UC-18| Wish
    C -->|UC-19| Checkout
    C -->|UC-20| Checkout
    C -->|UC-21| Checkout
    C -->|UC-22| Orders
    C -->|UC-23| Orders
    C -->|UC-24| Orders
    C -->|UC-25| Orders
    C -->|UC-26| Catalog

    Checkout -->|UC-22| PP
```

## Matriz de Cobertura de Funcionalidades por Módulo

| Módulo | Funcionalidad | Endpoints | Estado |
|--------|---------------|-----------|--------|
| **Auth** | Register, Login, Logout, Me | 4 | Completo |
| **Profile** | Show, Update, ChangePassword | 3 | Completo |
| **Catalog** | Products CRUD, Categories CRUD, Brands CRUD, Search, Featured, Reviews | 14 | Lectura completo / Escritura pendiente (admin) |
| **Cart** | Index, Store, Update, Destroy, Clear, Summary | 6 | Completo |
| **Wishlist** | Index, Store, Toggle, Destroy | 4 | Completo |
| **Shipping** | CRUD direcciones | 5 | Completo |
| **Checkout** | Show, PlaceOrder | 2 | Completo |
| **Orders** | Index, Show, Cancel | 3 | Completo |
| **Payments** | PayPal Create, Success, Cancel | 3 | Completo |
| **Admin** | CRUD productos, categorías, marcas, órdenes, usuarios | ~20 | Pendiente |
