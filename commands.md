**crear el proyecto**
composer create-proyect laravel/laravel ecommerce-api "^13.0"

php artisan migrate:status

php artisan install:api

composer require darkaonline/15-swagger

php artisan vendor:publish --provider "L5Swagger\L5SwaggerServiceProvider"

composer require "darkaonline/l5-swagger"

php artisan make:controller Api/TestController

php artisan l5-swagger:generate

http://127.0.0.1:8000/api/documentation



php artisan make:model Payment

php artisan make:model Review  
php artisan make:model OrderItem

php artisan make:model Order  
php artisan make:model Wishlist
php artisan make:model Card  
php artisan make:model Product  
php artisan make:model Brand  
php artisan make:model Category

**testear conexion**
php artisan tinker

App\Models\Category::count();
App\Models\Brand::count();
App\Models\Product::with(['category', 'brand'])->first();
App\Models\User::with(['cartItems.product'])->first();
App\Models\User::with(['wishlists.products'])->first();
App\Models\User::with(['shippingAddresses'])->first();


php artisan make:controller Api/AuthController.php
php artisan make:controller Api/BrandController.php
php artisan make:controller Api/CartController.php
php artisan make:controller Api/CheckoutController.php
php artisan make:controller Api/OrderController.php
php artisan make:controller Api/ProductController.php
php artisan make:controller Api/ProfileController.php
php artisan make:controller Api/WishlistController.php
php artisan make:controller Api/ShippingAddressController.php
php artisan make:controller Api/PayPalController.php