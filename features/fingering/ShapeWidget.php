<?php

namespace app\features\fingering;

final class ShapeWidget extends \yii\base\Widget
{
    public string $fingering = '';
    public int $minCols = 4;
    public int $cellW = 44;
    public int $cellH = 34;
    public string $marginBottom = '1.5rem';

    public function run(): string
    {
        $tokens = preg_split('/\s+/', trim($this->fingering));
        if (empty($this->fingering) || $tokens === false) {
            return '';
        }

        $minFret = null;
        $minString = null;
        $maxString = null;
        foreach ($tokens as $token) {
            $parts = explode('-', $token);
            $tab = $parts[0] ?? '';
            if (strpos($tab, '/') === false) {
                continue;
            }
            [$fret, $stringNum] = explode('/', $tab);
            if (!is_numeric($fret) || !is_numeric($stringNum)) {
                continue;
            }
            $fret = (int)$fret;
            $stringNum = (int)$stringNum;
            $minString = $minString === null ? $stringNum : min($minString, $stringNum);
            $maxString = $maxString === null ? $stringNum : max($maxString, $stringNum);
            if ($fret > 0) {
                $minFret = $minFret === null ? $fret : min($minFret, $fret);
            }
        }

        $stringSliceStart = $minString !== null ? max(1, $minString) : 1;
        $stringSliceEnd = $maxString !== null ? min(6, $maxString) : 4;

        $shift = $minFret !== null ? (2 - $minFret) : 0; // left padding of 1 fret
        $points = [];
        $relativeMax = 1;
        foreach ($tokens as $token) {
            $parts = explode('-', $token);
            $tab = $parts[0] ?? '';
            $finger = $parts[1] ?? '';
            if (strpos($tab, '/') === false) {
                continue;
            }
            [$fret, $stringNum] = explode('/', $tab);
            if (!is_numeric($fret) || !is_numeric($stringNum)) {
                continue;
            }
            $newFret = ((int)$fret === 0) ? 1 : ((int)$fret + $shift);
            if ($newFret < 1) {
                $newFret = 1;
            }
            $relativeMax = max($relativeMax, $newFret);
            $mappedRow = (int)$stringNum - $stringSliceStart; // 0-based
            $points[] = [
                'col' => $newFret - 1,
                'row' => $mappedRow,
                'finger' => $finger,
                'root' => count($points) === 0,
            ];
        }

        $spaces = max($this->minCols, $relativeMax + 1);
        $rows = max(1, $stringSliceEnd - $stringSliceStart + 1);

        return $this->render('shape', [
            'points' => $points,
            'spaces' => $spaces,
            'rows' => $rows,
            'cellW' => $this->cellW,
            'cellH' => $this->cellH,
            'marginBottom' => $this->marginBottom,
        ]);
    }
}
