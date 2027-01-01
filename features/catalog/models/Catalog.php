<?php

namespace app\features\catalog\models;

use app\components\ActiveRecord;
use app\components\traits\WithContentStat;
use app\components\traits\SimilarModelsByTags;
use app\helpers\Html;
use app\helpers\Media;
use Yii;
use yii\data\ActiveDataProvider;
use yii\data\Sort;

/**
 * @property int $id
 * @property string $title
 * @property string $autor
 * @property string $productNumber
 * @property string $text
 * @property string $url
 * @property string $category
 * @property string $modified
 */
final class Catalog extends ActiveRecord
{
    use SimilarModelsByTags;
    use WithContentStat;

    const TYPE_TEXTBOOK = 1;
    const TYPE_READINGBOOK = 2;
    const TYPE_DVD = 3;

    /**
     * @phpstan-param array<string, string> $filter
     */
    public static function getActiveDataProvider(int $page, string $sort, string $category, array $filter = []): ActiveDataProvider
    {
        $sort = new Sort([
            'attributes' => [
                'rating' => [
                    'asc' => ['ratingAvg' => SORT_ASC, 'ratings' => SORT_DESC, 'hits' => SORT_DESC, 't.modified' => SORT_DESC],
                    'desc' => ['ratingAvg' => SORT_DESC, 'ratings' => SORT_DESC, 'hits' => SORT_DESC, 't.modified' => SORT_DESC],
                    'default' => SORT_DESC,
                    'label' => 'Bewertung',
                ],
                'title' => [
                    'asc' => ['title' => SORT_ASC],
                    'desc' => ['title' => SORT_DESC],
                    'default' => SORT_ASC,
                    'label' => 'Titel',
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
                'hits' => [
                    'asc' => ['hits' => SORT_ASC],
                    'desc' => ['hits' => SORT_DESC],
                    'default' => SORT_DESC,
                    'label' => 'Aufrufe',
                ],
            ],
            'defaultOrder' => str_starts_with($sort, '-') ? [substr($sort, 1) => SORT_DESC] : [$sort => SORT_ASC],
        ]);

        $tag = $filter['tag'] ?? '';
        unset($filter['tag']);
        $titleLike = $filter['titleLike'] ?? [];
        unset($filter['titleLike']);

        $where = array_merge(['t.deleted' => 0, 't.category' => $category], $filter);

        $query = self::find()
            ->alias('t')
            ->select([
                't.id', 't.title', 't.abstract', 't.url', 't.category', 't.asin',
                'ratingAvg' => 'COALESCE(cs.rating_avg, 0)',
                'ratings' => 'COALESCE(cs.rating_count, 0)',
                'comments' => 'COALESCE(cs.comment_count, 0)',
                'hits' => 'COALESCE(cs.hits, 0)',
            ])
            ->leftJoin('content_stat cs', "cs.content_type = 'catalog' AND cs.content_id = t.id")
            ->where($where)
            ->orderBy($sort->orders);

        if (is_array($titleLike) && $titleLike !== []) {
            $parts = [];
            $params = [];
            foreach (array_values($titleLike) as $i => $term) {
                $key = ':tpl' . $i;
                $parts[] = 'LOWER(t.title) LIKE ' . $key;
                $params[$key] = '%' . mb_strtolower((string)$term) . '%';
            }
            $query->andWhere(new \yii\db\Expression('(' . implode(' OR ', $parts) . ')', $params));
        }

        if (is_array($tag)) {
            $tag = array_values(array_filter($tag, static fn($t) => $t !== ''));
        }

        if (is_array($tag) && $tag !== []) {
            $parts = [];
            $params = [];
            foreach ($tag as $i => $t) {
                $key = ':tag' . $i;
                $parts[] = 'FIND_IN_SET(' . $key . ', REPLACE(t.tags, ", ", ",")) > 0';
                $params[$key] = $t;
            }
            $query->andWhere(new \yii\db\Expression('(' . implode(' OR ', $parts) . ')', $params));
        } elseif (is_string($tag) && $tag !== '') {
            $query->andWhere(new \yii\db\Expression('FIND_IN_SET(:tag, REPLACE(t.tags, ", ", ",")) > 0', [':tag' => $tag]));
        }

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'page' => $page - 1, // zero-based
                'defaultPageSize' => 24,
            ],
            'sort' => $sort,
        ]);
    }

    /**
     * @param int|string $id
     */
    public static function findOneOrNull($id, string $category): ?Catalog
    {
        $model = self::find()->where(['deleted' => 0, 'url' => $id, 'category' => $category])->one();
        if ($model) {
            return $model;
        }
        $model = self::find()->where(['deleted' => 0, 'id' => $id, 'category' => $category])->one();
        if ($model) {
            return $model;
        }
        return null;
    }

    /**
     * @return Catalog[]
     */
    public static function findLatest(string $category, int $limit, int $id = 0, array $filter = []): array
    {
        $query = self::find()
            ->where(['deleted' => 0, 'category' => $category])
            ->andWhere(['<>', 'id', $id])
            ->orderBy('modified DESC')
            ->limit($limit);
        self::applyTopicFilter($query, $filter, '');
        return $query->all();
    }

    /**
     * @param array<string,mixed> $filter supports 'tag' (string|array), 'titleLike' (array) and 'series' (string|array)
     */
    protected static function applyTopicFilter(\yii\db\ActiveQuery $query, array $filter, string $alias): void
    {
        $prefix = $alias !== '' ? $alias . '.' : '';
        if (!empty($filter['titleLike']) && is_array($filter['titleLike'])) {
            $parts = [];
            $params = [];
            foreach (array_values($filter['titleLike']) as $i => $term) {
                $key = ':flt' . $i;
                $parts[] = 'LOWER(' . $prefix . 'title) LIKE ' . $key;
                $params[$key] = '%' . mb_strtolower((string)$term) . '%';
            }
            $query->andWhere(new \yii\db\Expression('(' . implode(' OR ', $parts) . ')', $params));
        }
        $series = $filter['series'] ?? '';
        $seriesList = is_array($series) ? array_values(array_filter($series, static fn($s) => $s !== '')) : [];
        if ($seriesList !== []) {
            $parts = [];
            $params = [];
            foreach ($seriesList as $i => $s) {
                $key = ':fse' . $i;
                $parts[] = $prefix . 'series = ' . $key;
                $params[$key] = $s;
            }
            $query->andWhere(new \yii\db\Expression('(' . implode(' OR ', $parts) . ')', $params));
        } elseif (is_string($series) && $series !== '') {
            $query->andWhere([$prefix . 'series' => $series]);
        }
        $tag = $filter['tag'] ?? '';
        $tags = is_array($tag) ? array_values(array_filter($tag, static fn($t) => $t !== '')) : [];
        if ($tags !== []) {
            $parts = [];
            $params = [];
            foreach ($tags as $i => $t) {
                $key = ':ftg' . $i;
                $parts[] = 'FIND_IN_SET(' . $key . ', REPLACE(' . $prefix . 'tags, ", ", ",")) > 0';
                $params[$key] = $t;
            }
            $query->andWhere(new \yii\db\Expression('(' . implode(' OR ', $parts) . ')', $params));
        } elseif (is_string($tag) && $tag !== '') {
            $query->andWhere(new \yii\db\Expression('FIND_IN_SET(:ftg, REPLACE(' . $prefix . 'tags, ", ", ",")) > 0', [':ftg' => $tag]));
        }
    }

    /**
     * @return Catalog[]
     */
    public static function findPopular(string $category, int $limit, int $id = 0, array $filter = []): array
    {
        $query = self::find()
            ->alias('t')
            ->select(['t.*', 'ratingAvg' => 'COALESCE(cs.rating_avg, 0)', 'ratings' => 'COALESCE(cs.rating_count, 0)', 'comments' => 'COALESCE(cs.comment_count, 0)'])
            ->leftJoin('content_stat cs', "cs.content_type = 'catalog' AND cs.content_id = t.id")
            ->where(['t.deleted' => 0, 't.category' => $category])
            ->andWhere(['>', 'COALESCE(cs.rating_avg, 0)', 0])
            ->andWhere(['<>', 't.id', $id])
            ->orderBy(new \yii\db\Expression('COALESCE(cs.rating_avg,0) DESC, COALESCE(cs.rating_count,0) DESC, t.modified DESC'))
            ->limit($limit);
        self::applyTopicFilter($query, $filter, 't');
        return $query->all();
    }

    /**
     * @return Catalog[]
     */
    public static function findAllAtoZ(string $category): array
    {
        return self::find()
            ->select('id, category, title, url, modified')
            ->where([
                'deleted' => 0,
                'category' => $category
            ])
            ->orderBy(
                'title ASC'
            )
            ->all();
    }

    /**
     * @phpstan-return array<int, array{"key": string, "label": string, "value": string}>
     */
    public function getProductInfos(): array
    {
        $infos = [];

        $tags = mb_strtolower($this->tags ?? '');
        $isVideo = str_contains($tags, 'dvd') || str_contains($tags, 'lehrvideo');

        $infos[] = [
            'key' => 'art',
            'label' => 'Art',
            'value' => match ($this->category) {
                'buecher' => 'Buch über Bass & Musik',
                default => $isVideo ? 'Lehrbuch / Lehrvideo' : 'Lehrbuch & Lernmedium',
            },
        ];

        if (!empty($this->publisher)) {
            $infos[] = [
                'key' => 'publisher',
                'label' => 'Verlag',
                'value' => Html::a($this->publisher, ['catalog/index', 'category' => $this->category, '#' => http_build_query(['publisher' => $this->publisher])])
            ];
        }
        if (!empty($this->autor)) {
            $infos[] = [
                'key' => 'autor',
                'label' => 'Autor',
                'value' => Html::a($this->autor, ['catalog/index', 'category' => $this->category, '#' => http_build_query(['autor' => $this->autor])])
            ];
        }
        if (!empty($this->series)) {
            $infos[] = [
                'key' => 'series',
                'label' => 'Serie',
                'value' => Html::a($this->series, ['catalog/index', 'category' => $this->category, '#' => http_build_query(['series' => $this->series])])
            ];
        }
        if (!empty($this->info)) {
            $infos[] = [
                'key' => 'info',
                'label' => 'Info',
                'value' => nl2br($this->info)
            ];
        }
        if (!empty($this->asin)) {
            $infos[] = [
                'key' => 'asin',
                'label' => 'ASIN',
                'value' => $this->asin
            ];
        }
        if (!empty($this->isbn)) {
            $infos[] = [
                'key' => 'isbn',
                'label' => 'ISBN-10',
                'value' => $this->isbn
            ];
        }
        if (!empty($this->ean)) {
            $infos[] = [
                'key' => 'ean',
                'label' => 'ISBN-13',
                'value' => $this->ean
            ];
        }
        if (!empty($this->upc)) {
            $infos[] = [
                'key' => 'upc',
                'label' => 'UPC',
                'value' => $this->upc
            ];
        }
        if (!empty($this->publication)) {
            $infos[] = [
                'key' => 'publication',
                'label' => 'Publiziert',
                'value' => Yii::$app->formatter->asDate($this->publication, 'long')
            ];
        }
        if (!empty($this->language)) {
            $infos[] = [
                'key' => 'language',
                'label' => 'Sprache',
                'value' => Yii::t('app', $this->language)
            ];
        }
        return $infos;
    }

    public function isNew(): bool
    {
        $now = time(); // or your date as well
        $date = strtotime($this->modified);
        $days = round(($now - $date) / (60 * 60 * 24));
        return $days < 60;
    }

    public function getDefaultImage(string $alias = ''): string
    {
        if (!empty($alias)) {
            $alias = rtrim($alias, '/') . '/';
        }

        $image = '';
        $relpath = Media::getImage('catalog', $this->id);
        if (!empty($relpath)) {
            $image = $alias . $relpath;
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
        $ids = Yii::$app->session->get('HITS_CATALOG_IDS', []);
        if (!in_array($this->id, $ids)) {
            Yii::$app->db->createCommand(
                'INSERT INTO content_stat (content_type, content_id, hits, updated_at)
                 VALUES (:t, :id, 1, NOW())
                 ON DUPLICATE KEY UPDATE hits = hits + 1, updated_at = NOW()',
                [':t' => 'catalog', ':id' => $this->id]
            )->execute();
            $ids[] = $this->id;
            Yii::$app->session->set('HITS_CATALOG_IDS', $ids);
        }
    }

    /**
     * @phpstan-return array<int, array{"number": string, "title": string, "duration": string}>
     */
    public function getTracklistArray(): array
    {
        if (empty($this->tracklist)) {
            return [];
        }
        $tracklist = [];
        $lines = explode("\n", $this->tracklist);
        foreach ($lines as $line) {
            $line = trim($line);

            $match = preg_match("/^([0-9]+)\.\s(.*)\s(\(?[0-9]+\:?[0-9]+\)?)$/", $line, $matches);
            #$match = preg_match('/^([0-9]+\.){1} (.+){1} (\(?[0-9]+:[0-9]+\)?){1}$/U', $line, $matches);
            if ($match > 0) {
                $tracklist[] = [
                    'number' => trim($matches[1]),
                    'title' => trim($matches[2]),
                    'duration' => trim(str_replace(['(', ')'], '', $matches[3])),
                ];
            }

            /*
            $parts = explode("\t", $line);
            if (count($parts) > 1) {
                $parts = array_map('trim', $parts);
                if (preg_match('/^[0-9]+\. .+/', $parts[0], $matches)) {
                    $pos = strpos($parts[0], '.');
                    if ($pos !== false) {
                        $tracklist[] = [
                            'number' => substr($parts[0], 0, $pos),
                            'title' => trim(substr($parts[0], $pos + 1)),
                            'duration' => $parts[1],
                        ];
                    }
                }
            }
            */
        }
        return $tracklist;
    }

    public function getProductNumber(): string
    {
        $numbers = $this->getProductNumbers();
        return $numbers[0] ?? '';
    }

    /**
     * @return string[]
     */
    public function getProductNumbers(): array
    {
        $numbers = [];
        if (!empty($this->ean)) {
            $numbers[] = $this->ean;
        }
        if (!empty($this->isbn)) {
            $numbers[] = $this->isbn;
        }
        if (!empty($this->asin)) {
            $numbers[] = $this->asin;
        }
        if (!empty($this->upc)) {
            $numbers[] = $this->upc;
        }
        return array_unique($numbers);
    }
}
