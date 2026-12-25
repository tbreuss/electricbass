<?php

use yii\db\Migration;

// Drops the legacy counter columns. The counters were already copied
// to content_stat by 120000, so no intermediate rename step is needed.
final class m261224_120200_drop_legacy_counter_columns extends Migration
{
    /** @var string[] */
    private array $tables = ['advertisement', 'album', 'blog', 'catalog', 'fingering', 'glossar', 'joke', 'lesson', 'quote', 'video', 'website'];

    /** @var string[] */
    private array $columns = ['hits', 'comments', 'ratings', 'ratingAvg'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            $schema = $this->db->schema->getTableSchema($table, true);
            if ($schema === null) {
                continue;
            }
            foreach ($this->columns as $column) {
                if ($schema->getColumn($column) !== null) {
                    $this->dropColumn($table, $column);
                }
            }
        }
    }

    public function down(): void
    {
        $defs = [
            'hits' => $this->integer()->unsigned()->notNull()->defaultValue(0),
            'comments' => $this->integer()->unsigned()->notNull()->defaultValue(0),
            'ratings' => $this->integer()->unsigned()->notNull()->defaultValue(0),
            'ratingAvg' => $this->decimal(4, 2)->unsigned()->notNull()->defaultValue(0),
        ];

        foreach ($this->tables as $table) {
            $schema = $this->db->schema->getTableSchema($table, true);
            if ($schema === null) {
                continue;
            }
            foreach ($defs as $column => $type) {
                if ($schema->getColumn($column) !== null) {
                    continue;
                }
                // joke had no hits column in the original schema; quote also had no hits.
                if ($column === 'hits' && in_array($table, ['joke', 'quote'], true)) {
                    continue;
                }
                $this->addColumn($table, $column, $type);
            }
        }
    }
}
