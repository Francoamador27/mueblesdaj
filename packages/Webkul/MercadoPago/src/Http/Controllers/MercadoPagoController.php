<?php

namespace ProyectosWebsite\MercadoPago\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
use ProyectosWebsite\MercadoPago\Payment\MercadoPago as MercadoPagoPayment;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Transformers\OrderResource;

class MercadoPagoController extends Controller
{
    public function __construct(
        protected OrderRepository $orderRepository,
        protected MercadoPagoPayment $mercadoPago,
    ) {}

    /**
     * Crea la preferencia en MercadoPago y redirige al checkout.
     * Punto de entrada cuando el usuario confirma el pedido en Bagisto.
     */
    public function redirect(): RedirectResponse
    {
        try {
            $checkoutUrl = $this->mercadoPago->createPreference();

            return redirect()->away($checkoutUrl);
        } catch (MPApiException $e) {
            $response = $e->getApiResponse();

            Log::error('[MercadoPago] Error al crear preferencia — API response', [
                'status_code' => $response?->getStatusCode(),
                'content'     => $response?->getContent(),
                'message'     => $e->getMessage(),
            ]);

            session()->flash('error', trans('mercadopago::app.error.preference'));

            return redirect()->route('shop.checkout.cart.index');
        } catch (\Exception $e) {
            Log::error('[MercadoPago] Error al crear preferencia — excepción general', [
                'class'   => get_class($e),
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            session()->flash('error', trans('mercadopago::app.error.preference'));

            return redirect()->route('shop.checkout.cart.index');
        }
    }

    /**
     * MercadoPago redirige aquí después de un pago aprobado.
     * Se verifica el estado real del pago con el SDK antes de crear la orden.
     */
    public function success(Request $request): RedirectResponse
    {
        $paymentId = $request->query('payment_id') ?? $request->query('collection_id');

        if (! $paymentId) {
            session()->flash('error', trans('mercadopago::app.error.invalid-callback'));

            return redirect()->route('shop.checkout.cart.index');
        }

        try {
            $this->mercadoPago->configureSdk();

            $client  = new PaymentClient();
            $payment = $client->get((int) $paymentId);

            // Verificar el estado real — nunca confiar solo en el query string
            if ($payment->status !== 'approved') {
                Log::warning('[MercadoPago] Callback success con estado no aprobado', [
                    'payment_id' => $paymentId,
                    'status'     => $payment->status,
                ]);

                session()->flash('error', trans('mercadopago::app.error.not-approved'));

                return redirect()->route('shop.checkout.cart.index');
            }

            $cart = Cart::getCart();

            if (! $cart) {
                // El carrito ya fue procesado (posible doble-submit)
                return redirect()->route('shop.checkout.onepage.success');
            }

            // Verificar que el pago corresponde a este carrito
            if ($payment->external_reference !== (string) $cart->id) {
                Log::error('[MercadoPago] external_reference no coincide con el carrito', [
                    'payment_external_reference' => $payment->external_reference,
                    'cart_id'                    => $cart->id,
                ]);

                session()->flash('error', trans('mercadopago::app.error.reference-mismatch'));

                return redirect()->route('shop.checkout.cart.index');
            }

            $data  = (new OrderResource($cart))->jsonSerialize();
            $order = $this->orderRepository->create($data);

            Cart::deActivateCart();

            Log::info('[MercadoPago] Orden creada exitosamente', [
                'order_id'   => $order->id,
                'payment_id' => $paymentId,
            ]);

            session()->flash('order_id', $order->id);

            return redirect()->route('shop.checkout.onepage.success');
        } catch (\Exception $e) {
            Log::error('[MercadoPago] Error en callback success', [
                'payment_id' => $paymentId,
                'message'    => $e->getMessage(),
            ]);

            session()->flash('error', trans('mercadopago::app.error.processing'));

            return redirect()->route('shop.checkout.cart.index');
        }
    }

    /**
     * MercadoPago redirige aquí cuando el pago queda pendiente
     * (ej: pago en efectivo pendiente de acreditación).
     */
    public function pending(): RedirectResponse
    {
        session()->flash('info', trans('mercadopago::app.payment.pending'));

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * MercadoPago redirige aquí cuando el pago falla o se cancela.
     */
    public function failure(): RedirectResponse
    {
        session()->flash('error', trans('mercadopago::app.payment.failed'));

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Endpoint para las notificaciones IPN/Webhook de MercadoPago.
     * Verifica la firma X-Signature antes de procesar cualquier dato.
     */
    public function webhook(Request $request): Response
    {
        // 1. Verificar firma X-Signature
        if (! $this->verifyWebhookSignature($request)) {
            Log::warning('[MercadoPago] Webhook con firma inválida', [
                'ip' => $request->ip(),
            ]);

            return response('Unauthorized', 401);
        }

        $type = $request->query('type') ?? $request->input('type');
        $data = $request->input('data', []);

        // Solo procesamos notificaciones de pagos
        if ($type !== 'payment' || empty($data['id'])) {
            return response('OK', 200);
        }

        try {
            $this->mercadoPago->configureSdk();

            $client  = new PaymentClient();
            $payment = $client->get((int) $data['id']);

            Log::info('[MercadoPago] Webhook recibido', [
                'payment_id'         => $data['id'],
                'status'             => $payment->status,
                'external_reference' => $payment->external_reference,
            ]);

            // Actualizar el estado de la orden si ya existe
            if ($payment->external_reference) {
                $this->updateOrderStatus($payment);
            }
        } catch (\Exception $e) {
            Log::error('[MercadoPago] Error procesando webhook', [
                'message' => $e->getMessage(),
            ]);

            return response('Error', 500);
        }

        return response('OK', 200);
    }

    /**
     * Verifica la firma del webhook usando HMAC-SHA256.
     * Documentación: https://www.mercadopago.com.ar/developers/es/docs/your-integrations/notifications/webhooks
     */
    protected function verifyWebhookSignature(Request $request): bool
    {
        $secret = $this->mercadoPago->getConfigData('webhook_secret');

        // Si no hay secret configurado, se omite la verificación (modo dev)
        if (empty($secret)) {
            Log::warning('[MercadoPago] Webhook secret no configurado — verificación omitida');

            return true;
        }

        $xSignature = $request->header('x-signature', '');
        $xRequestId = $request->header('x-request-id', '');

        if (empty($xSignature)) {
            return false;
        }

        // Parsear ts y v1 del header x-signature
        $parts = [];
        foreach (explode(',', $xSignature) as $part) {
            [$key, $value] = explode('=', $part, 2);
            $parts[trim($key)] = trim($value);
        }

        if (empty($parts['ts']) || empty($parts['v1'])) {
            return false;
        }

        $dataId = $request->input('data.id', '');

        // Construir el manifest según la documentación de MP
        $manifest = "id:{$dataId};request-id:{$xRequestId};ts:{$parts['ts']};";

        $expected = hash_hmac('sha256', $manifest, $secret);

        return hash_equals($expected, $parts['v1']);
    }

    /**
     * Actualiza el estado de la orden en Bagisto según el estado del pago en MP.
     */
    protected function updateOrderStatus(object $payment): void
    {
        $order = $this->orderRepository
            ->where('cart_id', $payment->external_reference)
            ->first();

        if (! $order) {
            Log::warning('[MercadoPago] Webhook: orden no encontrada para cart_id', [
                'external_reference' => $payment->external_reference,
                'payment_status'     => $payment->status,
            ]);

            return;
        }

        $statusMap = [
            'approved'      => 'processing',
            'pending'       => 'pending',
            'in_process'    => 'pending',
            'rejected'      => 'canceled',
            'cancelled'     => 'canceled',
            'refunded'      => 'closed',
            'charged_back'  => 'closed',
        ];

        $newStatus = $statusMap[$payment->status] ?? null;

        if ($newStatus && $order->status !== $newStatus) {
            $this->orderRepository->update(['status' => $newStatus], $order->id);

            Log::info('[MercadoPago] Estado de orden actualizado via webhook', [
                'order_id'   => $order->id,
                'old_status' => $order->status,
                'new_status' => $newStatus,
            ]);
        }
    }
}
