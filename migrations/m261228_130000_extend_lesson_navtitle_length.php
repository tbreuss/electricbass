<?php

use yii\db\Migration;

final class m261228_130000_extend_lesson_navtitle_length extends Migration
{
    public function up(): void
    {
        $this->alterColumn('lesson', 'navtitle', $this->string(40)->null());
    }

    public function down(): void
    {
        $this->alterColumn('lesson', 'navtitle', $this->string(20)->null());
    }
}
