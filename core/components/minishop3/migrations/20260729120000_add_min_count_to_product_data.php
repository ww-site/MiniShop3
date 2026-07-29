<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Adds `min_count` field to ms3_products (product data) and registers it in ms3_product_fields
 * so it appears in the frontend Vue admin product editor (page_key = product_data).
 */
final class AddMinCountToProductData extends AbstractMigration
{
    public function up(): void
    {
        $productsTable = $this->table('ms3_products');

        // 1) DB column
        if (!$productsTable->hasColumn('min_count')) {
            $productsTable->addColumn('min_count', 'integer', [
                'limit' => 10,
                'signed' => false,
                'null' => true,
                'default' => 0,
                'after' => 'stock',
                'comment' => 'Minimum order quantity per product',
            ]);
            $productsTable->update();
        }

        // 2) Product field config for admin UI
        $prefix = $this->adapter->getOption('table_prefix');

        if (!$this->hasTable('ms3_product_fields') || !$this->hasTable('ms3_page_sections')) {
            return;
        }

        $fieldExists = $this->fetchRow(
            "SELECT COUNT(*) as cnt FROM {$prefix}ms3_product_fields WHERE name = 'min_count'"
        );

        if (!empty($fieldExists['cnt'])) {
            return;
        }

        $pricingSection = $this->fetchRow(
            "SELECT id FROM {$prefix}ms3_page_sections
             WHERE page_key = 'product_data' AND section_key = 'pricing'
             LIMIT 1"
        );

        $sectionId = (int)($pricingSection['id'] ?? 0);
        if ($sectionId <= 0) {
            return;
        }

        $fieldsTable = $this->table('ms3_product_fields');
        $fieldsTable->insert([
            'name' => 'min_count',
            'label' => null,
            'xtype' => 'numberfield',
            'section' => $sectionId,
            'visible' => 1,
            'required' => 0,
            'sort_order' => 35,
            'width' => 6,
            'config' => '{"decimalPrecision":0,"allowNegative":false}',
            'is_system' => 0,
            'is_default' => 1,
        ])->saveData();
    }

    public function down(): void
    {
        $productsTable = $this->table('ms3_products');

        if ($productsTable->hasColumn('min_count')) {
            $productsTable->removeColumn('min_count');
            $productsTable->update();
        }

        $prefix = $this->adapter->getOption('table_prefix');
        if ($this->hasTable('ms3_product_fields')) {
            $this->execute("DELETE FROM {$prefix}ms3_product_fields WHERE name = 'min_count'");
        }
    }
}

