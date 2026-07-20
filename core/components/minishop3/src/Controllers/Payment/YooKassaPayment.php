<?php

namespace MiniShop3\Controllers\Payment;

use MiniShop3\MiniShop3;
use MiniShop3\Model\msOrder;
use MiniShop3\Services\Order\OrderStatusService;
use MODX\Revolution\modX;
use Ramsey\Uuid\Uuid;

/**
 * YooKassa payment provider (redirect + webhook).
 *
 * System settings:
 * - ms3_yookassa_shop_id
 * - ms3_yookassa_secret_key
 *
 * @package MiniShop3\Controllers\Payment
 */
class YooKassaPayment extends Payment
{
    protected string $shopId = '';
    protected string $secretKey = '';
    protected string $apiBase = 'https://api.yookassa.ru/v3';

    /** @var array<string, mixed>|null Pre-parsed webhook payload (php://input can be read once) */
    protected ?array $webhookPayload = null;

    public function __construct(MiniShop3 $ms3, array $config = [])
    {
        parent::__construct($ms3, $config);

        $this->shopId = trim((string)$this->modx->getOption('ms3_yookassa_shop_id', null, ''));
        $this->secretKey = trim((string)$this->modx->getOption('ms3_yookassa_secret_key', null, ''));
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function setWebhookPayload(array $payload): void
    {
        $this->webhookPayload = $payload;
    }

    public function send(msOrder $order): array
    {
        if ($this->shopId === '' || $this->secretKey === '') {
            return $this->error('ms3_yookassa_err_credentials');
        }

        $cost = (float)$order->get('cost');
        if ($cost <= 0) {
            return $this->error('ms3_yookassa_err_amount');
        }

        $returnUrl = $this->buildReturnUrl($order);
        if ($returnUrl === '') {
            return $this->error('ms3_yookassa_err_return_url');
        }

        $body = [
            'amount' => [
                'value' => number_format($cost, 2, '.', ''),
                'currency' => 'RUB',
            ],
            'capture' => true,
            'confirmation' => [
                'type' => 'redirect',
                'return_url' => $returnUrl,
            ],
            'description' => 'Order #' . $order->get('num'),
            'metadata' => [
                'order_id' => (string)$order->get('id'),
                'order_hash' => $this->getOrderHash($order),
            ],
        ];

        $response = $this->apiRequest('POST', '/payments', $body, Uuid::uuid4()->toString());
        if ($response === null) {
            return $this->error('ms3_yookassa_err_api');
        }

        $confirmationUrl = $response['confirmation']['confirmation_url'] ?? '';
        if ($confirmationUrl === '') {
            $this->modx->log(
                modX::LOG_LEVEL_ERROR,
                '[YooKassaPayment] Missing confirmation_url: ' . json_encode($response, JSON_UNESCAPED_UNICODE)
            );

            return $this->error('ms3_yookassa_err_no_redirect');
        }

        return $this->success('ms3_yookassa_payment_created', [
            'redirect' => $confirmationUrl,
            'payment_link' => $confirmationUrl,
            'payment_id' => $response['id'] ?? null,
            'order_id' => $order->get('id'),
            'order_num' => $order->get('num'),
        ]);
    }

    public function receive(msOrder $order): array
    {
        $payload = $this->webhookPayload;
        if ($payload === null) {
            $raw = file_get_contents('php://input');
            $payload = is_string($raw) ? json_decode($raw, true) : null;
        }

        if (!is_array($payload)) {
            return $this->error('ms3_yookassa_err_webhook_payload');
        }

        $object = $payload['object'] ?? $payload;
        if (!is_array($object)) {
            return $this->error('ms3_yookassa_err_webhook_payload');
        }

        $metadata = $object['metadata'] ?? [];
        $orderHash = (string)($metadata['order_hash'] ?? '');
        if ($orderHash === '' || !hash_equals($this->getOrderHash($order), $orderHash)) {
            return $this->error('ms3_yookassa_err_hash');
        }

        $paymentId = (string)($object['id'] ?? '');
        $status = (string)($object['status'] ?? '');

        if ($paymentId !== '' && $status === 'succeeded') {
            $verified = $this->apiRequest('GET', '/payments/' . rawurlencode($paymentId));
            if ($verified === null || ($verified['status'] ?? '') !== 'succeeded') {
                return $this->error('ms3_yookassa_err_verify');
            }
            $status = 'succeeded';
        }

        /** @var OrderStatusService $orderStatus */
        $orderStatus = $this->modx->services->get('ms3_order_status');

        if ($status === 'succeeded') {
            $result = $orderStatus->change((int)$order->get('id'), $this->getPaidStatusId());
            if ($result !== true && !$this->isSameStatusError($result)) {
                return $this->error(is_string($result) ? $result : 'ms3_yookassa_err_status');
            }

            return $this->success('ms3_yookassa_payment_confirmed', [
                'order_id' => $order->get('id'),
                'payment_id' => $paymentId,
            ]);
        }

        if ($status === 'canceled') {
            $result = $orderStatus->change((int)$order->get('id'), $this->getCanceledStatusId());
            if ($result !== true && !$this->isSameStatusError($result)) {
                return $this->error(is_string($result) ? $result : 'ms3_yookassa_err_status');
            }

            return $this->success('ms3_yookassa_payment_canceled', [
                'order_id' => $order->get('id'),
                'payment_id' => $paymentId,
            ]);
        }

        return $this->success('ms3_yookassa_payment_ignored', [
            'status' => $status,
            'order_id' => $order->get('id'),
        ]);
    }

    protected function buildReturnUrl(msOrder $order): string
    {
        $thanksId = (int)$this->modx->getOption('ms3_order_redirect_thanks_id', null, 0);
        if ($thanksId <= 0) {
            $thanksId = (int)$this->modx->getOption('ms3_order_success_page_id', null, 0);
        }
        if ($thanksId <= 0) {
            $thanksId = (int)$this->modx->getOption('site_start', null, 0);
        }
        if ($thanksId <= 0) {
            return '';
        }

        $ctx = (string)$order->get('context');
        if ($ctx === '') {
            $ctx = 'web';
        }

        return (string)$this->modx->makeUrl($thanksId, $ctx, [
            'msorder' => $order->get('uuid'),
        ], 'full');
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>|null
     */
    protected function apiRequest(string $method, string $path, ?array $body = null, ?string $idempotenceKey = null): ?array
    {
        $url = $this->apiBase . $path;
        $headers = [
            'Authorization: Basic ' . base64_encode($this->shopId . ':' . $this->secretKey),
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if ($idempotenceKey !== null && $idempotenceKey !== '') {
            $headers[] = 'Idempotence-Key: ' . $idempotenceKey;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            $this->modx->log(modX::LOG_LEVEL_ERROR, '[YooKassaPayment] curl_init failed');

            return null;
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            $this->modx->log(modX::LOG_LEVEL_ERROR, '[YooKassaPayment] cURL error: ' . $curlError);

            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $this->modx->log(
                modX::LOG_LEVEL_ERROR,
                '[YooKassaPayment] Invalid JSON response HTTP ' . $httpCode . ': ' . $raw
            );

            return null;
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $this->modx->log(
                modX::LOG_LEVEL_ERROR,
                '[YooKassaPayment] API HTTP ' . $httpCode . ': ' . json_encode($decoded, JSON_UNESCAPED_UNICODE)
            );

            return null;
        }

        return $decoded;
    }

    /**
     * Webhook retries may hit an order that is already in the target status.
     */
    protected function isSameStatusError(bool|string $result): bool
    {
        if (!is_string($result) || $result === '') {
            return false;
        }

        $same = $this->modx->lexicon('ms3_err_status_same');

        return $result === 'ms3_err_status_same' || $result === $same;
    }
}
