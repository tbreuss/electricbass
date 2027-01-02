<?php

/**
 * @var yii\web\View $this
 */

use app\features\ampSimulator\Widget;

$this->title = 'Amp-Simulator für E-Bass | Werkzeuge';
$this->params['metaDescription'] = 'Bass-Amp-Simulator im Browser: 3-Band-EQ, parametrischer EQ und Overdrive ausprobieren, Stil-Presets hören – mit Demo-Loop oder eigenem Bass über Audio-Interface.';
$this->params['breadcrumbs'][] = ['label' => 'Werkzeuge', 'url' => ['/lesson/index', 'path' => 'tools']];
$this->params['breadcrumbs'][] = 'Amp-Simulator';
?>

<?= Widget::widget(); ?>

<h2 style="margin-top:3em">Wie funktioniert der Amp-Simulator?</h2>

<p>Mit diesem Tool kannst du hören, wie sich verschiedene EQ-Einstellungen und Overdrive auf deinen Bass-Sound auswirken. Wähle entweder den eingebauten <strong>Demo-Loop</strong> oder schliesse deinen Bass über ein <strong>Audio-Interface</strong> an und spiele live dazu.</p>

<p>So gehst du am besten vor:</p>

<ol>
<li><strong>Quelle wählen:</strong> Starte mit dem Demo-Loop, um die Effekte sofort zu hören. Oder wähle „Mikrofon/Interface“, erlaube den Zugriff und nutze Kopfhörer.</li>
<li><strong>Preset wählen:</strong> Klicke ein Stil-Preset an (z. B. Slap, Rock, Motown) und höre den Unterschied.</li>
<li><strong>Module vergleichen:</strong> Schalte einzelne Module per Bypass an/aus. So hörst du gezielt, was der 3-Band-EQ, der parametrische EQ oder der Overdrive verändert.</li>
<li><strong>Selbst drehen:</strong> Verändere die Regler und finde heraus, welche Frequenzen deinen Sound prägen.</li>
</ol>

<p><strong>Hinweis:</strong> Das ist ein Lern-Tool zum Hören und Vergleichen – kein Ersatz für einen echten Verstärker. Für Live-Eingang am besten ein Audio-Interface und Kopfhörer verwenden (wegen Latenz und Rückkopplung).</p>

<p><strong>Passend dazu:</strong> <a href="/tools/stimmgeraet">Stimmgerät</a> zum Stimmen vor dem Spielen und das <a href="/tools/metronom">Metronom</a> für Timing-Übungen.</p>

<p class="text-muted" style="margin-top:2em;font-size:0.9em;">Demo-Loop: Bass-Samples aus dem <a href="https://github.com/gleitz/midi-js-soundfonts" target="_blank" rel="noopener">midi-js-soundfonts</a>-Projekt (FluidR3_GM, <a href="https://creativecommons.org/licenses/by/3.0/" target="_blank" rel="noopener">CC BY 3.0</a>).</p>
