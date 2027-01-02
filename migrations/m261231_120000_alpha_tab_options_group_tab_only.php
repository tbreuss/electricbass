<?php

use yii\db\Migration;

class m261231_120000_alpha_tab_options_group_tab_only extends Migration
{
    public function safeUp(): void
    {
        $this->alterColumn('{{%alpha_tab}}', 'options_group', "ENUM('NONE','DEFAULT','TAB_ONLY') NOT NULL DEFAULT 'DEFAULT'");
    }

    public function safeDown(): void
    {
        $this->update('{{%alpha_tab}}', ['options_group' => 'DEFAULT'], ['options_group' => 'TAB_ONLY']);
        $this->alterColumn('{{%alpha_tab}}', 'options_group', "ENUM('NONE','DEFAULT') NOT NULL DEFAULT 'DEFAULT'");
    }
}
