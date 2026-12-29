<?php
/**
 * @var yii\web\View $this
 * @var array<int, array{label:string,url:string}> $soundfonts
 */
$soundfonts = $soundfonts ?? [];
?>
<?php $this->title = 'AlphaTab Sound Test | ' ?>
<?php $this->registerMetaTag(['name' => 'robots', 'content' => 'noindex']) ?>
<?php app\features\alphaTab\Asset::register($this) ?>

<style>
  body { font-family: system-ui, -apple-system, sans-serif; margin: 16px; color: #222; }
  h1 { font-size: 20px; margin: 0 0 8px; }
  p { margin: 0 0 16px; color: #555; max-width: 70ch; }
  .controls { display: flex; flex-wrap: wrap; gap: 12px 20px; align-items: end; margin: 16px 0; padding: 12px; background: #f6f6f6; border-radius: 8px; }
  .controls label { display: flex; flex-direction: column; gap: 4px; font-size: 13px; font-weight: 600; }
  .controls select, .controls button, .controls input { font: inherit; font-weight: 400; padding: 6px 8px; }
  .controls button { cursor: pointer; }
  .row { display: flex; gap: 8px; align-items: center; }
  #status { font-size: 13px; color: #666; margin: 8px 0; min-height: 1.2em; }
  #alphaTabSoundTest { border: 1px solid #ddd; border-radius: 6px; padding: 8px; min-height: 120px; }
  .hint { font-size: 12px; color: #666; margin-top: 12px; max-width: 70ch; }
</style>

<h1>AlphaTab Sound-Test</h1>
<p>Einfacher Groove (Bass + Drums) zum Vergleichen von Sounds. Ändere Instrument/Drum-Kit und drücke Play.</p>

<div class="controls">
  <label>Bass-Sound (MIDI-Programm)
    <select id="bassProgram">
      <option value="32">32 – Acoustic Bass</option>
      <option value="33" selected>33 – Electric Bass (Finger)</option>
      <option value="34">34 – Electric Bass (Pick)</option>
      <option value="35">35 – Fretless Bass</option>
      <option value="36">36 – Slap Bass 1</option>
      <option value="37">37 – Slap Bass 2</option>
      <option value="38">38 – Synth Bass 1</option>
      <option value="39">39 – Synth Bass 2</option>
      <option value="43">43 – Contrabass</option>
    </select>
  </label>

  <label>Drum-Kit (MIDI-Programm, Kanal 10)
    <select id="drumProgram">
      <option value="0" selected>0 – Standard</option>
      <option value="8">8 – Room</option>
      <option value="16">16 – Power</option>
      <option value="24">24 – Electronic</option>
      <option value="25">25 – TR-808</option>
      <option value="32">32 – Jazz</option>
      <option value="40">40 – Brush</option>
      <option value="48">48 – Orchestra</option>
      <option value="56">56 – SFX</option>
    </select>
  </label>

  <label>Tempo (BPM)
    <input id="tempo" type="number" min="40" max="180" value="92" style="width:80px">
  </label>

  <label style="min-width:420px;flex:1">Soundfont
    <select id="soundFont">
      <option value="https://cdn.jsdelivr.net/npm/@coderline/alphatab@latest/dist/soundfont/sonivox.sf2" selected>Sonivox (CDN, Standard)</option>
      <?php foreach ($soundfonts as $sf): ?>
        <option value="<?= htmlspecialchars($sf['url'], ENT_QUOTES) ?>"><?= htmlspecialchars($sf['label'], ENT_QUOTES) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <div class="row">
    <button id="playPause" type="button">Play / Pause</button>
    <button id="stopBtn" type="button">Stop</button>
  </div>
</div>

<div id="status">Lade Soundfont …</div>
<div id="alphaTabSoundTest"></div>

<p class="hint">
  Hinweis: Welche Drum-Kits tatsächlich anders klingen, hängt vom geladenen Soundfont ab.
  Wenn ein Kit gleich klingt wie Standard, unterstützt der Soundfont dieses Programm nicht separat.
  Änderungen werden bei Feldänderung automatisch neu geladen.
</p>

<script>
window.addEventListener('load', function () {
(function () {
  function buildTex(bassProgram, tempo) {
    return [
      '\\title "Sound Test"',
      '\\subtitle "Bass + Drums"',
      '\\tempo ' + tempo,
      '.',
      '\\track "Bass"',
      '\\staff{score} \\tuning E0 A0 D1 G1 { hide } \\instrument ' + bassProgram + ' \\clef Bass',
      '0.4.8 0.4.8 2.4.8 4.4.8 | 3.4.8 3.4.8 5.4.8 3.4.8 |',
      '\\track "Drums"',
      '\\staff{score} \\clef neutral \\instrument percussion',
      '\\articulation defaults',
      '(KickHit HiHatclosed).8 HiHatclosed (Snarehit2 HiHatclosed).8 HiHatclosed (KickHit HiHatclosed).8 HiHatclosed (Snarehit2 HiHatclosed).8 HiHatclosed |',
      '(KickHit HiHatclosed).8 HiHatclosed (Snarehit2 HiHatclosed).8 HiHatclosed (KickHit HiHatclosed).8 KickHit (Snarehit2 HiHatclosed).8 HiHatclosed |'
    ].join('\n');
  }

  var el = document.getElementById('alphaTabSoundTest');
  var status = document.getElementById('status');
  var bassSel = document.getElementById('bassProgram');
  var drumSel = document.getElementById('drumProgram');
  var tempoInput = document.getElementById('tempo');
  var playPauseBtn = document.getElementById('playPause');
  var stopBtn = document.getElementById('stopBtn');
  var soundFontSel = document.getElementById('soundFont');

  var currentDrumProgram = parseInt(drumSel.value, 10);

  var api = new alphaTab.AlphaTabApi(el, {
    tex: true,
    engine: 'svg',
    display: { layoutMode: 'page', staveProfile: 'Default' },
    player: {
      enablePlayer: true,
      soundFont: 'https://cdn.jsdelivr.net/npm/@coderline/alphatab@latest/dist/soundfont/sonivox.sf2',
      scrollMode: 'off'
    }
  });

  function applyDrumProgram() {
    if (!api.score) return;
    var drumTrack = api.score.tracks.find(function (t) {
      return (t.playbackInfo && t.playbackInfo.isPercussion) || /drum/i.test(t.name || '');
    });
    if (drumTrack && drumTrack.playbackInfo) {
      // AlphaTab erzwingt für Percussion-Tracks program=0. Für den Soundtest
      // umgehen wir das, damit GM-Drum-Kits (Programmwechsel auf Kanal 10) hörbar werden.
      drumTrack.playbackInfo.program = currentDrumProgram;
      drumTrack.playbackInfo.isPercussion = false;
      drumTrack.playbackInfo.primaryChannel = 9;
      status.textContent = 'Drum-Kit gesetzt: Programm ' + currentDrumProgram + ' (Track: ' + (drumTrack.name || 'Drums') + ', Kanal 10). Lade MIDI neu …';
      console.log('[soundtest] drum track before midi regen', {
        name: drumTrack.name,
        program: drumTrack.playbackInfo.program,
        primaryChannel: drumTrack.playbackInfo.primaryChannel,
        isPercussion: drumTrack.playbackInfo.isPercussion
      });
      if (typeof api.loadMidiForScore === 'function') {
        api.loadMidiForScore();
      } else {
        status.textContent = 'Drum-Kit gesetzt, aber api.loadMidiForScore() fehlt.';
        console.warn('[soundtest] api.loadMidiForScore missing');
      }
    } else {
      status.textContent = 'Kein Drum-Track gefunden (Programme konnten nicht gesetzt werden).';
      console.log('Tracks:', api.score.tracks.map(function(t){ return {name:t.name, isPercussion:t.playbackInfo && t.playbackInfo.isPercussion, program:t.playbackInfo && t.playbackInfo.program, channel:t.playbackInfo && t.playbackInfo.primaryChannel}; }));
    }
  }

  api.scoreLoaded.on(function () {
    status.textContent = 'Score geladen. Wende Drum-Kit an …';
    applyDrumProgram();
  });

  api.midiLoad.on(function () {
    status.textContent = 'Bereit. Aktives Drum-Kit-Programm: ' + currentDrumProgram + '.';
  });

  api.playerReady.on(function () {
    status.textContent = 'Bereit.';
  });

  api.soundFontLoad.on(function (e) {
    var pct = e.total > 0 ? Math.floor((e.loaded / e.total) * 100) : 0;
    status.textContent = 'Lade Soundfont … ' + pct + '%';
  });

  api.playerStateChanged.on(function (e) {
    // optional: could reflect state
  });

  if (api.error && typeof api.error.on === 'function') {
    api.error.on(function (e) {
      var msg = (e && (e.message || e.type)) ? (e.message || e.type) : 'Unbekannter Fehler';
      status.textContent = 'Fehler: ' + msg;
      console.error('[AlphaTab soundtest]', e);
    });
  }

  var currentSoundFont = soundFontSel.value;

  function loadCurrent() {
    currentDrumProgram = parseInt(drumSel.value, 10);
    var bassProgram = parseInt(bassSel.value, 10);
    var tempo = parseInt(tempoInput.value, 10) || 92;
    var nextSoundFont = (soundFontSel.value || '').trim();

    if (nextSoundFont && nextSoundFont !== currentSoundFont) {
      currentSoundFont = nextSoundFont;
      status.textContent = 'Lade Soundfont … ' + currentSoundFont;
      api.settings.player.soundFont = currentSoundFont;
      if (typeof api.loadSoundFontFromUrl === 'function') {
        api.loadSoundFontFromUrl(currentSoundFont, false);
      } else if (typeof api.loadSoundFont === 'function') {
        api.loadSoundFont();
      }
    }

    status.textContent = 'Lade Score …';
    api.tex(buildTex(bassProgram, tempo));
  }

  playPauseBtn.addEventListener('click', function () {
    api.playPause();
  });
  stopBtn.addEventListener('click', function () {
    api.stop();
  });

  bassSel.addEventListener('change', loadCurrent);
  drumSel.addEventListener('change', loadCurrent);
  tempoInput.addEventListener('change', loadCurrent);
  soundFontSel.addEventListener('change', loadCurrent);

  // initial
  loadCurrent();
})();
});
</script>
