<?php

namespace app\features\widgets;

use Yii;
use yii\base\Widget;

final class Hits extends Widget
{
    /** @var string[] */
    protected static array $ALLOWED = ['advertisement', 'album', 'blog', 'catalog', 'fingering', 'glossar', 'lesson', 'website', 'video'];
    public string $tableName = '';
    public int $tableId = 0;

    /**
     * @throws \yii\db\Exception
     */
    public function run(): void
    {
        $this->increaseHits();
    }

    protected function isNotAllowed(): bool
    {
        if (in_array($this->tableName, self::$ALLOWED)) {
            return false;
        }
        return true;
    }

    protected function hasSessionEntry(): bool
    {
        $sessionKey = $this->getSessionKey();
        $ids = Yii::$app->session->get($sessionKey, []);
        if (in_array($this->tableId, $ids)) {
            return true;
        }
        return false;
    }

    protected function addSessionEntry(): void
    {
        $sessionKey = $this->getSessionKey();
        $ids = Yii::$app->session->get($sessionKey, []);
        if (!in_array($this->tableId, $ids)) {
            $ids[] = $this->tableId;
            Yii::$app->session->set($sessionKey, $ids);
        }
    }

    protected function getSessionKey(): string
    {
        return sprintf('HITS_%s_IDS', strtoupper($this->tableName));
    }

    /**
     * @throws \yii\db\Exception
     */
    public function increaseHits(): bool
    {
        if (YII_ENV_DEV) {
            return false;
        }

        if ($this->isNotAllowed()) {
            return false;
        }

        if ($this->hasSessionEntry()) {
            return false;
        }

        $sql = 'INSERT INTO content_stat (content_type, content_id, hits, updated_at)
                VALUES (:contentType, :contentId, 1, NOW())
                ON DUPLICATE KEY UPDATE hits = hits + 1, updated_at = NOW()';
        $updated = Yii::$app->db->createCommand($sql, [
            'contentType' => $this->tableName,
            'contentId' => $this->tableId,
        ])->execute();

        $this->addSessionEntry();

        return ($updated > 0);
    }
}
