<?php

namespace MiniShop3\Controllers\Api\Manager;

use MiniShop3\Model\msProduct;
use MiniShop3\Model\msProductVariant;
use MiniShop3\Router\Response;
use MODX\Revolution\modX;

class ProductVariantsController
{
    protected modX $modx;

    public function __construct(modX $modx)
    {
        $this->modx = $modx;
    }

    public function getList(array $params = []): array
    {
        $productId = (int)($params['id'] ?? 0);
        if ($productId <= 0) {
            return Response::error('Product ID is required', 400)->getData();
        }

        if (!$this->modx->getObject(msProduct::class, $productId)) {
            return Response::error('Product not found', 404)->getData();
        }

        $query = $this->modx->newQuery(msProductVariant::class);
        $query->where(['product_id' => $productId]);
        $query->sortby('id', 'ASC');

        $results = [];
        foreach ($this->modx->getIterator(msProductVariant::class, $query) as $variant) {
            $results[] = $this->serializeVariant($variant);
        }

        return Response::success([
            'results' => $results,
            'total' => count($results),
        ])->getData();
    }

    public function create(array $params = []): array
    {
        $productId = (int)($params['id'] ?? 0);
        if ($productId <= 0) {
            return Response::error('Product ID is required', 400)->getData();
        }

        if (!$this->modx->getObject(msProduct::class, $productId)) {
            return Response::error('Product not found', 404)->getData();
        }

        $payload = $this->readJsonBody();
        $errors = $this->validatePayload($payload);
        if (!empty($errors)) {
            return Response::error('Validation failed', 422, $errors)->getData();
        }

        /** @var msProductVariant $variant */
        $variant = $this->modx->newObject(msProductVariant::class);
        $variant->fromArray([
            'product_id' => $productId,
            'name' => trim((string)$payload['name']),
            'article' => $this->nullableString($payload['article'] ?? null),
            'price' => (float)$payload['price'],
            'old_price' => $this->nullableFloat($payload['old_price'] ?? null),
            'ext_id' => $this->nullableString($payload['ext_id'] ?? null),
        ], '', true, true);

        if (!$variant->save()) {
            return Response::error('Failed to create product variant', 500)->getData();
        }

        return Response::success($this->serializeVariant($variant), 'Variant created')->getData();
    }

    public function update(array $params = []): array
    {
        $productId = (int)($params['id'] ?? 0);
        $variantId = (int)($params['variantId'] ?? 0);
        if ($productId <= 0 || $variantId <= 0) {
            return Response::error('Product ID and variant ID are required', 400)->getData();
        }

        /** @var msProductVariant|null $variant */
        $variant = $this->modx->getObject(msProductVariant::class, [
            'id' => $variantId,
            'product_id' => $productId,
        ]);
        if (!$variant) {
            return Response::error('Variant not found', 404)->getData();
        }

        $payload = $this->readJsonBody();
        $errors = $this->validatePayload($payload);
        if (!empty($errors)) {
            return Response::error('Validation failed', 422, $errors)->getData();
        }

        $variant->fromArray([
            'name' => trim((string)$payload['name']),
            'article' => $this->nullableString($payload['article'] ?? null),
            'price' => (float)$payload['price'],
            'old_price' => $this->nullableFloat($payload['old_price'] ?? null),
            'ext_id' => $this->nullableString($payload['ext_id'] ?? null),
        ], '', true, true);

        if (!$variant->save()) {
            return Response::error('Failed to update product variant', 500)->getData();
        }

        return Response::success($this->serializeVariant($variant), 'Variant updated')->getData();
    }

    public function delete(array $params = []): array
    {
        $productId = (int)($params['id'] ?? 0);
        $variantId = (int)($params['variantId'] ?? 0);
        if ($productId <= 0 || $variantId <= 0) {
            return Response::error('Product ID and variant ID are required', 400)->getData();
        }

        /** @var msProductVariant|null $variant */
        $variant = $this->modx->getObject(msProductVariant::class, [
            'id' => $variantId,
            'product_id' => $productId,
        ]);
        if (!$variant) {
            return Response::error('Variant not found', 404)->getData();
        }

        if (!$variant->remove()) {
            return Response::error('Failed to delete product variant', 500)->getData();
        }

        return Response::success([], 'Variant deleted')->getData();
    }

    protected function validatePayload(array $payload): array
    {
        $errors = [];

        $name = trim((string)($payload['name'] ?? ''));
        if ($name === '') {
            $errors['name'] = 'Name is required';
        }

        if (!isset($payload['price']) || !is_numeric($payload['price']) || (float)$payload['price'] < 0) {
            $errors['price'] = 'Price must be a non-negative number';
        }

        if (array_key_exists('old_price', $payload) && $payload['old_price'] !== null && $payload['old_price'] !== '') {
            if (!is_numeric($payload['old_price']) || (float)$payload['old_price'] < 0) {
                $errors['old_price'] = 'Old price must be a non-negative number';
            }
        }

        if (array_key_exists('ext_id', $payload) && $payload['ext_id'] !== null && !is_scalar($payload['ext_id'])) {
            $errors['ext_id'] = 'External ID must be a string';
        }

        return $errors;
    }

    protected function serializeVariant(msProductVariant $variant): array
    {
        return [
            'id' => (int)$variant->get('id'),
            'product_id' => (int)$variant->get('product_id'),
            'name' => (string)$variant->get('name'),
            'article' => $variant->get('article'),
            'price' => (float)$variant->get('price'),
            'old_price' => $variant->get('old_price') !== null ? (float)$variant->get('old_price') : null,
            'ext_id' => $variant->get('ext_id'),
            'created_at' => $variant->get('created_at'),
            'updated_at' => $variant->get('updated_at'),
        ];
    }

    protected function readJsonBody(): array
    {
        $body = file_get_contents('php://input');
        if (!$body) {
            return [];
        }

        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected function nullableString($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string)$value);
        return $string === '' ? null : $string;
    }

    protected function nullableFloat($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float)$value : null;
    }
}
