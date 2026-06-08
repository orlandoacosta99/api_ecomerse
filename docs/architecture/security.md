# Arquitectura de Seguridad

## Modelo de Autenticación

```mermaid
flowchart TD
    subgraph Registro
        A1[POST /auth/register] --> A2[Validar datos]
        A2 --> A3[Hash::make password]
        A3 --> A4[INSERT users role='customer']
        A4 --> A5[createToken]
        A5 --> A6[Devolver token Bearer]
    end

    subgraph Login
        B1[POST /auth/login] --> B2[Buscar por email]
        B2 --> B3{Hash::check}
        B3 -->|OK| B4[createToken]
        B3 -->|Fail| B5[401 Credenciales incorrectas]
        B4 --> B6[Devolver token Bearer]
    end

    subgraph Requests_Privados
        C1[Request con token] --> C2{Middleware auth:sanctum}
        C2 -->|Válido| C3[Ejecutar controlador]
        C2 -->|Inválido| C4[401 No autenticado]
    end

    subgraph Logout
        D1[POST /auth/logout] --> D2[currentAccessToken()->delete]
        D2 --> D3[Token revocado]
    end

    subgraph Cambio_Password
        E1[PUT /profile/password] --> E2[Validar password actual]
        E2 -->|OK| E3[Actualizar password]
        E3 --> E4[Eliminar otros tokens excepto actual]
        E4 --> E5[Devolver nuevo token]
    end
```

## Esquema de Autorización

| Recurso | Regla | Validación |
|---------|-------|------------|
| Carrito (cart) | Solo propietario | `cart.user_id == auth()->id()` |
| Wishlist | Solo propietario | `wishlist.user_id == auth()->id()` |
| Direcciones | Solo propietario | `shipping_address.user_id == auth()->id()` |
| Órdenes | Solo propietario | `order.user_id == auth()->id()` |
| Reseñas | Solo propietario (editar/eliminar) | `review.user_id == auth()->id()` |
| Perfil | Solo propietario | `profile.id == auth()->id()` |
| Checkout/PlaceOrder | Solo items propietarios | Validar que `cart_item_ids` pertenecen al usuario |

## Protección de Contraseñas

```mermaid
flowchart LR
    A[Password plano] --> B[Hash::make]
    B --> C[bcrypt - 12 rounds]
    C --> D[(Almacenado en DB)]
    D --> E[Cast 'hashed' en Model]
    E --> F[Nunca se expone en JSON]

    G[Login intent] --> H[Hash::check]
    H --> I[Compara con hash almacenado]
```

## Validación de Datos

```mermaid
flowchart TD
    subgraph FormRequest_Validation
        A[Request] --> B[FormRequest]
        B --> C{Reglas de validación}
        C -->|Falla| D[422 con errores]
        C -->|Pasa| E[$request->validated()]
    end

    subgraph Negocio_Validation
        F[Datos validados] --> G{Stock suficiente}
        G -->|No| H[400 Stock insuficiente]
        G -->|Sí| I{Producto activo}
        I -->|No| J[400 Producto inactivo]
        I -->|Sí| K{Propietario}
        K -->|No| L[403/404 Forbidden]
        K -->|Sí| M{Estado permitido}
        M -->|No| N[400 Operación no permitida]
        M -->|Sí| O[Ejecutar acción]
    end
```

## Auditoría y Logging

Cada error importante registra:

```json
{
  "user_id": 1,
  "payload": { ... datos del request ... },
  "error_message": "Mensaje de error",
  "error_file": "Controller.php",
  "error_line": 123,
  "trace": "...stack trace..."
}
```

## Transacciones y Consistencia

```mermaid
flowchart TD
    subgraph placeOrder
        A1[Inicio transacción] --> A2[Crear Order]
        A2 --> A3[Crear OrderItems]
        A3 --> A4[Crear Payment pending]
        A4 --> A5[Commit / Rollback]
    end

    subgraph capturePayment
        B1[Inicio transacción] --> B2[lockForUpdate productos]
        B2 --> B3[Decrementar stock]
        B3 --> B4[Mark payment completed]
        B4 --> B5[Mark order paid]
        B5 --> B6[Delete purchased cart items]
        B6 --> B7[Commit / Rollback]
    end

    subgraph cancelOrder
        C1[Inicio transacción] --> C2[Mark order cancelled]
        C2 --> C3[Mark payment failed]
        C3 --> C4[Commit / Rollback]
    end
```

## Seguridad por Capas

| Capa | Mecanismo |
|------|-----------|
| **Transporte** | HTTPS (en producción) |
| **Autenticación** | Sanctum Bearer tokens |
| **Autorización** | Validación de propietario en cada controlador |
| **Validación** | FormRequest + reglas de negocio |
| **Input** | Sanitización vía Eloquent ORM |
| **Output** | Hidden fields (password, remember_token) |
| **CSRF** | No aplica (API stateless) |
| **Rate Limiting** | Pendiente de implementar |
| **CORS** | Configurable vía config/cors.php |
