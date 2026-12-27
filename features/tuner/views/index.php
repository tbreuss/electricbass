<?php

/**
 * @var yii\web\View $this
 */

use app\features\tuner\Widget;

$this->title = 'Online Stimmgerät für E-Bass | Werkzeuge';
$this->params['metaDescription'] = 'Kostenloses Online-Stimmgerät für E-Bass: Bass per Mikrofon stimmen, Note und Abweichung in Cent anzeigen lassen (E-A-D-G).';
$this->params['breadcrumbs'][] = ['label' => 'Werkzeuge', 'url' => ['/lesson/index', 'path' => 'tools']];
$this->params['breadcrumbs'][] = 'Stimmgerät';
?>

<?= Widget::widget(); ?>

<h2 style="margin-top:3em">E-Bass stimmen mit dem Online-Stimmgerät</h2>

<p>Mit diesem Stimmgerät kannst du deinen E-Bass direkt im Browser stimmen. Erlaube den Zugriff auf das Mikrofon, zupfe eine Saite und lies ab, ob der Ton zu tief, zu hoch oder gestimmt ist.</p>

<p>So gehst du am besten vor:</p>

<ol>
<li><strong>Mikrofon freigeben:</strong> Klicke auf „Stimmgerät starten“ und erlaube den Mikrofonzugriff im Browser.</li>
<li><strong>Saite wählen oder frei stimmen:</strong> Wähle die gewünschte Saite (z. B. E, A, D, G) oder spiele einfach eine Saite an – das Stimmgerät erkennt die Note automatisch.</li>
<li><strong>Einzeln zupfen:</strong> Zupfe immer nur eine Saite. Lasse sie frei ausklingen, damit die Tonhöhe sauber erkannt wird.</li>
<li><strong>Anzeige lesen:</strong> Die Anzeige zeigt die erkannte Note, die Frequenz in Hertz und die Abweichung in Cent. Liegt der Zeiger in der Mitte, ist die Saite gestimmt.</li>
<li><strong>Fein nachstimmen:</strong> Ist die Anzeige nach links verschoben, ist der Ton zu tief (Saite etwas anziehen). Ist sie nach rechts verschoben, ist der Ton zu hoch (Saite etwas lockern).</li>
</ol>

<p>Die Standardstimmung für einen 4-saitigen E-Bass ist <strong>E – A – D – G</strong> (von der tiefsten zur höchsten Saite). Für 5-Saiter kannst du zusätzlich die tiefe <strong>H/B</strong>-Saite wählen.</p>

<p><strong>Passend dazu:</strong> <a href="/tools/metronom">Metronom</a> für Timing-Übungen und das <a href="/tools/griffbrett">Griffbrett</a> zum Finden der Noten.</p>
