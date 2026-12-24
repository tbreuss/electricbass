<?php

use yii\db\Migration;

final class m261224_120200_rename_legacy_counter_columns extends Migration
{
    /** @var string[] */
    private array $tables = ['advertisement', 'album', 'blog', 'catalog', 'fingering', 'glossar', 'joke', 'lesson', 'quote', 'video', 'website'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if ($this->db->schema->getTableSchema($table, true) === null) {
                continue;
            }
            $schema = $this->db->schema->getTableSchema($table, true);
            if ($schema->getColumn('hits') !== null) {
                $this->renameColumn($table, 'hits', 'z_hits');
            }
            if ($schema->getColumn('comments') !== null) {
                $this->renameColumn($table, 'comments', 'z_comments');
            }
            if ($schema->getColumn('ratings') !== null) {
                $this->renameColumn($table, 'ratings', 'z_ratings');
            }
            if ($schema->getColumn('ratingAvg') !== null) {
                $this->renameColumn($table, 'ratingAvg', 'z_ratingAvg');
            }
        }

        // Move legacy counter columns to the end of each table.
        foreach ($this->tables as $table) {
            $schema = $this->db->schema->getTableSchema($table, true);
            if ($schema === null) {
                continue;
            }
            $last = null;
            foreach ($schema->columns as $name => $col) {
                if (!str_starts_with($name, 'z_')) {
                    $last = $name;
                }
            }
            foreach (['z_hits', 'z_comments', 'z_ratings', 'z_ratingAvg'] as $colName) {
                $col = $schema->getColumn($colName);
                if ($col === null || $last === null) {
                    continue;
                }
                $type = $col->dbType;
                $null = $col->allowNull ? 'NULL' : 'NOT NULL';
                if ($col->defaultValue === null) {
                    $default = $col->allowNull ? 'DEFAULT NULL' : '';
                } else {
                    $default = 'DEFAULT ' . $this->db->quoteValue($col->defaultValue);
                }
                $unsigned = stripos($type, 'unsigned') !== false ? '' : '';
                $this->execute("ALTER TABLE {{$table}} MODIFY COLUMN [[$colName]] {$type} {$null} {$default} AFTER [[$last]]");
                $last = $colName;
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if ($this->db->schema->getTableSchema($table, true) === null) {
                continue;
            }
            $schema = $this->db->schema->getTableSchema($table, true);
            if ($schema->getColumn('z_hits') !== null) {
                $this->renameColumn($table, 'z_hits', 'hits');
            }
            if ($schema->getColumn('z_comments') !== null) {
                $this->renameColumn($table, 'z_comments', 'comments');
            }
            if ($schema->getColumn('z_ratings') !== null) {
                $this->renameColumn($table, 'z_ratings', 'ratings');
            }
            if ($schema->getColumn('z_ratingAvg') !== null) {
                $this->renameColumn($table, 'z_ratingAvg', 'ratingAvg');
            }
        }
    }
}
