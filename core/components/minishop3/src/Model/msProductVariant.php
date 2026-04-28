<?php

namespace MiniShop3\Model;

use xPDO\Om\xPDOSimpleObject;

/**
 * Class msProductVariant
 *
 * @property int $id
 * @property int $product_id
 * @property string $name
 * @property string|null $article
 * @property float $price
 * @property float|null $old_price
 * @property string|null $ext_id
 * @property string $created_at
 * @property string|null $updated_at
 *
 * @package MiniShop3\Model
 */
class msProductVariant extends xPDOSimpleObject
{
}
