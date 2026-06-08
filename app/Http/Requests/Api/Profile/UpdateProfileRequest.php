<?php

namespace App\Http\Requests\Api\Profile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | Autorización
    |--------------------------------------------------------------------------
    |
    | Este request se usará en un endpoint protegido con auth:sanctum.
    | Si el usuario tiene token válido, puede actualizar su perfil.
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
    | name:
    | Nombre del usuario.
    |
    | phone:
    | Teléfono opcional.
    |
    | address:
    | Dirección general opcional del usuario.
    |
    | Nota:
    | El email no se actualizará aquí para evitar conflictos de identidad.
    | Si luego deseas permitir cambio de email, lo hacemos en un endpoint separado.
    |
    */

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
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
            'name.required' => 'El nombre es obligatorio.',
            'name.string' => 'El nombre debe ser texto.',
            'name.max' => 'El nombre no debe superar los 255 caracteres.',
            'phone.max' => 'El teléfono no debe superar los 20 caracteres.',
        ];
    }
}
