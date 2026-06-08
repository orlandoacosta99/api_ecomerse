<?php

namespace App\Http\Requests\Api\Wishlist;

use Illuminate\Foundation\Http\FormRequest;

class WishlistRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | Autorización
    |--------------------------------------------------------------------------
    |
    | Este request se usará en rutas protegidas con auth:sanctum.
    | El usuario autenticado podrá agregar o alternar productos
    | dentro de su propia lista de deseos.
    |
    */

    public function authorize(): bool
    {
        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Reglas de validación
    |--------------------------------------------------------------------------
    |
    | product_id:
    | Debe existir en la tabla products.
    |
    | La validación de producto activo se hará en el controller,
    | porque forma parte de la regla de negocio del catálogo.
    |
    */

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Mensajes personalizados
    |--------------------------------------------------------------------------
    */

    public function messages(): array
    {
        return [
            'product_id.required' => 'El producto es obligatorio.',
            'product_id.integer' => 'El producto debe ser un ID válido.',
            'product_id.exists' => 'El producto seleccionado no existe.',
        ];
    }
}
