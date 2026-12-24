<?php

use yii\db\Migration;

final class m261224_120000_create_content_stat extends Migration
{
    public function up(): void
    {
        $this->createTable('content_stat', [
            'content_type' => $this->string(32)->notNull(),
            'content_id' => $this->integer()->notNull(),
            'hits' => $this->integer()->notNull()->defaultValue(0),
            'comment_count' => $this->integer()->notNull()->defaultValue(0),
            'rating_count' => $this->integer()->notNull()->defaultValue(0),
            'rating_avg' => $this->decimal(4, 2)->notNull()->defaultValue(0),
            'updated_at' => $this->dateTime()->null(),
        ]);
        $this->addPrimaryKey('pk-content_stat', 'content_stat', ['content_type', 'content_id']);

        $tables = ['advertisement', 'album', 'blog', 'catalog', 'fingering', 'glossar', 'joke', 'lesson', 'quote', 'video', 'website'];
        foreach ($tables as $table) {
            $schema = $this->db->schema->getTableSchema($table, true);
            if ($schema === null) {
                continue;
            }
            $hits = $schema->getColumn('hits') !== null ? 'hits' : '0';
            $comments = $schema->getColumn('comments') !== null ? 'comments' : '0';
            $ratings = $schema->getColumn('ratings') !== null ? 'ratings' : '0';
            $ratingAvg = $schema->getColumn('ratingAvg') !== null ? 'ratingAvg' : '0';
            $updatedAt = $schema->getColumn('modified') !== null ? 'modified' : 'NULL';

            $this->execute(
                "INSERT INTO content_stat (content_type, content_id, hits, comment_count, rating_count, rating_avg, updated_at)
                 SELECT :type, id, {$hits}, {$comments}, {$ratings}, {$ratingAvg}, {$updatedAt} FROM {$table}
                 ON DUPLICATE KEY UPDATE
                   hits = VALUES(hits),
                   comment_count = VALUES(comment_count),
                   rating_count = VALUES(rating_count),
                   rating_avg = VALUES(rating_avg),
                   updated_at = VALUES(updated_at)",
                [':type' => $table]
            );
        }
    }

    public function down(): void
    {
        $this->dropTable('content_stat');
    }
}
