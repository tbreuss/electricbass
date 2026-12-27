<?php

namespace app\features\blog\models;

use app\components\ActiveRecord;
use app\components\traits\WithContentStat;
use app\components\traits\SimilarModelsByTags;
use app\components\traits\WithChanges;
use app\helpers\Media;
use Yii;
use yii\data\ActiveDataProvider;
use yii\data\Sort;

/**
 * @property int $id
 * @property string $text
 * @property string $title
 * @property string $countryCode
 * @property string $language
 * @property string $abstract
 * @property int $ratings
 * @property float $ratingAvg
 * @property int $hits
 * @property string $created
 * @property string $modified
 * @property string $urlSegment
 * @property string $pageTitle
 * @property string $metaDescription
 * @property int $comments
 * @property int $hideFoto
 * @property string $url
 */
final class Blog extends ActiveRecord
{
    use SimilarModelsByTags;
    use WithContentStat;
    use WithChanges;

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
                    'label' => 'Blogpost-Titel',
                ],
                'publication' => [
                    'asc' => ['publication' => SORT_ASC],
                    'desc' => ['publication' => SORT_DESC],
                    'default' => SORT_DESC,
                    'label' => 'Veröffentlichung',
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

        $query = Blog::find()
            ->alias('t')
            ->select([
                't.id', 't.title', 't.abstract', 't.url', 't.created', 't.modified',
                'ratingAvg' => 'COALESCE(cs.rating_avg, 0)',
                'ratings' => 'COALESCE(cs.rating_count, 0)',
                'comments' => 'COALESCE(cs.comment_count, 0)',
            ])
            ->leftJoin('content_stat cs', "cs.content_type = 'blog' AND cs.content_id = t.id")
            ->where(['t.deleted' => null, 't.movedTo' => null])
            ->orderBy($sort->orders);

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'page' => $page - 1, // zero-based
                'defaultPageSize' => 20,
            ],
            'sort' => $sort,
        ]);
    }

    /**
     * @param int|string $id
     */
    public static function findOneOrNull($id): ?Blog
    {
        $query = static function () {
            return Blog::find()
                ->alias('t')
                ->select(['t.*', 'ratingAvg' => 'COALESCE(cs.rating_avg, 0)', 'ratings' => 'COALESCE(cs.rating_count, 0)', 'comments' => 'COALESCE(cs.comment_count, 0)', 'hits' => 'COALESCE(cs.hits, 0)'])
                ->leftJoin('content_stat cs', "cs.content_type = 'blog' AND cs.content_id = t.id");
        };
        $blog = $query()->where(['t.deleted' => null, 't.url' => $id])->one();
        if ($blog) {
            return $blog;
        }
        $blog = $query()->where(['t.deleted' => null, 't.id' => $id])->one();
        if ($blog) {
            return $blog;
        }
        return null;
    }

    /**
     * @return Blog[]
     */
    public static function findLatest(int $limit, int $id = 0): array
    {
        return self::find()
            ->where([
                'deleted' => null,
                'movedTo' => null
            ])
            ->andWhere(['<>', 'id', $id])
            ->orderBy('modified DESC')
            ->limit($limit)
            ->all();
    }

    /**
     * @return Blog[]
     */
    public static function findPopular(int $limit, int $id = 0): array
    {
        return self::find()
            ->alias('t')
            ->select(['t.*', 'ratingAvg' => 'COALESCE(cs.rating_avg, 0)', 'ratings' => 'COALESCE(cs.rating_count, 0)', 'comments' => 'COALESCE(cs.comment_count, 0)'])
            ->leftJoin('content_stat cs', "cs.content_type = 'blog' AND cs.content_id = t.id")
            ->where([
                't.deleted' => null,
                't.movedTo' => null
            ])
            ->andWhere(['>', 'COALESCE(cs.rating_avg, 0)', 0])
            ->andWhere(['<>', 't.id', $id])
            ->orderBy(new \yii\db\Expression('COALESCE(cs.rating_avg,0) DESC, COALESCE(cs.rating_count,0) DESC, t.modified DESC'))
            ->limit($limit)
            ->all();
    }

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
        $ids = Yii::$app->session->get('HITS_BLOG_IDS', []);
        if (!in_array($this->id, $ids)) {
            Yii::$app->db->createCommand(
                'INSERT INTO content_stat (content_type, content_id, hits, updated_at)
                 VALUES (:t, :id, 1, NOW())
                 ON DUPLICATE KEY UPDATE hits = hits + 1, updated_at = NOW()',
                [':t' => 'blog', ':id' => $this->id]
            )->execute();
            $ids[] = $this->id;
            Yii::$app->session->set('HITS_BLOG_IDS', $ids);
        }
    }
}
