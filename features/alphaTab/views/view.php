<?php
/**
 * @var \yii\web\View $this
 * @var app\features\alphaTab\components\AlphaTabApi $alphaTab
 */
?>

<?php $this->title = $alphaTab->title() . ' | Play' ?>
<?php $this->registerMetaTag(['name' => 'robots', 'content' => 'noindex']) ?>
<?php $asset = app\features\alphaTab\Asset::register($this) ?>

<?php
$soundfonts = [];
$known = [
    'MuseScore General (SF3)' => 'MuseScore_General.sf3',
    'GeneralUser GS (SF3)' => 'GeneralUser-GS.sf3',
    'GeneralUser GS (SF2)' => 'GeneralUser-GS.sf2',
    'Timbres of Heaven (XGM) 4.00' => 'Timbres of Heaven (XGM) 4.00(G).sf2',
];
$encode = static fn(string $file): string => strtr(rawurlencode($file), ['%2E' => '.', '%2D' => '-', '%5F' => '_']);
foreach ($known as $label => $file) {
    $path = Yii::getAlias('@webroot/soundfont/' . $file);
    if (is_file($path)) {
        $soundfonts[$label] = Yii::getAlias('@web/soundfont/' . $encode($file));
    }
}
// Also pick up any other .sf2/.sf3 files dropped into web/soundfont/
foreach (glob(Yii::getAlias('@webroot/soundfont/*.{sf2,sf3}'), GLOB_BRACE) ?: [] as $path) {
    $file = basename($path);
    $url = Yii::getAlias('@web/soundfont/' . $encode($file));
    if (!in_array($url, $soundfonts, true)) {
        $soundfonts[$file] = $url;
    }
}
$soundfonts['Sonivox (CDN)'] = 'https://cdn.jsdelivr.net/npm/@coderline/alphatab@latest/dist/soundfont/sonivox.sf2';
$currentSoundFont = $soundfonts['MuseScore General (SF3)']
    ?? $soundfonts['GeneralUser GS (SF3)']
    ?? $soundfonts['GeneralUser GS (SF2)']
    ?? $soundfonts['Timbres of Heaven (XGM) 4.00']
    ?? 'https://cdn.jsdelivr.net/npm/@coderline/alphatab@latest/dist/soundfont/sonivox.sf2';
?>

<div class="atv">
    <div class="at-wrap">
        <div class="at-overlay">
            <div class="at-overlay-content">
                Notenblatt wird geladen
            </div>
        </div>

        <header class="at-header">
            <div class="at-header__left">
                <?php if (str_contains((string)Yii::$app->request->referrer, (string)Yii::$app->request->hostName)): ?>
                    <?= app\helpers\Html::a('← Zurück', app\helpers\Url::to((string)Yii::$app->request->referrer), ['class' => 'at-back-link']) ?>
                <?php else: ?>
                    <?= app\helpers\Html::a('← Startseite', app\helpers\Url::to(['/homepage/index']), ['class' => 'at-back-link']) ?>
                <?php endif ?>
            </div>
            <div class="at-header__center">
                <div class="at-song-title"></div>
                <div class="at-song-subtitle"></div>
            </div>
            <div class="at-header__right">
                <button type="button" class="at-icon-btn at-panel-toggle" aria-expanded="false" aria-controls="at-panel" title="Spuren & Einstellungen">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                        <path d="M9.405 1.05c-.413-1.4-2.397-1.4-2.81 0l-.1.34a1.464 1.464 0 0 1-2.105.872l-.31-.17c-1.283-.698-2.686.705-1.987 1.987l.169.311c.446.82.023 1.841-.872 2.105l-.34.1c-1.4.413-1.4 2.397 0 2.81l.34.1a1.464 1.464 0 0 1 .872 2.105l-.17.31c-.698 1.283.705 2.686 1.987 1.987l.311-.169a1.464 1.464 0 0 1 2.105.872l.1.34c.413 1.4 2.397 1.4 2.81 0l.1-.34a1.464 1.464 0 0 1 2.105-.872l.31.17c1.283.698 2.686-.705 1.987-1.987l-.169-.311a1.464 1.464 0 0 1 .872-2.105l.34-.1c1.4-.413 1.4-2.397 0-2.81l-.34-.1a1.464 1.464 0 0 1-.872-2.105l.17-.31c.698-1.283-.705-2.686-1.987-1.987l-.311.169a1.464 1.464 0 0 1-2.105-.872zM8 10.93a2.929 2.929 0 1 1 0-5.86 2.929 2.929 0 0 1 0 5.858z"/>
                    </svg>
                    <span class="at-panel-toggle__label">Spuren &amp; Einstellungen</span>
                </button>
            </div>
        </header>

        <div class="at-main-area">
            <div class="at-viewport">
                <div class="at-main"><?= $alphaTab->notation() ?></div>
                <div class="at-attribution"><a href="<?= app\helpers\Url::to(['/lesson/index', 'path' => '/credits']) ?>#alphatab">erstellt mit alphaTab</a></div>
            </div>

            <aside class="at-panel" id="at-panel" aria-hidden="true">
                <div class="at-panel__inner">
                    <div class="at-panel__top">
                        <h2 class="at-panel__title">Spuren &amp; Einstellungen</h2>
                        <button type="button" class="at-icon-btn at-panel-close" aria-label="Schliessen">✕</button>
                    </div>

                    <div class="at-panel__section">
                        <h3 class="at-panel__heading">Spuren</h3>
                        <div class="at-track-list"></div>
                    </div>

                    <div class="at-panel__section">
                        <h3 class="at-panel__heading">Ansicht</h3>
                        <label class="at-field">
                            <span class="at-field__label">Zoom</span>
                            <select class="at-zoom-select">
                                <option value="25">25%</option>
                                <option value="50">50%</option>
                                <option value="75">75%</option>
                                <option value="90">90%</option>
                                <option value="100" selected>100%</option>
                                <option value="110">110%</option>
                                <option value="125">125%</option>
                                <option value="150">150%</option>
                                <option value="200">200%</option>
                            </select>
                        </label>
                        <label class="at-field">
                            <span class="at-field__label">Layout</span>
                            <select class="at-layout-select">
                                <option value="horizontal">Horizontal</option>
                                <option value="page" selected>Seite</option>
                            </select>
                        </label>
                    </div>

                    <div class="at-panel__section">
                        <h3 class="at-panel__heading">Sound</h3>
                        <label class="at-field">
                            <span class="at-field__label">Soundfont</span>
                            <select class="at-soundfont-select">
                                <?php foreach ($soundfonts as $label => $url): ?>
                                    <option value="<?= htmlspecialchars($url, ENT_QUOTES) ?>" <?= $url === $currentSoundFont ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>

                    <div class="at-panel__section">
                        <h3 class="at-panel__heading">Export</h3>
                        <button type="button" class="at-action-btn at-print">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                <path fill-rule="evenodd" d="M14 4.5V14a2 2 0 0 1-2 2h-1v-1h1a1 1 0 0 0 1-1V4.5h-2A1.5 1.5 0 0 1 9.5 3V1H4a1 1 0 0 0-1 1v9H2V2a2 2 0 0 1 2-2h5.5zM1.6 11.85H0v3.999h.791v-1.342h.803q.43 0 .732-.173.305-.175.463-.474a1.4 1.4 0 0 0 .161-.677q0-.375-.158-.677a1.2 1.2 0 0 0-.46-.477q-.3-.18-.732-.179m.545 1.333a.8.8 0 0 1-.085.38.57.57 0 0 1-.238.241.8.8 0 0 1-.375.082H.788V12.48h.66q.327 0 .512.181.185.183.185.522m1.217-1.333v3.999h1.46q.602 0 .998-.237a1.45 1.45 0 0 0 .595-.689q.196-.45.196-1.084 0-.63-.196-1.075a1.43 1.43 0 0 0-.589-.68q-.396-.234-1.005-.234zm.791.645h.563q.371 0 .609.152a.9.9 0 0 1 .354.454q.118.302.118.753a2.3 2.3 0 0 1-.068.592 1.1 1.1 0 0 1-.196.422.8.8 0 0 1-.334.252 1.3 1.3 0 0 1-.483.082h-.563zm3.743 1.763v1.591h-.79V11.85h2.548v.653H7.896v1.117h1.606v.638z"/>
                            </svg>
                            Drucken / PDF
                        </button>
                    </div>
                </div>
            </aside>
        </div>

        <footer class="at-player">
            <div class="at-player__timeline">
                <span class="at-time at-time--current">00:00</span>
                <input class="at-song-slider" type="range" min="0" max="100" value="0" step="1" aria-label="Position">
                <span class="at-time at-time--total">00:00</span>
            </div>

            <div class="at-player__controls">
                <div class="at-player__transport">
                    <button type="button" class="at-icon-btn at-player-stop" title="Zum Anfang" aria-label="Zum Anfang">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                            <path d="M4 4a.5.5 0 0 1 1 0v3.248l6.267-3.636c.54-.313 1.232.066 1.232.696v7.384c0 .63-.692 1.01-1.232.697L5 8.753V12a.5.5 0 0 1-1 0z"/>
                        </svg>
                    </button>
                    <button type="button" class="at-icon-btn at-icon-btn--primary at-player-play" title="Abspielen" aria-label="Abspielen">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                            <path d="m11.596 8.697-6.363 3.692c-.54.313-1.233-.066-1.233-.697V4.308c0-.63.692-1.01 1.233-.696l6.363 3.692a.802.802 0 0 1 0 1.393"/>
                        </svg>
                    </button>
                    <button type="button" class="at-icon-btn at-icon-btn--primary at-player-pause at-hidden" title="Pause" aria-label="Pause">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                            <path d="M5.5 3.5A1.5 1.5 0 0 1 7 5v6a1.5 1.5 0 0 1-3 0V5a1.5 1.5 0 0 1 1.5-1.5m5 0A1.5 1.5 0 0 1 12 5v6a1.5 1.5 0 0 1-3 0V5a1.5 1.5 0 0 1 1.5-1.5"/>
                        </svg>
                    </button>
                    <span class="at-player-progress">Soundfont 0%</span>
                </div>

                <div class="at-player__practice">
                    <div class="at-speed-group" aria-label="Geschwindigkeit">
                        <span class="at-speed-group__label">Tempo %</span>
                        <div class="at-speed-pills">
                            <button type="button" class="at-pill" data-speed="60">60</button>
                            <button type="button" class="at-pill" data-speed="70">70</button>
                            <button type="button" class="at-pill" data-speed="80">80</button>
                            <button type="button" class="at-pill" data-speed="90">90</button>
                            <button type="button" class="at-pill at-pill--active" data-speed="100">100</button>
                            <button type="button" class="at-pill" data-speed="110">110</button>
                            <button type="button" class="at-pill" data-speed="125">125</button>
                        </div>
                    </div>

                    <div class="at-toggle-group">
                        <button type="button" class="at-toggle at-loop" aria-pressed="false" title="Loop">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                <path d="M11.534 7h3.932a.25.25 0 0 1 .192.41l-1.966 2.36a.25.25 0 0 1-.384 0l-1.966-2.36a.25.25 0 0 1 .192-.41m-11 2h3.932a.25.25 0 0 0 .192-.41L2.692 6.23a.25.25 0 0 0-.384 0L.342 8.59A.25.25 0 0 0 .534 9"/>
                                <path fill-rule="evenodd" d="M8 3c-1.552 0-2.94.707-3.857 1.818a.5.5 0 1 1-.771-.636A6.002 6.002 0 0 1 13.917 7H12.9A5 5 0 0 0 8 3M3.1 9a5.002 5.002 0 0 0 8.757 2.182.5.5 0 1 1 .771.636A6.002 6.002 0 0 1 2.083 9z"/>
                            </svg>
                            <span>Loop</span>
                        </button>
                        <button type="button" class="at-toggle at-metronome" aria-pressed="false" title="Metronom">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                <path d="M8 16a2 2 0 0 0 2-2H6a2 2 0 0 0 2 2m.995-14.901a1 1 0 1 0-1.99 0A5 5 0 0 0 3 6c0 1.098-.5 6-2 7h14c-1.5-1-2-5.902-2-7 0-2.42-1.72-4.44-4.005-4.901"/>
                            </svg>
                            <span>Metronom</span>
                        </button>
                        <button type="button" class="at-toggle at-count-in" aria-pressed="false" title="Einzähler">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                <path d="M2 14.5a.5.5 0 0 0 .5.5h11a.5.5 0 1 0 0-1h-1v-1a4.5 4.5 0 0 0-2.557-4.06c-.29-.139-.443-.377-.443-.59v-.7c0-.213.154-.451.443-.59A4.5 4.5 0 0 0 12.5 3V2h1a.5.5 0 0 0 0-1h-11a.5.5 0 0 0 0 1h1v1a4.5 4.5 0 0 0 2.557 4.06c.29.139.443.377.443.59v.7c0 .213-.154.451-.443.59A4.5 4.5 0 0 0 3.5 13v1h-1a.5.5 0 0 0-.5.5m2.5-.5v-1a3.5 3.5 0 0 1 1.989-3.158c.533-.256 1.011-.79 1.011-1.491v-.702s.18.101.5.101.5-.1.5-.1v.7c0 .701.478 1.236 1.011 1.492A3.5 3.5 0 0 1 11.5 13v1z"/>
                            </svg>
                            <span>Einzähler</span>
                        </button>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</div>

<template id="at-track-template">
    <div class="at-track">
        <div class="at-track__row">
            <button type="button" class="at-track__select">
                <span class="at-track-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"></path><circle cx="6" cy="18" r="3"></circle><circle cx="18" cy="16" r="3"></circle></svg>
                </span>
                <span class="at-track-name"></span>
            </button>
        </div>
        <label class="at-track__volume">
            <span>Lautstärke</span>
            <input class="at-track-volume" type="range" min="0" max="1" value="0.85" step="0.05" />
        </label>
    </div>
</template>

<?php if ($alphaTab->isDebug()): ?>
    <details>
        <summary>Notation</summary>
        <pre><?= $alphaTab->notation() ?></pre>
    </details>
    <details>
        <summary>Options</summary>
        <pre><?= $alphaTab->options() ?></pre>
    </details>
<?php endif ?>

<script type="text/javascript">
    window.addEventListener("DOMContentLoaded", () => {
        const wrapper = document.querySelector(".at-wrap");
        const main = wrapper.querySelector(".at-main");

        const settings = {
            tex: true,
            player: {
                enablePlayer: true,
                soundFont: <?= json_encode($currentSoundFont) ?>,
                scrollElement: wrapper.querySelector('.at-viewport')
            },
            notation: {
                elements: {
                    scoreTitle: false,
                    scoreSubTitle: false,
                    scoreArtist: false
                }
            },
            scale: 1.1,
        };
        const api = new alphaTab.AlphaTabApi(main, settings);

        // Overlay
        const overlay = wrapper.querySelector(".at-overlay");
        api.renderStarted.on(() => { overlay.style.display = "flex"; });
        api.renderFinished.on(() => { overlay.style.display = "none"; });

        // Panel / drawer
        const panel = wrapper.querySelector(".at-panel");
        const panelToggle = wrapper.querySelector(".at-panel-toggle");
        const panelClose = wrapper.querySelector(".at-panel-close");
        function setPanel(open) {
            panel.classList.toggle("is-open", open);
            panelToggle.setAttribute("aria-expanded", open ? "true" : "false");
            panel.setAttribute("aria-hidden", open ? "false" : "true");
        }
        panelToggle.addEventListener("click", () => setPanel(!panel.classList.contains("is-open")));
        panelClose.addEventListener("click", () => setPanel(false));
        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape" && panel.classList.contains("is-open")) {
                setPanel(false);
            }
        });
        document.addEventListener("click", (e) => {
            if (!panel.classList.contains("is-open")) return;
            if (panel.contains(e.target) || panelToggle.contains(e.target)) return;
            setPanel(false);
        });

        // Tracks
        function localStorageGetTrackVolume(trackIndex) {
            const raw = localStorage.getItem("at.track." + trackIndex + ".volume");
            return raw === null ? 0.85 : parseFloat(raw);
        }
        function localStorageSetTrackVolume(trackIndex, value) {
            localStorage.setItem("at.track." + trackIndex + ".volume", String(value));
        }
        function createTrackItem(track) {
            const trackItem = document.querySelector("#at-track-template").content.cloneNode(true).firstElementChild;
            trackItem.querySelector(".at-track-name").innerText = track.name;
            trackItem.track = track;
            trackItem.querySelector(".at-track__select").onclick = (e) => {
                e.stopPropagation();
                api.renderTracks([track]);
            };
            const trackVolume = trackItem.querySelector(".at-track-volume");
            trackVolume.value = localStorageGetTrackVolume(track.index);
            trackVolume.oninput = (e) => {
                e.stopPropagation();
                api.changeTrackVolume([track], e.target.value);
                localStorageSetTrackVolume(track.index, e.target.value);
            };
            return trackItem;
        }
        const trackList = wrapper.querySelector(".at-track-list");
        api.scoreLoaded.on((score) => {
            trackList.innerHTML = "";
            score.tracks.forEach((track) => {
                trackList.appendChild(createTrackItem(track));
            });
        });
        api.renderStarted.on(() => {
            const tracks = new Map();
            api.tracks.forEach((t) => tracks.set(t.index, t));
            trackList.querySelectorAll(".at-track").forEach((trackItem) => {
                trackItem.classList.toggle("active", tracks.has(trackItem.track.index));
            });
        });

        // Header title
        api.scoreLoaded.on((score) => {
            wrapper.querySelector(".at-song-title").innerText = score.title || "";
            wrapper.querySelector(".at-song-subtitle").innerText = score.subTitle || "";
        });

        // Helpers
        function setToggle(button, active) {
            button.classList.toggle("is-active", !!active);
            button.setAttribute("aria-pressed", active ? "true" : "false");
        }
        function formatDuration(milliseconds) {
            let seconds = milliseconds / 1000;
            const minutes = (seconds / 60) | 0;
            seconds = (seconds - minutes * 60) | 0;
            return String(minutes).padStart(2, "0") + ":" + String(seconds).padStart(2, "0");
        }

        // Count in
        const countIn = wrapper.querySelector(".at-count-in");
        api.countInVolume = parseInt(localStorage.getItem("at.countInVolume") || "0", 10);
        setToggle(countIn, api.countInVolume > 0);
        countIn.onclick = () => {
            api.countInVolume = api.countInVolume === 0 ? 1 : 0;
            localStorage.setItem("at.countInVolume", String(api.countInVolume));
            setToggle(countIn, api.countInVolume > 0);
        };

        // Metronome
        const metronome = wrapper.querySelector(".at-metronome");
        api.metronomeVolume = parseInt(localStorage.getItem("at.metronomeVolume") || "0", 10);
        setToggle(metronome, api.metronomeVolume > 0);
        metronome.onclick = () => {
            api.metronomeVolume = api.metronomeVolume === 0 ? 1 : 0;
            localStorage.setItem("at.metronomeVolume", String(api.metronomeVolume));
            setToggle(metronome, api.metronomeVolume > 0);
        };

        // Loop
        const loop = wrapper.querySelector(".at-loop");
        api.isLooping = parseInt(localStorage.getItem("at.isLooping") || "0", 10) === 1;
        setToggle(loop, api.isLooping);
        loop.onclick = () => {
            api.isLooping = !api.isLooping;
            localStorage.setItem("at.isLooping", api.isLooping ? "1" : "0");
            setToggle(loop, api.isLooping);
        };

        // Playback speed pills
        const speedPills = Array.from(wrapper.querySelectorAll(".at-speed-pills .at-pill"));
        function applySpeed(speed) {
            api.playbackSpeed = speed;
            localStorage.setItem("at.playbackSpeed", String(speed));
            speedPills.forEach((pill) => {
                pill.classList.toggle("at-pill--active", parseInt(pill.dataset.speed, 10) === Math.round(speed * 100));
            });
        }
        applySpeed(parseFloat(localStorage.getItem("at.playbackSpeed") || "1"));
        speedPills.forEach((pill) => {
            pill.addEventListener("click", () => {
                applySpeed(parseInt(pill.dataset.speed, 10) / 100);
            });
        });

        // Zoom
        const zoom = wrapper.querySelector(".at-zoom-select");
        const storedZoom = localStorage.getItem("at.zoom");
        zoom.value = storedZoom || (window.innerWidth <= 600 ? "90" : "100");
        zoom.onchange = () => {
            api.settings.display.scale = parseInt(zoom.value, 10) / 100;
            api.updateSettings();
            api.render();
            localStorage.setItem("at.zoom", zoom.value);
        };
        if (zoom.value !== "100") {
            zoom.dispatchEvent(new Event("change"));
        }

        // Layout
        const layout = wrapper.querySelector(".at-layout-select");
        layout.value = localStorage.getItem("at.layout") || "page";
        layout.onchange = () => {
            api.settings.display.layoutMode = layout.value === "horizontal" ? alphaTab.LayoutMode.Horizontal : alphaTab.LayoutMode.Page;
            api.updateSettings();
            api.render();
            localStorage.setItem("at.layout", layout.value);
        };
        if (layout.value !== "page") {
            layout.dispatchEvent(new Event("change"));
        }

        // Soundfont
        const soundFontSelect = wrapper.querySelector(".at-soundfont-select");
        soundFontSelect.onchange = () => {
            playerIndicator.style.display = "block";
            playerIndicator.innerText = "Soundfont 0%";
            api.settings.player.soundFont = soundFontSelect.value;
            api.loadSoundFontFromUrl(soundFontSelect.value);
        };

        // Print
        wrapper.querySelector(".at-print").onclick = () => {
            api.print();
        };

        // Player loading / timeline
        const playerIndicator = wrapper.querySelector(".at-player-progress");
        const songSlider = wrapper.querySelector(".at-song-slider");
        const timeCurrent = wrapper.querySelector(".at-time--current");
        const timeTotal = wrapper.querySelector(".at-time--total");
        let isSeeking = false;

        function updateSongSliderBackground() {
            const max = parseInt(songSlider.max, 10) || 0;
            const value = parseInt(songSlider.value, 10) || 0;
            const pct = max > 0 ? (value / max) * 100 : 0;
            const pos = "calc(4px + (100% - 8px) * " + pct + " / 100)";
            songSlider.style.background = "linear-gradient(90deg, #e04a33 " + pos + ", #d8d5d0 " + pos + ")";
        }

        api.soundFontLoad.on((e) => {
            const percentage = Math.floor((e.loaded / e.total) * 100);
            playerIndicator.innerText = "Soundfont " + percentage + "%";
        });
        api.playerReady.on(() => {
            playerIndicator.style.display = "none";
        });

        api.playerPositionChanged.on((e) => {
            if (!isSeeking) {
                songSlider.max = e.endTime;
                songSlider.value = e.currentTime;
                updateSongSliderBackground();
            }
            timeCurrent.innerText = formatDuration(e.currentTime);
            timeTotal.innerText = formatDuration(e.endTime);
        });

        songSlider.addEventListener("pointerdown", () => { isSeeking = true; });
        songSlider.addEventListener("input", () => {
            updateSongSliderBackground();
            timeCurrent.innerText = formatDuration(parseInt(songSlider.value, 10) || 0);
            timeTotal.innerText = formatDuration(parseInt(songSlider.max, 10) || 0);
        });
        songSlider.addEventListener("change", () => {
            const max = parseInt(songSlider.max, 10) || 0;
            const value = parseInt(songSlider.value, 10) || 0;
            api.timePosition = Math.min(value, Math.max(0, max - 250));
            isSeeking = false;
        });
        songSlider.addEventListener("pointerup", () => { isSeeking = false; });

        // Transport
        const play = wrapper.querySelector(".at-player-play");
        const pause = wrapper.querySelector(".at-player-pause");
        const stop = wrapper.querySelector(".at-player-stop");

        play.onclick = () => {
            api.score.tracks.forEach((track) => {
                api.changeTrackVolume([track], localStorageGetTrackVolume(track.index));
            });
            api.playPause();
            play.classList.add("at-hidden");
            pause.classList.remove("at-hidden");
        };

        pause.onclick = () => {
            api.playPause();
            play.classList.remove("at-hidden");
            pause.classList.add("at-hidden");
        };

        stop.onclick = () => {
            api.stop();
            play.classList.remove("at-hidden");
            pause.classList.add("at-hidden");
        };

        api.playerStateChanged.on((e) => {
            if (e.state !== alphaTab.synth.PlayerState.Playing) {
                play.classList.remove("at-hidden");
                pause.classList.add("at-hidden");
            }
        });
    });
</script>
