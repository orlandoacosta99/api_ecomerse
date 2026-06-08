# Comandos de Implementación - Ecommerce API

> Basado en la arquitectura del README.md y el esquema SQL en docs/.
> ✅ = implementado | 🔴 = pendiente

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

### ✅ Existentes (Laravel + personalizadas):
| Migración | Estado |
|-----------|--------|
| `create_users_table` (+ phone, role, address) | ✅ |
| `create_cache_table` | ✅ |
| `create_jobs_table` | ✅ |
| `create_personal_access_tokens_table` | ✅ |
| `create_categories_table` | ✅ |
| `create_brands_table` | ✅ |
| `create_products_table` | ✅ |
| `create_cart_table` | ✅ |
| `create_wishlists_table` | ✅ |
| `create_shipping_addresses_table` | ✅ |
| `create_orders_table` | ✅ |
| `create_order_items_table` | ✅ |
| `create_payments_table` | ✅ |
| `create_reviews_table` | ✅ |

### 🔴 Pendientes:
```bash
php artisan make:migration add_featured_to_products_table --table=products
php artisan make:migration add_soft_deletes_to_products_table --table=products
php artisan make:migration add_soft_deletes_to_shipping_addresses_table --table=shipping_addresses
```

---

## 4. Modelos ✅

Todos en `app/Models/`: `Brand`, `Cart`, `Category`, `Order`, `OrderItem`, `Payment`, `Product`, `Review`, `ShippingAddress`, `User`, `Wishlist`.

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

Todos en `app/Http/Controllers/Api/V1/`:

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

## 6. FormRequests ✅

### Existentes en `app/Http/Requests/Api/`:
| Request | Ruta | Estado |
|---------|------|--------|
| `Auth\LoginRequest` | `Api/Auth/LoginRequest.php` | ✅ |
| `Auth\RegisterRequest` | `Api/Auth/RegisterRequest.php` | ✅ |
| `Cart\AddCartRequest` | `Api/Cart/AddCartRequest.php` | ✅ |
| `Cart\UpdateCartRequest` | `Api/Cart/UpdateCartRequest.php` | ✅ |
| `Wishlist\WishlistRequest` | `Api/Wishlist/WishlistRequest.php` | ✅ |
| `ShippingAddress\ShippingAddressRequest` | `Api/ShippingAddress/ShippingAddressRequest.php` | ✅ |
| `Checkout\PlaceOrderRequest` | `Api/Checkout/PlaceOrderRequest.php` | ✅ |
| `Profile\UpdateProfileRequest` | `Api/Profile/UpdateProfileRequest.php` | ✅ |
| `Profile\UpdatePasswordRequest` | `Api/Profile/UpdatePasswordRequest.php` | ✅ |

---

## 7. PayPalService ✅

`app/Services/PayPalService.php` con métodos:
- `getAccessToken()` — OAuth2 token
- `createOrder(Order $order)` — crea orden PayPal y devuelve approval_url
- `captureOrder(string $paypalOrderId)` — captura pago aprobado
- `verifyWebhook(...)` — verifica webhook

Requiere en `.env`:
```
PAYPAL_CLIENT_ID=tu_client_id
PAYPAL_CLIENT_SECRET=tu_secret
PAYPAL_MODE=sandbox
PAYPAL_WEBHOOK_ID=tu_webhook_id
```

---

## 8. Seeders

### ✅ Existe: `DatabaseSeeder.php`

### 🔴 Crear:
```bash
php artisan make:seeder CategorySeeder
php artisan make:seeder BrandSeeder
php artisan make:seeder ProductSeeder
php artisan make:seeder ShippingAddressSeeder
```

Registrar en `DatabaseSeeder.php`:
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

## 9. Factories ✅

Todas en `database/factories/`:

| Factory | Modelo |
|---------|--------|
| `UserFactory` | User |
| `CategoryFactory` | Category |
| `BrandFactory` | Brand |
| `ProductFactory` | Product |
| `CartFactory` | Cart |
| `OrderFactory` | Order |
| `OrderItemFactory` | OrderItem |
| `PaymentFactory` | Payment |
| `ReviewFactory` | Review |
| `ShippingAddressFactory` | ShippingAddress |
| `WishlistFactory` | Wishlist |

---

## 10. Tests ✅ — 64 tests, 171 assertions, todos pasando

```
php vendor/bin/phpunit --testdox
```

| Suite | Tests |
|-------|-------|
| `Api\Auth\AuthTest` | register, login, me, logout, validaciones |
| `Api\Profile\ProfileTest` | show, update, password |
| `Api\Category\CategoryTest` | list, show, products |
| `Api\Brand\BrandTest` | list, show, products |
| `Api\Product\ProductTest` | list, featured, search, show, reviews |
| `Api\Cart\CartTest` | add, view, update, remove, clear, summary |
| `Api\Wishlist\WishlistTest` | add, view, remove, toggle |
| `Api\ShippingAddress\ShippingAddressTest` | CRUD completo |
| `Api\Checkout\CheckoutTest` | summary, placeOrder, validaciones |
| `Api\Order\OrderTest` | list, filter, show, cancel |

---

## 11. Rutas ✅

`routes/api.php` con prefijo `v1`. Endpoints públicos y privados (auth:sanctum). PayPal con nombres `paypal.success` y `paypal.cancel`.

---

## 12. Comandos de verificación

```bash
php artisan migrate:status
php artisan tinker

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

## Resumen final

| Área | Archivos | Estado |
|------|----------|--------|
| Migraciones (14) | `database/migrations/` | ✅ |
| Modelos (11) | `app/Models/` | ✅ |
| Controladores (11) | `app/Http/Controllers/Api/V1/` | ✅ |
| FormRequests (9) | `app/Http/Requests/Api/` | ✅ |
| PayPalService | `app/Services/PayPalService.php` | ✅ |
| Factories (11) | `database/factories/` | ✅ |
| Tests (64) | `tests/Feature/Api/` | ✅ |
| Seeders (4) | `database/seeders/` | 🔴 |
| Campo `featured` + SoftDeletes | migraciones | 🔴 |
| Rutas API | `routes/api.php` | ✅ |
| Documentación Swagger | OA Attributes | ✅ |

### Token de prueba
```
3|n6kO4RNkSSm7qpd1s3ezexKPQXnom01vbStmHro3d423473a
```

```bash
php artisan optimize:clear
```

---

## 14. Despliegue local con Ngrok

> Ngrok permite exponer tu servidor local (`localhost:8000`) a internet mediante un túnel HTTPS.
> Es **obligatorio** para probar pagos con PayPal Sandbox (PayPal necesita una URL pública para los webhooks y retornos).

### 14.1 Instalación

```bash
# Descargar desde https://ngrok.com/download
# O instalar vía npm (alternativa ligera)
npm install -g ngrok

# Verificar instalación
ngrok version
```

### 14.2 Autenticación (gratuita)

```bash
# Crear cuenta gratis en https://dashboard.ngrok.com/signup
# Copiar el token desde https://dashboard.ngrok.com/get-started/your-authtoken
ngrok config add-authtoken TU_AUTH_TOKEN
```

### 14.3 Iniciar el túnel

**Terminal 1 — Servidor Laravel:**
```bash
php artisan serve
# Servidor corriendo en http://127.0.0.1:8000
```

**Terminal 2 — Túnel Ngrok:**
```bash
ngrok http 8000
```

Salida esperada:
```
Forwarding  https://abc123.ngrok-free.app -> http://localhost:8000
```

> La URL pública (`https://abc123.ngrok-free.app`) es tu nueva base de la API.
> Ejemplo: `https://abc123.ngrok-free.app/api/v1/products`

### 14.4 Configurar PayPal Sandbox

En el archivo `.env`:
```dotenv
APP_URL=https://abc123.ngrok-free.app

# Las rutas de retorno PayPal se generan automáticamente con APP_URL
# Ejemplo: https://abc123.ngrok-free.app/api/v1/payments/paypal/success
```

Los endpoints de retorno (`success`, `cancel`) ya tienen nombres de ruta en `routes/api.php`:
```php
Route::get('/payments/paypal/success', ...)->name('paypal.success');
Route::get('/payments/paypal/cancel', ...)->name('paypal.cancel');
```

### 14.5 Configurar Webhooks en PayPal Developer

1. Ir a [https://developer.paypal.com/dashboard/applications](https://developer.paypal.com/dashboard/applications)
2. Seleccionar tu app Sandbox
3. Ir a **Webhooks** → **Add Webhook**
4. URL del webhook:
   ```
   https://abc123.ngrok-free.app/api/v1/payments/paypal/webhook
   ```
5. Eventos a suscribir:
   - `CHECKOUT.ORDER.APPROVED`
   - `PAYMENT.CAPTURE.COMPLETED`
   - `PAYMENT.CAPTURE.DENIED`
6. Copiar el **Webhook ID** generado y agregarlo al `.env`:
   ```dotenv
   PAYPAL_WEBHOOK_ID=TU_WEBHOOK_ID
   ```

### 14.6 Flujo completo de prueba con Ngrok

```bash
# 1. Iniciar servidor
php artisan serve

# 2. En otra terminal, iniciar ngrok
ngrok http 8000

# 3. Actualizar APP_URL en .env con la URL de ngrok
#    APP_URL=https://abc123.ngrok-free.app

# 4. Limpiar cache de config
php artisan config:clear

# 5. Probar desde cualquier cliente
curl https://abc123.ngrok-free.app/api/test
```

### 14.7 Alternativa gratuita: tunnelmole

```bash
# Opción más simple, sin registro
npx tunnelmole 8000
# Genera una URL como: https://xxxx.tunnelmole.com
```

### 14.8 Notas importantes

| Tema | Detalle |
|------|---------|
| **APP_URL** | Debe coincidir con la URL de ngrok para que las rutas `route('paypal.success')` generen URLs correctas |
| **URL dinámica** | Ngrok genera una nueva URL en cada reinicio (gratuito). Actualizar `APP_URL` cada vez |
| **Dominio fijo** | En plan pago de ngrok puedes reservar un subdominio fijo |
| **CORS** | Si el frontend consume la API, configurar `CORS_ALLOWED_ORIGINS` en `.env` |
| **Rate limiting** | Ngrok gratuito tiene límite de conexiones/minuto. Para pruebas es suficiente |
| **Seguridad** | Con ngrok expones tu servidor local a internet. No uses en producción real |

 
