<?php

use yii\db\Migration;

class m261231_120100_alpha_tab_options_group_notes_only extends Migration
{
    public function safeUp(): void
    {
        $this->alterColumn('{{%alpha_tab}}', 'options_group', "ENUM('NONE','DEFAULT','TAB_ONLY','NOTES_ONLY') NOT NULL DEFAULT 'DEFAULT'");
    }

    public function safeDown(): void
    {
        $this->update('{{%alpha_tab}}', ['options_group' => 'DEFAULT'], ['options_group' => 'NOTES_ONLY']);
        $this->alterColumn('{{%alpha_tab}}', 'options_group', "ENUM('NONE','DEFAULT','TAB_ONLY') NOT NULL DEFAULT 'DEFAULT'");
    }
}
