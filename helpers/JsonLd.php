<?php

namespace app\helpers;

final class JsonLd
{
    /**
     * @param array<string, mixed> $data
     */
    public static function script(array $data): string
    {
        return '<script type="application/ld+json">'
            . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
            . '</script>';
    }
}
