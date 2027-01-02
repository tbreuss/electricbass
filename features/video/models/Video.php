<?php

namespace app\features\video\models;

use app\components\ActiveRecord;
use app\components\traits\WithContentStat;
use app\components\traits\SimilarModelsByTags;
use app\helpers\Media;
use Yii;
use yii\data\ActiveDataProvider;
use yii\data\Sort;

/**
 * @property int $id
 * @property string $title
 * @property string $platform
 * @property string $key
 * @property string $url
 */
final class Video extends ActiveRecord
{
    use SimilarModelsByTags;
    use WithContentStat;

    public static function getActiveDataProvider(int $page, string $sort): ActiveDataProvider
    {
        $sort = new Sort([
            'attributes' => [
                'rating' => [
                    'asc' => ['ratingAvg' => SORT_ASC, 'ratings' => SORT_DESC],
                    'desc' => ['ratingAvg' => SORT_DESC, 'ratings' => SORT_DESC],
                    'default' => SORT_DESC,
                    'label' => 'Bewertung',
                ],
                'title' => [
                    'asc' => ['title' => SORT_ASC],
                    'desc' => ['title' => SORT_DESC],
                    'default' => SORT_ASC,
                    'label' => 'Video-Titel',
                ],
                'created' => [
                    'asc' => ['created' => SORT_ASC],
                    'desc' => ['created' => SORT_DESC],
                    'default' => SORT_DESC,
                    'label' => 'Erstellungsdatum',
                ],
                'modified' => [
                    'asc' => ['modified' => SORT_ASC],
                    'desc' => ['modified' => SORT_DESC],
                    'default' => SORT_DESC,
                    'label' => 'Änderungsdatum',
                ],
                'comments' => [
                    'asc' => ['comments' => SORT_ASC],
                    'desc' => ['comments' => SORT_DESC],
                    'default' => SORT_DESC,
                    'label' => 'Kommentare',
                ],
            ],
            'defaultOrder' => str_starts_with($sort, '-') ? [substr($sort, 1) => SORT_DESC] : [$sort => SORT_ASC],
        ]);

        $query = self::find()
            ->alias('t')
            ->select([
                't.id', 't.title', 't.platform', 't.key', 't.abstract', 't.url', 't.created', 't.modified',
                'ratingAvg' => 'COALESCE(cs.rating_avg, 0)',
                'ratings' => 'COALESCE(cs.rating_count, 0)',
                'comments' => 'COALESCE(cs.comment_count, 0)',
            ])
            ->leftJoin('content_stat cs', "cs.content_type = 'video' AND cs.content_id = t.id")
            ->where(['t.deleted' => null])
            ->orderBy($sort->orders);

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'page' => $page - 1, // zero-based
                'defaultPageSize' => 24,
            ],
            'sort' => $sort,
        ]);
    }

    public static function findOneOrNull(string $eid): ?Video
    {
        $video = self::find()->where(['deleted' => null, 'url' => $eid])->one();
        if ($video) {
            return $video;
        }
        $video = self::find()->where(['deleted' => null, 'eid' => $eid])->one();
        if ($video) {
            return $video;
        }
        return null;
    }

    /**
     * @return Video[]
     */
    public static function findLatest(int $id): array
    {
        return self::find()
            ->select('url, platform, key, title, abstract, tags, modified')
            ->where(['deleted' => null])
            ->andWhere(['<>', 'id', $id])
            ->orderBy('modified DESC')
            ->limit(9)
            ->all();
    }

    /**
     * @param string $alias
     * @return string
     */
    public function getDefaultImage(string $alias = ''): string
    {
        if (!empty($alias)) {
            $alias = rtrim($alias, '/') . '/';
        }

        $image = '';
        $images = Media::getBlogImages($this->id);
        if (!empty($images)) {
            $image = $alias . $images[0];
        }

        return $image;
    }

    public function hasDefaultImage(): bool
    {
        $relpath = $this->getDefaultImage();
        return !empty($relpath);
    }

    public function increaseHits(): void
    {
        if (YII_ENV_DEV) {
            return;
        }

        // IDs in Session speichern
        $ids = Yii::$app->session->get('HITS_VIDEO_IDS', []);
        if (!in_array($this->id, $ids)) {
            Yii::$app->db->createCommand(
                'INSERT INTO content_stat (content_type, content_id, hits, updated_at)
                 VALUES (:t, :id, 1, NOW())
                 ON DUPLICATE KEY UPDATE hits = hits + 1, updated_at = NOW()',
                [':t' => 'video', ':id' => $this->id]
            )->execute();
            $ids[] = $this->id;
            Yii::$app->session->set('HITS_VIDEO_IDS', $ids);
        }
    }
}
