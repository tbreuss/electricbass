<?php

namespace app\components;

use Yii;

final class SpamProtection
{
    public const MIN_SECONDS = 3;
    public const MAX_SECONDS = 86400;
    public const MAX_NUMBER = 100000;

    public static function hmacKey(): string
    {
        $key = (string)(Yii::$app->params['altchaHmacKey'] ?? '');
        if ($key === '') {
            $key = (string)Yii::$app->request->cookieValidationKey;
        }
        return $key;
    }

    /**
     * @return array{algorithm:string,challenge:string,maxnumber:int,salt:string,signature:string}
     */
    public static function createChallenge(int $maxNumber = self::MAX_NUMBER): array
    {
        $salt = bin2hex(random_bytes(12)) . '?expires=' . (time() + 600);
        $number = random_int(0, $maxNumber);
        $challenge = hash('sha256', $salt . (string)$number);
        $signature = hash_hmac('sha256', $challenge, self::hmacKey());

        return [
            'algorithm' => 'SHA-256',
            'challenge' => $challenge,
            'maxnumber' => $maxNumber,
            'salt' => $salt,
            'signature' => $signature,
        ];
    }

    public static function verifySolution(string $payload): bool
    {
        $json = base64_decode($payload, true);
        if ($json === false || $json === '') {
            return false;
        }

        $data = json_decode($json, true);
        if (!is_array($data)) {
            return false;
        }

        foreach (['algorithm', 'challenge', 'number', 'salt', 'signature'] as $key) {
            if (!array_key_exists($key, $data)) {
                return false;
            }
        }

        if ((string)$data['algorithm'] !== 'SHA-256') {
            return false;
        }

        $salt = (string)$data['salt'];
        $challenge = (string)$data['challenge'];
        $signature = (string)$data['signature'];
        $number = (string)$data['number'];

        $expectedSignature = hash_hmac('sha256', $challenge, self::hmacKey());
        if (!hash_equals($expectedSignature, $signature)) {
            return false;
        }

        $expectedChallenge = hash('sha256', $salt . $number);
        if (!hash_equals($expectedChallenge, $challenge)) {
            return false;
        }

        $query = explode('?', $salt, 2)[1] ?? '';
        parse_str($query, $params);
        $expires = isset($params['expires']) ? (int)$params['expires'] : 0;
        if ($expires > 0 && $expires < time()) {
            return false;
        }

        $ttl = $expires > 0 ? max(0, $expires - time()) : 600;
        if ($ttl === 0 || !Yii::$app->cache->add('altcha:' . $challenge, 1, $ttl)) {
            return false;
        }

        return true;
    }

    public static function verifyHoneypot(?string $value): bool
    {
        return trim((string)$value) === '';
    }

    public static function verifyTime(?string $timestamp, int $minSeconds = self::MIN_SECONDS, int $maxSeconds = self::MAX_SECONDS): bool
    {
        $ts = (int)$timestamp;
        if ($ts <= 0) {
            return false;
        }
        $age = time() - $ts;
        return $age >= $minSeconds && $age <= $maxSeconds;
    }
}
