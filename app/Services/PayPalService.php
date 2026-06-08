<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayPalService
{
    private string $clientId;
    private string $clientSecret;
    private string $baseUrl;
    private ?string $accessToken = null;

    public function __construct()
    {
        $this->clientId = config('services.paypal.client_id');
        $this->clientSecret = config('services.paypal.client_secret');
        $this->baseUrl = config('services.paypal.mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    public function getAccessToken(): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        $response = Http::withBasicAuth($this->clientId, $this->clientSecret)
            ->asForm()
            ->post("{$this->baseUrl}/v1/oauth2/token", [
                'grant_type' => 'client_credentials',
            ]);

        if (! $response->successful()) {
            Log::error('PayPal: Error al obtener access token.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \RuntimeException('No se pudo obtener el token de acceso de PayPal.');
        }

        $this->accessToken = $response->json('access_token');

        return $this->accessToken;
    }

    public function createOrder(Order $order): array
    {
        $accessToken = $this->getAccessToken();

        $items = [];
        foreach ($order->items as $item) {
            $items[] = [
                'name' => $item->product->name ?? 'Producto',
                'description' => "Qty: {$item->quantity}",
                'quantity' => (string) $item->quantity,
                'unit_amount' => [
                    'currency_code' => 'USD',
                    'value' => number_format((float) $item->price, 2, '.', ''),
                ],
            ];
        }

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => (string) $order->id,
                    'description' => "Orden #{$order->id}",
                    'amount' => [
                        'currency_code' => 'USD',
                        'value' => number_format((float) $order->total_price, 2, '.', ''),
                        'breakdown' => [
                            'item_total' => [
                                'currency_code' => 'USD',
                                'value' => number_format((float) $order->total_price, 2, '.', ''),
                            ],
                        ],
                    ],
                    'items' => $items,
                ],
            ],
            'payment_source' => [
                'paypal' => [
                    'experience_context' => [
                        'payment_method_preference' => 'IMMEDIATE_PAYMENT_REQUIRED',
                        'landing_page' => 'LOGIN',
                        'user_action' => 'PAY_NOW',
                        'return_url' => route('paypal.success'),
                        'cancel_url' => route('paypal.cancel'),
                    ],
                ],
            ],
        ];

        $response = Http::withToken($accessToken)
            ->withHeader('Content-Type', 'application/json')
            ->post("{$this->baseUrl}/v2/checkout/orders", $payload);

        if (! $response->successful()) {
            Log::error('PayPal: Error al crear orden.', [
                'order_id' => $order->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \RuntimeException('PayPal no pudo crear la orden de pago.');
        }

        $data = $response->json();
        $approvalUrl = collect($data['links'] ?? [])
            ->where('rel', 'payer-action')
            ->first()['href'] ?? null;

        return [
            'paypal_order_id' => $data['id'],
            'paypal_order' => $data,
            'approval_url' => $approvalUrl,
        ];
    }

    public function captureOrder(string $paypalOrderId): array
    {
        $accessToken = $this->getAccessToken();

        $response = Http::withToken($accessToken)
            ->withHeader('Content-Type', 'application/json')
            ->post("{$this->baseUrl}/v2/checkout/orders/{$paypalOrderId}/capture");

        if (! $response->successful()) {
            Log::error('PayPal: Error al capturar orden.', [
                'paypal_order_id' => $paypalOrderId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \RuntimeException('PayPal no pudo capturar el pago.');
        }

        return $response->json();
    }

    public function verifyWebhook(string $headers, string $body): bool
    {
        $accessToken = $this->getAccessToken();

        $response = Http::withToken($accessToken)
            ->withHeader('Content-Type', 'application/json')
            ->post("{$this->baseUrl}/v1/notifications/verify-webhook-signature", [
                'auth_algo' => $headers,
                'cert_url' => '',
                'transmission_id' => '',
                'transmission_sig' => '',
                'transmission_time' => '',
                'webhook_id' => config('services.paypal.webhook_id'),
                'webhook_event' => json_decode($body, true),
            ]);

        return $response->successful()
            && $response->json('verification_status') === 'SUCCESS';
    }
}
