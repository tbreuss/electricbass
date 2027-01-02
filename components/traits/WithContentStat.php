<?php

namespace app\components\traits;

use Yii;

trait WithContentStat
{
    protected int $statComments = 0;
    protected int $statRatings = 0;
    protected float $statRatingAvg = 0.0;
    protected int $statHits = 0;
    private bool $statsLoaded = false;

    public function getComments(): int
    {
        $this->ensureStatsLoaded();
        return $this->statComments;
    }

    public function getRatings(): int
    {
        $this->ensureStatsLoaded();
        return $this->statRatings;
    }

    public function getRatingAvg(): float
    {
        $this->ensureStatsLoaded();
        return $this->statRatingAvg;
    }

    public function getHits(): int
    {
        $this->ensureStatsLoaded();
        return $this->statHits;
    }

    public function setComments($value): void
    {
        $this->statComments = (int)$value;
        $this->statsLoaded = true;
    }

    public function setRatings($value): void
    {
        $this->statRatings = (int)$value;
        $this->statsLoaded = true;
    }

    public function setRatingAvg($value): void
    {
        $this->statRatingAvg = (float)$value;
        $this->statsLoaded = true;
    }

    public function setHits($value): void
    {
        $this->statHits = (int)$value;
        $this->statsLoaded = true;
    }

    public function populateStats(array $row): void
    {
        $this->statComments = (int)($row['comments'] ?? $row['comment_count'] ?? 0);
        $this->statRatings = (int)($row['ratings'] ?? $row['rating_count'] ?? 0);
        $this->statRatingAvg = (float)($row['ratingAvg'] ?? $row['rating_avg'] ?? 0);
        $this->statHits = (int)($row['hits'] ?? 0);
        $this->statsLoaded = true;
    }

    protected function ensureStatsLoaded(): void
    {
        if ($this->statsLoaded) {
            return;
        }
        $this->statsLoaded = true;
        if (empty($this->id)) {
            return;
        }
        try {
            $row = Yii::$app->db->createCommand(
                'SELECT comment_count, rating_count, rating_avg, hits FROM content_stat WHERE content_type = :t AND content_id = :id',
                [':t' => static::statContentType(), ':id' => $this->id]
            )->queryOne();
        } catch (\Throwable) {
            $row = false;
        }
        if (is_array($row)) {
            $this->populateStats($row);
        }
    }

    protected static function statContentType(): string
    {
        return trim(static::tableName(), '{}%');
    }
}
