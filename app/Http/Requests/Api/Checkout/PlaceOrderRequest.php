<?php

namespace App\Http\Requests\Api\Checkout;

use Illuminate\Foundation\Http\FormRequest;

class PlaceOrderRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | Autorización
    |--------------------------------------------------------------------------
    |
    | Este request se usará en una ruta protegida con auth:sanctum.
    | El usuario autenticado podrá confirmar una compra usando únicamente
    | los productos seleccionados desde su carrito.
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
    | shipping_address_id:
    | Dirección de envío seleccionada por el cliente.
    |
    | payment_method:
    | Para este MVP solo aceptaremos PayPal.
    |
    | cart_item_ids:
    | Array con los IDs de los items seleccionados del carrito.
    |
    | cart_item_ids.*:
    | Cada item debe existir en la tabla cart.
    |
    | Importante:
    | Aquí solo validamos que existan en la tabla.
    | En el controller validaremos que esos items pertenezcan
    | realmente al usuario autenticado.
    |
    */

    public function rules(): array
    {
        return [
            'shipping_address_id' => ['required', 'integer', 'exists:shipping_addresses,id'],
            'payment_method' => ['required', 'string', 'in:paypal'],
            'cart_item_ids' => ['required', 'array', 'min:1'],
            'cart_item_ids.*' => ['required', 'integer', 'distinct', 'exists:cart,id'],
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
            'shipping_address_id.required' => 'La dirección de envío es obligatoria.',
            'shipping_address_id.exists' => 'La dirección de envío seleccionada no existe.',

            'payment_method.required' => 'El método de pago es obligatorio.',
            'payment_method.in' => 'Por ahora solo está disponible el método de pago PayPal.',

            'cart_item_ids.required' => 'Debes seleccionar al menos un producto del carrito.',
            'cart_item_ids.array' => 'Los productos seleccionados deben enviarse como una lista.',
            'cart_item_ids.min' => 'Debes seleccionar al menos un producto del carrito.',

            'cart_item_ids.*.required' => 'Cada item seleccionado es obligatorio.',
            'cart_item_ids.*.integer' => 'Cada item seleccionado debe ser un ID válido.',
            'cart_item_ids.*.distinct' => 'No debes enviar productos duplicados en la selección.',
            'cart_item_ids.*.exists' => 'Uno de los items seleccionados no existe en el carrito.',
        ];
    }
}
