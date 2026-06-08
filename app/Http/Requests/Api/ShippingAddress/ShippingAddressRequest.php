<?php

namespace App\Http\Requests\Api\ShippingAddress;

use Illuminate\Foundation\Http\FormRequest;

class ShippingAddressRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | Autorización
    |--------------------------------------------------------------------------
    |
    | Este request será usado en rutas protegidas con auth:sanctum.
    | El usuario autenticado podrá crear o actualizar sus propias direcciones.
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
    | address:
    | Dirección principal o referencia exacta.
    |
    | city:
    | Ciudad.
    |
    | state:
    | Departamento, provincia, región o estado.
    |
    | zip_code:
    | Código postal.
    |
    | country:
    | País.
    |
    */

    public function rules(): array
    {
        return [
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'zip_code' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:100'],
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
            'address.required' => 'La dirección es obligatoria.',
            'city.required' => 'La ciudad es obligatoria.',
            'city.max' => 'La ciudad no debe superar los 100 caracteres.',
            'state.required' => 'El estado, región o departamento es obligatorio.',
            'state.max' => 'El estado, región o departamento no debe superar los 100 caracteres.',
            'zip_code.required' => 'El código postal es obligatorio.',
            'zip_code.max' => 'El código postal no debe superar los 20 caracteres.',
            'country.required' => 'El país es obligatorio.',
            'country.max' => 'El país no debe superar los 100 caracteres.',
        ];
    }
}
