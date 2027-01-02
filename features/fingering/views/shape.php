<?php

/**
 * @var array $points
 * @var int $spaces
 * @var int $rows
 * @var int $cellW
 * @var int $cellH
 * @var string $marginBottom
 */

use app\helpers\Html;

$padX = 18;
$padY = 18;
$rowSpan = max(1, $rows - 1);
$width = $padX * 2 + $spaces * $cellW;
$height = $padY * 2 + $rowSpan * $cellH;
$yOffset = ($rows === 1) ? ($cellH / 2) : 0;
?>
<svg class="fingering-shape" viewBox="0 0 <?= $width ?> <?= $height ?>" xmlns="http://www.w3.org/2000/svg" width="100%" style="max-width: <?= max(220, $width) ?>px; background-color:#f9f9f9; margin-bottom: <?= Html::encode($marginBottom) ?>;">
    <?php for ($c = 0; $c <= $spaces; $c++): ?>
        <?php $x = $padX + $c * $cellW; ?>
        <line x1="<?= $x ?>" y1="<?= $padY ?>" x2="<?= $x ?>" y2="<?= $height - $padY ?>" stroke="#d0d0d0" stroke-width="2" />
    <?php endfor; ?>
    <?php for ($r = 0; $r < $rows; $r++): ?>
        <?php $y = $padY + $yOffset + $r * $cellH; ?>
        <line x1="<?= $padX ?>" y1="<?= $y ?>" x2="<?= $width - $padX ?>" y2="<?= $y ?>" stroke="#d0d0d0" stroke-width="2" />
    <?php endfor; ?>
    <?php foreach ($points as $point): ?>
        <?php $cx = $padX + $point['col'] * $cellW + ($cellW / 2); ?>
        <?php $cy = $padY + $yOffset + $point['row'] * $cellH; ?>
        <?php $fill = $point['root'] ? '#111111' : '#333333'; ?>
        <?php if ($point['root']): ?>
            <rect x="<?= $cx - 12 ?>" y="<?= $cy - 12 ?>" width="24" height="24" rx="6" fill="<?= $fill ?>" />
        <?php else: ?>
            <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="12" fill="<?= $fill ?>" />
        <?php endif; ?>
        <?php if ($point['finger'] !== ''): ?>
            <text x="<?= $cx ?>" y="<?= $cy + 1 ?>" font-size="16" font-weight="700" dominant-baseline="middle" text-anchor="middle" fill="#ffffff"><?= Html::encode($point['finger']) ?></text>
        <?php endif; ?>
    <?php endforeach; ?>
</svg>
