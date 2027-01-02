<?php

/**
 * @var yii\web\View $this
 */

use app\features\metronome\Widget;

$this->title = 'Online Metronom | Werkzeuge';
$this->params['metaDescription'] = 'Kostenloses Online-Metronom für E-Bass: Tempo, Takt, Unterteilungen und Betonungen einstellen und Timing gezielt üben.';
$this->params['breadcrumbs'][] = ['label' => 'Werkzeuge', 'url' => ['/lesson/index', 'path' => 'tools']];
$this->params['breadcrumbs'][] = 'Metronom';
?>

<?= Widget::widget(); ?>

<h2 style="margin-top:3em">Metronom zum Üben verwenden</h2>

<p>Mit diesem Metronom kannst du dein Timing, dein Rhythmusgefühl und deine rhythmische Genauigkeit beim Bassspielen trainieren. Stelle das Tempo ein, starte das Metronom und spiele im Takt mit.</p>

<p>So gehst du am besten vor:</p>

<ol>
<li><strong>Tempo wählen:</strong> Stelle die gewünschte Geschwindigkeit in BPM ein. Starte lieber langsam und erhöhe das Tempo, wenn du sicher spielst.</li>
<li><strong>Einfach beginnen:</strong> Übe zuerst einfache Viertel- oder Achtelnoten und triff jeden Klick sauber.</li>
<li><strong>Schwierige Stellen üben:</strong> Spiele kurze Passagen wiederholt mit Metronom, bis sie im Tempo sitzen.</li>
<li><strong>Taktarten variieren:</strong> Übe nicht nur im 4/4-Takt, sondern auch andere Taktarten und Betonungen.</li>
<li><strong>Kontrolliert steigern:</strong> Erhöhe das Tempo in kleinen Schritten, ohne ungenau zu werden.</li>
</ol>

<p>Das Metronom ist ein Übungshilfe: Nutze es regelmässig, aber achte daneben auch auf dein eigenes musikalisches Gefühl und Timing.</p>

<p><strong>Passend dazu:</strong> <a href="/tools/stimmgeraet">Stimmgerät</a> zum Stimmen deines Basses und das <a href="/tools/griffbrett">Griffbrett</a> zum Finden der Noten.</p>
