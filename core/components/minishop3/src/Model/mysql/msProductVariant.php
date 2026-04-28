<?php

namespace MiniShop3\Model\mysql;

class msProductVariant extends \MiniShop3\Model\msProductVariant
{
    public static $metaMap = [
        'package' => 'MiniShop3\\Model',
        'version' => '3.0',
        'table' => 'ms3_product_variants',
        'extends' => 'xPDO\\Om\\xPDOSimpleObject',
        'tableMeta' => [
            'engine' => 'InnoDB',
        ],
        'fields' => [
            'product_id' => null,
            'name' => null,
            'article' => null,
            'price' => 0.0,
            'old_price' => null,
            'ext_id' => null,
            'created_at' => 'CURRENT_TIMESTAMP',
            'updated_at' => null,
        ],
        'fieldMeta' => [
            'product_id' => [
                'dbtype' => 'int',
                'precision' => '10',
                'phptype' => 'integer',
                'attributes' => 'unsigned',
                'null' => false,
            ],
            'name' => [
                'dbtype' => 'varchar',
                'precision' => '255',
                'phptype' => 'string',
                'null' => false,
            ],
            'article' => [
                'dbtype' => 'varchar',
                'precision' => '190',
                'phptype' => 'string',
                'null' => true,
            ],
            'price' => [
                'dbtype' => 'decimal',
                'precision' => '12,2',
                'phptype' => 'float',
                'null' => false,
                'default' => 0.0,
            ],
            'old_price' => [
                'dbtype' => 'decimal',
                'precision' => '12,2',
                'phptype' => 'float',
                'null' => true,
            ],
            'ext_id' => [
                'dbtype' => 'varchar',
                'precision' => '191',
                'phptype' => 'string',
                'null' => true,
            ],
            'created_at' => [
                'dbtype' => 'datetime',
                'phptype' => 'datetime',
                'null' => false,
                'default' => 'CURRENT_TIMESTAMP',
            ],
            'updated_at' => [
                'dbtype' => 'datetime',
                'phptype' => 'datetime',
                'null' => true,
            ],
        ],
        'indexes' => [
            'idx_product_id' => [
                'alias' => 'idx_product_id',
                'primary' => false,
                'unique' => false,
                'type' => 'BTREE',
                'columns' => [
                    'product_id' => [
                        'length' => '',
                        'collation' => 'A',
                        'null' => false,
                    ],
                ],
            ],
            'idx_article' => [
                'alias' => 'idx_article',
                'primary' => false,
                'unique' => false,
                'type' => 'BTREE',
                'columns' => [
                    'article' => [
                        'length' => '',
                        'collation' => 'A',
                        'null' => true,
                    ],
                ],
            ],
            'idx_ext_id' => [
                'alias' => 'idx_ext_id',
                'primary' => false,
                'unique' => false,
                'type' => 'BTREE',
                'columns' => [
                    'ext_id' => [
                        'length' => '',
                        'collation' => 'A',
                        'null' => true,
                    ],
                ],
            ],
        ],
        'aggregates' => [
            'Product' => [
                'class' => 'MiniShop3\\Model\\msProduct',
                'local' => 'product_id',
                'foreign' => 'id',
                'owner' => 'foreign',
                'cardinality' => 'one',
            ],
        ],
    ];
}
