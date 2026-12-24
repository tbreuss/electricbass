<?php

use yii\db\Migration;

final class m261224_120300_drop_legacy_counter_columns extends Migration
{
    /** @var string[] */
    private array $tables = ['advertisement', 'album', 'blog', 'catalog', 'fingering', 'glossar', 'joke', 'lesson', 'quote', 'video', 'website'];

    /** @var string[] */
    private array $columns = ['z_hits', 'z_comments', 'z_ratings', 'z_ratingAvg'];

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
        // Recreates empty legacy columns (data is not restored).
        $defs = [
            'z_hits' => $this->integer()->unsigned()->notNull()->defaultValue(0),
            'z_comments' => $this->integer()->unsigned()->notNull()->defaultValue(0),
            'z_ratings' => $this->integer()->unsigned()->notNull()->defaultValue(0),
            'z_ratingAvg' => $this->decimal(4, 2)->unsigned()->notNull()->defaultValue(0),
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
                // joke had no z_hits in the original schema; quote also had no z_hits.
                if ($column === 'z_hits' && in_array($table, ['joke', 'quote'], true)) {
                    continue;
                }
                $this->addColumn($table, $column, $type);
            }
        }
    }
}
