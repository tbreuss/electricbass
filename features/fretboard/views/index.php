<?php

/**
 * @var yii\web\View $this
 */

use app\features\fretboard\Widget;

$this->title = 'Interaktives Griffbrett für E-Bass | Werkzeuge';
$this->params['metaDescription'] = 'Interaktives Bass-Griffbrett: Noten auf dem E-Bass finden, Positionen markieren und Saiten/Bünde bis 24 Bünde lernen.';
$this->params['breadcrumbs'][] = ['label' => 'Werkzeuge', 'url' => ['/lesson/index', 'path' => 'tools']];
$this->params['breadcrumbs'][] = 'Griffbrett';
?>

<?= Widget::widget(); ?>

<h2 style="margin-top:3em">Noten auf dem Bass-Griffbrett finden</h2>

<p>Mit dem interaktiven Griffbrett siehst du, wo welche Noten auf dem E-Bass liegen. Wähle eine Note aus, um alle Positionen auf dem Griffbrett zu markieren – oder klicke auf einen Bund, um die Note an dieser Position zu sehen.</p>

<p>So nutzt du das Griffbrett:</p>

<ol>
<li><strong>Note wählen:</strong> Klicke oben auf eine Note (z. B. C, F#, A). Alle passenden Positionen auf dem Griffbrett werden markiert.</li>
<li><strong>Position erkunden:</strong> Klicke auf einen beliebigen Punkt im Griffbrett. Die Anzeige zeigt dir die Note, Saite und Bundnummer.</li>
<li><strong>Bünde umschalten:</strong> Wähle die Bundanzahl passend zu deinem Bass (z. B. 20, 21, 22 oder 24).</li>
<li><strong>Stimmung wählen:</strong> Standard ist die 4-saitige Bass-Stimmung (E–A–D–G). Optional kannst du 5- oder 6-saitige Stimmungen wählen.</li>
</ol>

<p>Das Werkzeug eignet sich zum Lernen der Griffbrett-Noten, zum Finden von Oktavlagen und als Ergänzung zu den <a href="/tools/fingersaetze">Fingersätzen</a>.</p>

<p><strong>Passend dazu:</strong> <a href="/tools/stimmgeraet">Stimmgerät</a> zum Stimmen deines Basses und das <a href="/tools/metronom">Metronom</a> für Timing-Übungen.</p>
