<?php

namespace MiniShop3\Controllers\Api\Web;

use MiniShop3\Controllers\Payment\YooKassaPayment;
use MiniShop3\Model\msOrder;
use MiniShop3\Model\msPayment;
use MiniShop3\Router\HttpStatus;
use MiniShop3\Router\Response;
use MODX\Revolution\modX;

/**
 * Public webhook endpoint for YooKassa notifications.
 *
 * POST /api/v1/payment/yookassa/webhook
 */
class YooKassaWebhookController
{
    protected modX $modx;

    public function __construct(modX $modx)
    {
        $this->modx = $modx;
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function handle(array $params = []): array
    {
        $raw = file_get_contents('php://input');
        $payload = is_string($raw) ? json_decode($raw, true) : null;

        if (!is_array($payload)) {
            return Response::error('Invalid webhook payload', HttpStatus::BAD_REQUEST)->getData();
        }

        $object = $payload['object'] ?? null;
        if (!is_array($object)) {
            return Response::error('Missing payment object', HttpStatus::BAD_REQUEST)->getData();
        }

        $orderId = (int)($object['metadata']['order_id'] ?? 0);
        if ($orderId <= 0) {
            return Response::error('Missing order_id in metadata', HttpStatus::BAD_REQUEST)->getData();
        }

        /** @var msOrder|null $order */
        $order = $this->modx->getObject(msOrder::class, $orderId);
        if (!$order) {
            return Response::error('Order not found', HttpStatus::NOT_FOUND)->getData();
        }

        /** @var msPayment|null $msPayment */
        $msPayment = $order->getOne('Payment');
        if (!$msPayment) {
            return Response::error('Payment method not found', HttpStatus::BAD_REQUEST)->getData();
        }

        if (!$msPayment->loadHandler() || !$msPayment->controller instanceof YooKassaPayment) {
            $this->modx->log(
                modX::LOG_LEVEL_ERROR,
                '[YooKassaWebhook] Order #' . $orderId . ' payment handler is not YooKassaPayment'
            );

            return Response::error('Invalid payment handler', HttpStatus::BAD_REQUEST)->getData();
        }

        /** @var YooKassaPayment $handler */
        $handler = $msPayment->controller;
        $handler->setWebhookPayload($payload);
        $result = $handler->receive($order);

        if (empty($result['success'])) {
            $this->modx->log(
                modX::LOG_LEVEL_ERROR,
                '[YooKassaWebhook] receive failed for order #' . $orderId . ': '
                . ($result['message'] ?? 'unknown')
            );

            // Still 200 so YooKassa does not retry forever on business errors;
            // return success wrapper with details for debugging.
            return Response::success([
                'processed' => false,
                'message' => $result['message'] ?? 'receive failed',
            ])->getData();
        }

        return Response::success([
            'processed' => true,
            'order_id' => $orderId,
            'message' => $result['message'] ?? '',
        ])->getData();
    }
}
