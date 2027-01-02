<?php

namespace app\features\rating\models;

use app\features\search\models\Search;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $tableName
 * @property int $tableId
 * @property int $value
 * @property string $created
 * @property string $modified
 * @property ?Search $search
 */
final class Rating extends ActiveRecord
{
    /** @var string[] */
    public static $ALLOWED = [
        'advertisement',
        'album',
        'blog',
        'catalog',
        'fingering',
        'glossar',
        'lesson',
        'website',
        'video',
        'joke',
        'quote'
    ];

    /**
     * @return Rating[]
     */
    public static function findLatestRatings(int $limit): array
    {
        return self::find()
            ->with('search')
            ->select(['r1.tableName', 'r1.tableId', 'r1.value', 'r1.modified'])
            ->from(['r1' => 'rating'])
            ->leftJoin(['r2' => 'rating'], 'r1.tableName = r2.tableName AND  r1.tableId = r2.tableId AND r1.id < r2.id')
            ->where(['r2.id' => null])
            ->andWhere(['>', 'r1.tableId', 0])
            ->orderBy('r1.created DESC')
            ->limit($limit)
            ->all();
    }

    public function getSearch(): ActiveQuery
    {
        return $this->hasOne(Search::class, ['id' => 'tableId', 'tableName' => 'tableName']);
    }

    public static function synchronizeRatings(): int
    {
        foreach (self::$ALLOWED as $table) {
            Yii::$app->db->createCommand()->update('content_stat', [
                'rating_count' => 0,
                'rating_avg' => 0.0,
            ], ['content_type' => $table])->execute();
        }

        $sql = <<<SQL
                SELECT
                tableName,
                tableId,
                COUNT(*) AS ratings,
                ROUND(AVG(value),2) AS ratingAvg
            FROM rating
            GROUP BY tableName, tableId
            ORDER BY tableName
        SQL;
        $ratings = Yii::$app->db->createCommand($sql)->queryAll();

        $count = 0;

        foreach ($ratings as $rating) {
            if (!in_array($rating['tableName'], self::$ALLOWED)) {
                continue;
            }
            $count += Yii::$app->db->createCommand(
                'INSERT INTO content_stat (content_type, content_id, rating_count, rating_avg, updated_at)
                 VALUES (:t, :id, :ratings, :avg, NOW())
                 ON DUPLICATE KEY UPDATE rating_count = VALUES(rating_count), rating_avg = VALUES(rating_avg), updated_at = NOW()',
                [':t' => $rating['tableName'], ':id' => $rating['tableId'], ':ratings' => $rating['ratings'], ':avg' => $rating['ratingAvg']]
            )->execute();
        }

        return $count;
    }
}
