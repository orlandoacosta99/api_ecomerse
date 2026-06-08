# Comandos de Implementación - Ecommerce API

> **Nota:** Basado en la arquitectura del README.md, el esquema SQL en docs/ y el estado real del proyecto.
> Los comandos marcados con ✅ ya existen en el proyecto.

---

## 1. Creación del proyecto

```bash
composer create-project laravel/laravel ecommerce-api "^13.0"
php artisan install:api
```

---

## 2. Dependencias

```bash
composer require darkaonline/l5-swagger
php artisan vendor:publish --provider "L5Swagger\L5SwaggerServiceProvider"
```

---

## 3. Migraciones

### ✅ Ya existen (Laravel + Sanctum):
- `create_users_table`
- `create_cache_table`
- `create_jobs_table`
- `create_personal_access_tokens_table`



```bash
php artisan make:migration create_categories_table
php artisan make:migration create_brands_table
php artisan make:migration create_products_table
php artisan make:migration create_cart_table
php artisan make:migration create_wishlists_table
php artisan make:migration create_shipping_addresses_table
php artisan make:migration create_orders_table
php artisan make:migration create_order_items_table
php artisan make:migration create_payments_table
php artisan make:migration create_reviews_table
```

### 🔴 Pendientes (del README):

```bash
php artisan make:migration add_featured_to_products_table --table=products
php artisan make:migration add_soft_deletes_to_products_table --table=products
php artisan make:migration add_soft_deletes_to_shipping_addresses_table --table=shipping_addresses
```

---

## 4. Modelos ✅

Ya existen todos: `Brand`, `Cart`, `Category`, `Order`, `OrderItem`, `Payment`, `Product`, `Review`, `ShippingAddress`, `User`, `Wishlist`.

```bash
php artisan make:model Category -m
php artisan make:model Brand -m
php artisan make:model Product -m
php artisan make:model Cart -m
php artisan make:model Wishlist -m
php artisan make:model ShippingAddress -m
php artisan make:model Order -m
php artisan make:model OrderItem -m
php artisan make:model Payment -m
php artisan make:model Review -m
```

---

## 5. Controladores ✅

Ya existen todos en `app/Http/Controllers/Api/V1/`:

```bash
php artisan make:controller Api/V1/AuthController
php artisan make:controller Api/V1/BrandController
php artisan make:controller Api/V1/CartController
php artisan make:controller Api/V1/CategoryController
php artisan make:controller Api/V1/CheckoutController
php artisan make:controller Api/V1/OrderController
php artisan make:controller Api/V1/PayPalController
php artisan make:controller Api/V1/ProductController
php artisan make:controller Api/V1/ProfileController
php artisan make:controller Api/V1/ShippingAddressController
php artisan make:controller Api/V1/WishlistController
```

---

## 6. FormRequests

### ✅ Ya existen:
- `Api/Auth/LoginRequest`
- `Api/Auth/RegisterRequest`

### 🔴 FALTAN:

```bash
php artisan make:request Api/Cart/AddCartRequest
php artisan make:request Api/Cart/UpdateCartRequest
php artisan make:request Api/Wishlist/WishlistRequest
php artisan make:request Api/ShippingAddress/ShippingAddressRequest
php artisan make:request Api/Checkout/PlaceOrderRequest
php artisan make:request Api/Profile/UpdateProfileRequest
php artisan make:request Api/Profile/UpdatePasswordRequest
```

---

## 7. Service - PayPal

### 🔴 FALTANTE - `app/Services/PayPalService.php`

No hay comando artisan nativo, crear el archivo manualmente:

```bash
# Crear directorio
mkdir app/Services

# Contenido base:
# app/Services/PayPalService.php
#   - createOrder(Order $order): string (approval_url)
#   - captureOrder(string $paypalOrderId): array
```

---

## 8. Seeders

### ✅ Ya existe: `DatabaseSeeder.php`


php artisan make:seeder CategorySeeder
php artisan make:seeder BrandSeeder
php artisan make:seeder ProductSeeder
php artisan make:seeder ShippingAddressSeeder
```

Luego registrar en `DatabaseSeeder.php`:

```php
$this->call([
    CategorySeeder::class,
    BrandSeeder::class,
    ProductSeeder::class,
    ShippingAddressSeeder::class,
]);
```

Ejecutar:

```bash
php artisan db:seed
```

---

## 9. Factories

### ✅ Ya existe: `UserFactory.php`



```bash
php artisan make:factory CategoryFactory --model=Category
php artisan make:factory BrandFactory --model=Brand
php artisan make:factory ProductFactory --model=Product
php artisan make:factory CartFactory --model=Cart
php artisan make:factory OrderFactory --model=Order
php artisan make:factory OrderItemFactory --model=OrderItem
php artisan make:factory PaymentFactory --model=Payment
php artisan make:factory ReviewFactory --model=Review
php artisan make:factory ShippingAddressFactory --model=ShippingAddress
php artisan make:factory WishlistFactory --model=Wishlist
```

---

## 10. Tests

### ✅ Ya existe: `ExampleTest.php`

### 🔴 FALTAN - Tests funcionales:

```bash
php artisan make:test Api/Auth/AuthTest
php artisan make:test Api/Cart/CartTest
php artisan make:test Api/Checkout/CheckoutTest
php artisan make:test Api/Order/OrderTest
php artisan make:test Api/Review/ReviewTest
php artisan make:test Api/Wishlist/WishlistTest
php artisan make:test Api/Product/ProductTest
php artisan make:test Api/ShippingAddress/ShippingAddressTest
```

---

## 11. Rutas ✅

Ya están completas en `routes/api.php` con prefijo `v1` y agrupadas por autenticación.

---

## 12. Comandos de verificación

```bash
php artisan migrate:status
php artisan tinker

# Probar conexión y datos
App\Models\Category::count();
App\Models\Brand::count();
App\Models\Product::with(['category', 'brand'])->first();
App\Models\User::with(['cartItems.product'])->first();
App\Models\User::with(['wishlists.products'])->first();
App\Models\User::with(['shippingAddresses'])->first();
```

---

## 13. Swagger

```bash
php artisan l5-swagger:generate
# http://127.0.0.1:8000/api/documentation
```

---

## Resumen: Lo que FALTA implementar

| Área | Estado |
|------|--------|
| Migraciones de negocio (10) | 🔴 FALTAN |
| FormRequests (7) | 🔴 FALTAN |
| PayPalService | 🔴 FALTANTE |
| Seeders (4) | 🔴 FALTAN |
| Factories (10) | 🔴 FALTAN |
| Tests (8) | 🔴 FALTAN |
| Campo `featured` + SoftDeletes | 🔴 PENDIENTE |
| Modelos (11) | ✅ LISTOS |
| Controladores (11) | ✅ LISTOS |
| Rutas API | ✅ LISTAS |
**Token prueba**
"token": "3|n6kO4RNkSSm7qpd1s3ezexKPQXnom01vbStmHro3d423473a"

php artisan optimize:clear