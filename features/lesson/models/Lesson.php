<?php

namespace app\features\lesson\models;

use app\components\ActiveRecord;
use app\components\traits\WithContentStat;
use app\components\traits\SimilarModelsByTags;
use app\components\traits\WithChanges;
use Yii;

/**
 * @property int $id
 * @property string $title
 * @property string $abstract
 * @property string $url
 * @property string $menuTitle
 * @property int $tableOfContents
 * @property int $headingPermalink
 * @property int $deleted
 */
final class Lesson extends ActiveRecord
{
    use SimilarModelsByTags;
    use WithContentStat;
    use WithChanges;

    public const PREVIEW_SESSION_KEY = 'LESSON_PREVIEW';

    /**
     * Setzt/loescht den Preview-Modus in der Session, wenn der
     * `preview`-Parameter angegeben ist (?preview=1 / ?preview),
     * und gibt zurueck, ob der Preview-Modus aktiv ist.
     * Mit ?preview=0 wird er beendet.
     */
    public static function applyPreviewParam(?string $preview): bool
    {
        if ($preview !== null) {
            $enabled = !in_array(strtolower($preview), ['0', 'false', 'off'], true);
            if ($enabled) {
                Yii::$app->session->set(self::PREVIEW_SESSION_KEY, true);
            } else {
                Yii::$app->session->remove(self::PREVIEW_SESSION_KEY);
            }
            return $enabled;
        }
        return self::isPreview();
    }

    public static function isPreview(): bool
    {
        return (bool) Yii::$app->session->get(self::PREVIEW_SESSION_KEY, false);
    }

    public static function findByUrl(string $url): ?self
    {
        return self::find()
            ->alias('t')
            ->select(['t.*', 'ratingAvg' => 'COALESCE(cs.rating_avg, 0)', 'ratings' => 'COALESCE(cs.rating_count, 0)', 'comments' => 'COALESCE(cs.comment_count, 0)', 'hits' => 'COALESCE(cs.hits, 0)'])
            ->leftJoin('content_stat cs', "cs.content_type = 'lesson' AND cs.content_id = t.id")
            ->where(['t.url' => $url])
            ->one();
    }

    /**
     * @return Lesson[]
     */
    public static function findAllChildren(string $path = '', bool $preview = false): array
    {
        if (!empty($path)) {
            $path .= '/';
        }
        if ($path !== '' && preg_match('/[^a-z0-9_\/-]/', $path)) {
            return [];
        }

        $query = self::find()
            ->select('id, title, abstract, url, tags')
            ->andWhere(new \yii\db\Expression('url REGEXP :pattern', [':pattern' => '^' . $path . '[a-z0-9_-]+$']))
            ->orderBy('autosort ASC');

        if (!$preview) {
            $query->andWhere(['deleted' => 0]);
        }

        return $query->all();
    }

    /**
     * @return Lesson[]
     */
    public static function findParents(string $path, bool $preview = false): array
    {
        $parts = array_filter(explode('/', $path));

        $segment = '/';
        $delim = '';
        $segments = [];
        foreach ($parts as $part) {
            $segment .= $delim . $part;
            $segments[] = $segment;
            $delim = '/';
        }

        if (empty($segments)) {
            return [];
        }

        $query = self::find()
            ->select('id, title, navtitle, url')
            ->where(['in', 'url', $segments]);

        if (!$preview) {
            $query->andWhere(['deleted' => 0]);
        }

        return $query->all();
    }

    /**
     * @return Lesson[]
     */
    public static function findLatest(int $id, int $limit = 10): array
    {
        return self::find()
            ->where(['deleted' => 0])
            ->andWhere(['<>', 'id', $id])
            ->orderBy('modified DESC')
            ->limit($limit)
            ->all();
    }

    public function getDefaultImage(string $alias = ''): string
    {
        return '';
    }

    public function hasDefaultImage(): bool
    {
        return false;
    }

    public function increaseHits(): void
    {
        if (YII_ENV_DEV) {
            return;
        }

        // IDs in Session speichern
        $ids = Yii::$app->session->get('HITS_LESSON_IDS', []);
        if (!in_array($this->id, $ids)) {
            Yii::$app->db->createCommand(
                'INSERT INTO content_stat (content_type, content_id, hits, updated_at)
                 VALUES (:t, :id, 1, NOW())
                 ON DUPLICATE KEY UPDATE hits = hits + 1, updated_at = NOW()',
                [':t' => 'lesson', ':id' => $this->id]
            )->execute();
            $ids[] = $this->id;
            Yii::$app->session->set('HITS_LESSON_IDS', $ids);
        }
    }

    public function getMenuTitle(): string
    {
        return empty($this->navtitle) ? $this->title : $this->navtitle;
    }
}
