<?php

/**
 * @var yii\web\View $this
 */

use app\features\widgets\CanonicalLink;

$this->title = 'Datenschutz | Electricbass.ch';
$this->params['pageTitle'] = 'Datenschutz';
$this->params['metaDescription'] = 'Informationen zum Umgang mit Daten auf electricbass.ch: Hosting, Cookies, Google Analytics und Amazon-Partnerlinks.';
CanonicalLink::widget();
?>

<div class="content">

    <h1>Datenschutz</h1>

    <p>
        Diese Seite informiert dich darüber, welche Daten beim Besuch von electricbass.ch
        bearbeitet werden. Verantwortlich für die Datenbearbeitung ist der Betreiber der
        Website (Kontaktangaben im <a href="/impressum">Impressum</a>).
    </p>

    <h3>Hosting und Server-Logs</h3>
    <p>
        Beim Aufruf der Website erfasst der Hosting-Server technisch notwendige Daten
        (IP-Adresse, Datum und Uhrzeit, aufgerufene Seite, Referrer, Browser-Kennung).
        Diese Protokolle dienen dem sicheren Betrieb der Website und werden nicht mit
        anderen Datenquellen zusammengeführt.
    </p>

    <h3>Cookies</h3>
    <p>
        Wir setzen ausschliesslich technisch notwendige Cookies ein
        (Session-Kennung und CSRF-Schutz-Token). Sie dienen der Funktionsfähigkeit
        der Website – etwa für Formulare und Kommentare – und werden nicht zur
        Analyse deines Verhaltens verwendet. Es findet kein Web-Tracking statt.
    </p>

    <h3>Eingebettete Medien</h3>
    <p>
        Auf einigen Seiten betten wir Videos und Musik-Player von Drittanbietern ein.
        Wir haben sie so eingebaut, dass möglichst keine Daten übertragen werden, bevor
        du etwas abspielst:
    </p>
    <ul>
        <li><strong>YouTube:</strong> Einbettung über die datenschutzfreundliche Domain <code>youtube-nocookie.com</code> – es werden keine Cookies gesetzt, bis du ein Video startest.</li>
        <li><strong>Vimeo:</strong> Einbettung mit der Option «Do Not Track» (<code>dnt=1</code>).</li>
        <li><strong>Spotify, Soundcloud und Bandcamp:</strong> Der Player wird erst geladen, wenn du ihn aktiv anklickst.</li>
    </ul>
    <p>
        Sobald du einen Player startest, gelten die Datenschutzbestimmungen des jeweiligen
        Anbieters (u. a. Google/YouTube, Vimeo, Spotify, SoundCloud, Bandcamp).
    </p>
    <p>
        Deine Zustimmung zu einem Player wird lokal in deinem Browser gespeichert
        (localStorage, Schlüssel <code>embed-consent-…</code>), damit du auf weiteren Seiten
        nicht erneut gefragt wirst. Du kannst sie jederzeit widerrufen, indem du die
        Website-Daten in deinem Browser löschst.
    </p>

    <h3>Amazon-Partnerprogramm</h3>
    <p>
        electricbass.ch nimmt am Amazon-Partnerprogramm teil. Auf Katalog- und Albumseiten
        finden sich Links zu Produkten bei Amazon. Solange du nicht klickst, werden keine
        Daten an Amazon übertragen – durch den Besuch dieser Seiten entstehen dir keine
        Nachteile. Erst nach dem Klick auf einen solchen Link gelten die
        Datenschutzbestimmungen von Amazon.
    </p>

    <h3>Kontaktformular und Kommentare</h3>
    <p>
        Wenn du uns über das <a href="/kontakt">Kontaktformular</a> schreibst oder Kommentare
        veröffentlichst, werden die von dir angegebenen Daten (Name, E-Mail, Nachricht) zur
        Bearbeitung deiner Anfrage gespeichert. Eine Weitergabe an Dritte ausserhalb der
        genannten Dienste erfolgt nicht.
    </p>

    <h3>Deine Rechte</h3>
    <p>
        Im Rahmen des schweizerischen Datenschutzgesetzes und – soweit anwendbar – der
        DSGVO hast du das Recht auf Auskunft, Berichtigung, Löschung und Einschränkung
        der Bearbeitung deiner Daten sowie das Recht, eine erteilte Einwilligung zu
        widerrufen. Wende dich dazu an die im <a href="/impressum">Impressum</a> genannte
        Adresse.
    </p>

</div>
