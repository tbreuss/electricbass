<?php

use yii\db\Migration;

final class m261222_100000_create_affiliate_click extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function up()
    {
        $this->createTable('affiliate_click', [
            'id' => $this->primaryKey(),
            'affiliate' => $this->string(20)->notNull()->defaultValue('amazon'),
            'type' => $this->string(20)->notNull(),
            'ref_id' => $this->integer()->notNull(),
            'placement' => $this->string(20)->notNull()->defaultValue(''),
            'clicks' => $this->integer()->notNull()->defaultValue(0),
            'last_click' => $this->dateTime()->null(),
        ]);
        $this->createIndex('idx-affiliate_click-unique', 'affiliate_click', ['affiliate', 'type', 'ref_id', 'placement'], true);
    }

    /**
     * {@inheritdoc}
     */
    public function down()
    {
        $this->dropTable('affiliate_click');
    }
}
