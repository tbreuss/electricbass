<?php

namespace app\features\affiliate;

use app\features\album\models\Album;
use app\features\catalog\models\Catalog;
use app\features\widgets\Banner;
use app\helpers\Url;
use Yii;
use yii\web\GoneHttpException;
use yii\web\Response;

final class Controller extends \yii\web\Controller
{
    /**
     * @var array<string, class-string> model classes resolvable by ASIN
     */
    private const TARGETS = [
        'catalog' => Catalog::class,
        'album' => Album::class,
    ];

    public function actionIndex(string $type, int $id, string $placement = ''): Response
    {
        $target = $this->resolveTarget($type, $id);

        if ($target === null) {
            throw new GoneHttpException();
        }

        $this->countClick($target['affiliate'], $type, $id, $placement);

        return $this->redirect($target['url'], 302);
    }

    /**
     * @return array{affiliate: string, url: string}|null
     */
    private function resolveTarget(string $type, int $id): ?array
    {
        if ($type === 'banner') {
            $url = Banner::urlById($id);
            return $url === null ? null : ['affiliate' => 'amazon', 'url' => $url];
        }

        if (!isset(self::TARGETS[$type])) {
            return null;
        }

        $model = self::TARGETS[$type]::findOne(['id' => $id, 'deleted' => 0]);

        if ($model === null || empty($model->asin)) {
            return null;
        }

        return ['affiliate' => 'amazon', 'url' => Url::toAmazonProduct($model->asin)];
    }

    private function countClick(string $affiliate, string $type, int $id, string $placement): void
    {
        if ($this->shouldSkipCounting()) {
            return;
        }

        try {
            Yii::$app->db->createCommand(
                'INSERT INTO affiliate_click (affiliate, type, ref_id, placement, clicks, last_click)
                 VALUES (:affiliate, :type, :refId, :placement, 1, NOW())
                 ON DUPLICATE KEY UPDATE clicks = clicks + 1, last_click = NOW()',
                ['affiliate' => $affiliate, 'type' => $type, 'refId' => $id, 'placement' => $placement]
            )->execute();
        } catch (\Throwable $e) {
            // counting must never break the affiliate link
            Yii::warning($e->getMessage(), __METHOD__);
        }
    }

    private function shouldSkipCounting(): bool
    {
        if (YII_ENV_DEV) {
            return true;
        }

        $request = Yii::$app->request;
        $userAgent = (string)$request->userAgent;

        if (preg_match('/bot|crawl|spider|slurp|preview|headless|curl|wget|python|go-http|java\/|facebookexternalhit|feedly|embedly|iframely|pinterest|whatsapp|telegram/i', $userAgent)) {
            return true;
        }

        // a real click comes from one of our pages (referrer) and usually carries a session cookie;
        // a crawler that just follows links has neither
        $hasSession = isset($_COOKIE[session_name()]);
        $referrerHost = parse_url((string)$request->referrer, PHP_URL_HOST);

        return !$hasSession && $referrerHost !== $request->hostName;
    }
}
