<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateProductVariantsTable extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('ms3_product_variants')) {
            return;
        }

        $table = $this->table('ms3_product_variants', [
            'id' => true,
            'primary_key' => ['id'],
            'engine' => 'InnoDB',
            'encoding' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ]);

        $table
            ->addColumn('product_id', 'integer', [
                'null' => false,
                'signed' => false,
            ])
            ->addColumn('name', 'string', [
                'limit' => 255,
                'null' => false,
            ])
            ->addColumn('article', 'string', [
                'limit' => 190,
                'null' => true,
            ])
            ->addColumn('price', 'decimal', [
                'precision' => 12,
                'scale' => 2,
                'null' => false,
                'default' => 0,
            ])
            ->addColumn('old_price', 'decimal', [
                'precision' => 12,
                'scale' => 2,
                'null' => true,
            ])
            ->addColumn('ext_id', 'string', [
                'limit' => 191,
                'null' => true,
            ])
            ->addColumn('created_at', 'datetime', [
                'null' => false,
                'default' => 'CURRENT_TIMESTAMP',
            ])
            ->addColumn('updated_at', 'datetime', [
                'null' => true,
                'default' => null,
                'update' => 'CURRENT_TIMESTAMP',
            ])
            ->addIndex(['product_id'], ['name' => 'idx_product_id'])
            ->addIndex(['article'], ['name' => 'idx_article'])
            ->addIndex(['ext_id'], ['name' => 'idx_ext_id'])
            ->create();

        $table
            ->addForeignKey('product_id', 'modx_site_content', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
                'constraint' => 'fk_ms3_product_variants_product_id',
            ])
            ->update();
    }

    public function down(): void
    {
        if (!$this->hasTable('ms3_product_variants')) {
            return;
        }

        $table = $this->table('ms3_product_variants');

        if ($table->hasForeignKey('product_id')) {
            $table->dropForeignKey('product_id');
        }

        $table->save();
        $table->drop()->save();
    }
}
