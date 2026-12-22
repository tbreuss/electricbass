<?php

namespace app\features\widgets;

use app\helpers\Url;
use yii\base\Widget;

final class Banner extends Widget
{
    /** @var array<int, array{url: string, img: string, alt: string}> */
    private const ITEMS = [
        0 => [
            'url' => 'https://www.amazon.de/music/unlimited?tag=electricbas03-21&linkCode=ur1',
            'img' => '@app/features/widgets/images/amazon_music_300x250.jpg',
            'alt' => 'Amazon Music Unlimited: Musik unbegrenzt und ohne Werbung',
        ],
        1 => [
            'url' => 'https://www.amazon.de/ftu/plans/ANNUAL?tag=electricbas03-21&linkCode=ur1&ref_=akp_de_com_oth_acq_pd_dolo_abp',
            'img' => '@app/features/widgets/images/amazon_kids_300x250.jpg',
            'alt' => 'Amazon Kids: Lernen, spielen, kreativ sein',
        ],
        2 => [
            'url' => 'https://www.amazon.de/?tag=electricbas03-21&linkCode=ur1',
            'img' => '@app/features/widgets/images/amazon_evergreen_300x250.jpg',
            'alt' => 'Amazon Angebote entdecken',
        ],
        3 => [
            'url' => 'https://www.amazon.de/dp/B00NTQ6K7E?tag=electricbas03-21&linkCode=ur1',
            'img' => '@app/features/widgets/images/amazon_audible_300x250.jpg',
            'alt' => 'Entdecken Sie Audible Originals und exklusive Geschichten',
        ],
        4 => [
            'url' => 'https://www.amazon.de/gp/video/primesignup?tag=electricbas03-21&linkCode=ur1',
            'img' => '@app/features/widgets/images/amazon_prime_300x250.gif',
            'alt' => 'Amazon prime: Unbegrenzter Film- und Seriengenuss',
        ],
        5 => [
            'url' => 'https://www.amazon.de/gp/video/offers/?tag=electricbas03-21&linkCode=ur1&benefitId=starzplay',
            'img' => '@app/features/widgets/images/amazon_prime_video_300x250.jpg',
            'alt' => 'Amazon prime video: Onlinevideothek und Video-on-Demand-Angebot',
        ],
    ];

    public static function urlById(int $id): ?string
    {
        return self::ITEMS[$id]['url'] ?? null;
    }

    public function run(): string
    {
        $id = array_rand(self::ITEMS);
        $item = self::ITEMS[$id];

        $imgPath = \Yii::getAlias($item['img']);
        if ($imgPath === false) {
            return '';
        }

        $imgContent = file_get_contents($imgPath);
        if ($imgContent === false) {
            return '';
        }

        $imgType = pathinfo($imgPath, PATHINFO_EXTENSION);
        return $this->render('banner', [
            'url' => Url::to(['/affiliate/index', 'type' => 'banner', 'id' => $id, 'placement' => 'banner']),
            'imgAlt' => $item['alt'],
            'imgContent' => $imgContent,
            'imgType' => $imgType,
        ]);
    }
}
