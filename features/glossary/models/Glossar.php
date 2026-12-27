<?php

namespace app\features\glossary\models;

use app\components\ActiveRecord;
use app\components\traits\WithContentStat;
use Yii;

/**
 * @property int $id
 * @property int $autosort
 * @property string $title
 * @property string $category
 * @property string $content
 * @property string $url
 */
final class Glossar extends ActiveRecord
{
    use WithContentStat;

    /**
     * @return array<string, string>
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'category' => 'Kategorie',
            'title' => 'Titel',
            'url' => 'URL',
            'abstract' => 'Kurztext',
            'content' => 'Langtext',
            'frequency' => 'Häufigkeit',
        ];
    }

    /**
     * @phpstan-return array<int, array>
     */
    public function rules(): array
    {
        return [
            ['category', 'filter', 'filter' => 'trim'],
            ['title', 'required'],
            ['url', 'required'],
            ['abstract', 'required'],
            ['content', 'required'],
        ];
    }

    /**
     * @return Glossar[]
     */
    public static function findAllByCategory(?string $category = null): array
    {
        $query = self::find()
            ->where(['deleted' => 0, 'hidden' => 0])
            ->orderBy('autosort');

        if (!empty($category)) {
            $resolvedCategory = self::categoryFromSlug($category);
            if ($resolvedCategory === null) {
                return [];
            }
            $query->andWhere(['category' => $resolvedCategory]);
        }

        return $query->all();
    }

    /**
     * @param int|string $id
     */
    public static function findOneOrNull($id): ?Glossar
    {
        $glossar = Glossar::find()->where(['deleted' => 0, 'hidden' => 0, 'url' => $id])->one();
        if ($glossar) {
            return $glossar;
        }
        $glossar = Glossar::find()->where(['deleted' => 0, 'hidden' => 0, 'id' => $id])->one();
        if ($glossar) {
            return $glossar;
        }
        return null;
    }

    public function findNextOneOrNull(): ?Glossar
    {
        $condition = 'autosort>:autosort AND deleted=0 AND hidden=0';
        $params = [':autosort' => $this->autosort];
        return self::find()->where($condition, $params)->orderBy('autosort ASC')->one();
    }

    public function findPreviousOneOrNull(): ?Glossar
    {
        $condition = 'autosort<:autosort AND deleted=0 AND hidden=0';
        $params = [':autosort' => $this->autosort];
        return self::find()->where($condition, $params)->orderBy('autosort DESC')->one();
    }

    /**
     * @phpstan-return array<int, array<string, string>>
     * @throws \yii\db\Exception
     */
    public static function queryAllCategories(): array
    {
        $command = Yii::$app->db->createCommand('SELECT DISTINCT category FROM glossar WHERE deleted=0 AND hidden=0 ORDER BY category');
        $categories = $command->queryAll();
        foreach ($categories as &$item) {
            $item['urlSegment'] = self::categoryToSlug((string)$item['category']);
        }
        unset($item);
        return $categories;
    }

    public static function categoryToSlug(string $category): string
    {
        $slug = mb_strtolower(trim($category), 'UTF-8');
        return strtr($slug, [
            'ä' => 'ae',
            'ö' => 'oe',
            'ü' => 'ue',
            'ß' => 'ss',
        ]);
    }

    public static function categoryFromSlug(string $slug): ?string
    {
        $normalizedSlug = self::categoryToSlug($slug);
        foreach (self::queryAllCategories() as $item) {
            if ($item['urlSegment'] === $normalizedSlug) {
                return (string)$item['category'];
            }
        }
        return null;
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
        $ids = Yii::$app->session->get('HITS_GLOSSAR_IDS', []);
        if (!in_array($this->id, $ids)) {
            Yii::$app->db->createCommand(
                'INSERT INTO content_stat (content_type, content_id, hits, updated_at)
                 VALUES (:t, :id, 1, NOW())
                 ON DUPLICATE KEY UPDATE hits = hits + 1, updated_at = NOW()',
                [':t' => 'glossar', ':id' => $this->id]
            )->execute();
            $ids[] = $this->id;
            Yii::$app->session->set('HITS_GLOSSAR_IDS', $ids);
        }
    }
}
