<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class PayPalService
{
    /*
    |--------------------------------------------------------------------------
    | Servicio PayPal
    |--------------------------------------------------------------------------
    |
    | Este servicio centraliza la comunicación con la API REST de PayPal.
    |
    | Usaremos:
    | - OAuth2 para obtener access_token.
    | - Orders API v2 para crear órdenes.
    | - Orders API v2 para capturar pagos.
    |
    */

    private string $mode;
    private string $baseUrl;
    private ?string $clientId;
    private ?string $clientSecret;
    private string $currency;
    private string $returnBaseUrl;

    public function __construct()
    {
        $this->mode = config('services.paypal.mode', 'sandbox');

        $config = config("services.paypal.{$this->mode}");

        $this->baseUrl = $config['base_url'];
        $this->clientId = $config['client_id'];
        $this->clientSecret = $config['client_secret'];

        $this->currency = config('services.paypal.currency', 'USD');
        $this->returnBaseUrl = rtrim(config('services.paypal.return_base_url'), '/');
    }

    /*
    |--------------------------------------------------------------------------
    | Obtener access token
    |--------------------------------------------------------------------------
    |
    | PayPal requiere un access_token OAuth2 para consumir sus APIs.
    |
    */

    public function getAccessToken(): string
    {
        try {
            if (! $this->clientId || ! $this->clientSecret) {
                throw new RuntimeException('Credenciales de PayPal no configuradas.');
            }

            $response = Http::withBasicAuth($this->clientId, $this->clientSecret)
                ->asForm()
                ->post($this->baseUrl . '/v1/oauth2/token', [
                    'grant_type' => 'client_credentials',
                ]);

            if ($response->failed()) {
                Log::error('PayPal OAuth error.', [
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);

                throw new RuntimeException('No se pudo obtener access token de PayPal.');
            }

            $accessToken = $response->json('access_token');

            if (! $accessToken) {
                throw new RuntimeException('PayPal no devolvió access_token.');
            }

            return $accessToken;
        } catch (Throwable $e) {
            Log::error('Error en PayPalService@getAccessToken.', [
                'mode' => $this->mode,
                'base_url' => $this->baseUrl,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Crear orden en PayPal
    |--------------------------------------------------------------------------
    |
    | Crea una orden PayPal usando el total de nuestra orden local.
    | PayPal devolverá links HATEOAS, de donde extraeremos approve.
    |
    */

    public function createOrder(Order $order): array
    {
        try {
            $accessToken = $this->getAccessToken();

            $amount = number_format((float) $order->total_price, 2, '.', '');

            $payload = [
                'intent' => 'CAPTURE',
                'purchase_units' => [
                    [
                        'reference_id' => 'ORDER-' . $order->id,
                        'description' => 'Orden ecommerce #' . $order->id,
                        'amount' => [
                            'currency_code' => $this->currency,
                            'value' => $amount,
                        ],
                    ],
                ],
                'application_context' => [
                    'brand_name' => config('app.name', 'Ecommerce'),
                    'landing_page' => 'LOGIN',
                    'user_action' => 'PAY_NOW',
                    'return_url' => $this->returnBaseUrl . '/api/v1/payments/paypal/success',
                    'cancel_url' => $this->returnBaseUrl . '/api/v1/payments/paypal/cancel',
                ],
            ];

            $response = Http::withToken($accessToken)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'PayPal-Request-Id' => (string) Str::uuid(),
                ])
                ->post($this->baseUrl . '/v2/checkout/orders', $payload);

            if ($response->failed()) {
                Log::error('PayPal create order error.', [
                    'order_id' => $order->id,
                    'status' => $response->status(),
                    'payload' => $payload,
                    'response' => $response->json(),
                ]);

                throw new RuntimeException('No se pudo crear la orden en PayPal.');
            }

            $paypalOrder = $response->json();

            $approvalUrl = collect($paypalOrder['links'] ?? [])
                ->firstWhere('rel', 'approve')['href'] ?? null;

            if (! $approvalUrl) {
                Log::error('PayPal no devolvió approval_url.', [
                    'order_id' => $order->id,
                    'response' => $paypalOrder,
                ]);

                throw new RuntimeException('PayPal no devolvió URL de aprobación.');
            }

            return [
                'paypal_order' => $paypalOrder,
                'approval_url' => $approvalUrl,
                'paypal_order_id' => $paypalOrder['id'] ?? null,
            ];
        } catch (Throwable $e) {
            Log::error('Error en PayPalService@createOrder.', [
                'order_id' => $order->id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Capturar orden PayPal
    |--------------------------------------------------------------------------
    |
    | Después de que el usuario aprueba el pago, PayPal redirige con token.
    | Ese token normalmente representa el ID de la orden PayPal.
    |
    */

    public function captureOrder(string $paypalOrderId): array
    {
        try {
            $accessToken = $this->getAccessToken();

            /*
            |--------------------------------------------------------------------------
            | Capturar orden PayPal
            |--------------------------------------------------------------------------
            |
            | PayPal espera que el POST de captura tenga un cuerpo JSON válido.
            | Aunque no enviemos datos adicionales, debemos mandar "{}".
            |
            | Si se hace post($url) sin body, PayPal puede responder:
            | MALFORMED_REQUEST_JSON.
            |
            */

            $response = Http::withToken($accessToken)
                ->withHeaders([
                    'PayPal-Request-Id' => (string) Str::uuid(),
                    'Prefer' => 'return=representation',
                ])
                ->withBody('{}', 'application/json')
                ->post($this->baseUrl . "/v2/checkout/orders/{$paypalOrderId}/capture");

            if ($response->failed()) {
                Log::error('PayPal capture order error.', [
                    'paypal_order_id' => $paypalOrderId,
                    'status' => $response->status(),
                    'response' => $response->json(),
                    'body' => $response->body(),
                ]);

                throw new RuntimeException('No se pudo capturar la orden en PayPal.');
            }

            return $response->json();
        } catch (Throwable $e) {
            Log::error('Error en PayPalService@captureOrder.', [
                'paypal_order_id' => $paypalOrderId,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }
}
