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

    /** @var array<string, string> Legacy column => content_stat column */
    private array $statMap = [
        'hits' => 'hits',
        'comments' => 'comment_count',
        'ratings' => 'rating_count',
        'ratingAvg' => 'rating_avg',
    ];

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

            // Copy the counter values back, so a full rollback to before
            // 120000 does not lose hits, comments and ratings when
            // 120000 drops the content_stat table.
            $schema = $this->db->schema->getTableSchema($table, true);
            if ($schema === null || $this->db->schema->getTableSchema('content_stat', true) === null) {
                continue;
            }
            $sets = [];
            foreach ($this->statMap as $column => $statColumn) {
                if ($schema->getColumn($column) !== null) {
                    $sets[] = "`t`.`{$column}` = `cs`.`{$statColumn}`";
                }
            }
            if ($sets !== []) {
                $this->execute(
                    "UPDATE `{$table}` AS `t` JOIN `content_stat` AS `cs`
                     ON `cs`.`content_type` = '{$table}' AND `cs`.`content_id` = `t`.`id`
                     SET " . implode(', ', $sets)
                );
            }
        }
    }
}
