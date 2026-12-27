<div class="metronome" aria-label="Online Metronom">
    <div class="metronome__title">Online Metronom</div>
    <div class="metronome__subtitle">für E-Bass</div>

    <button class="metronome__button metronome__button--play" id="metronomePlayPauseButton" aria-label="Metronom starten" aria-pressed="false">
        <div id="metronomePlayPauseIcon" class="metronome__playPauseIcon"></div>
    </button>

    <div class="metronome__beats" id="metronomeBeats" aria-label="Schlaganzeige"></div>

    <div class="metronome__tempoBlock">
        <div class="metronome__tempoReadout">
            <span class="metronome__tempo" id="metronomeTempo">100</span>
            <span class="metronome__bpm">BPM</span>
        </div>
        <input class="metronome__range" type="range" id="metronomeTempoRange" min="40" max="208" value="100" step="1" aria-label="Tempo in BPM">
        <button class="metronome__tap" id="metronomeTapButton" type="button" aria-label="Tempo durch Tippen ermitteln">Tap-Tempo</button>
    </div>

    <div class="metronome__settings">
        <label class="metronome__field">
            <span class="metronome__fieldLabel">Schläge/Takt</span>
            <select class="metronome__select" id="metronomeBar">
                <option value="2">2</option>
                <option value="3">3</option>
                <option value="4" selected>4</option>
                <option value="5">5</option>
                <option value="6">6</option>
                <option value="7">7</option>
                <option value="8">8</option>
                <option value="9">9</option>
            </select>
        </label>

        <label class="metronome__field">
            <span class="metronome__fieldLabel">Unterteilung</span>
            <select class="metronome__select" id="metronomeSubdivision">
                <option value="1" selected>Viertel</option>
                <option value="2">Achtel</option>
                <option value="3">Triolen</option>
                <option value="4">16-tel</option>
            </select>
        </label>

        <label class="metronome__field">
            <span class="metronome__fieldLabel">Betonung</span>
            <select class="metronome__select" id="metronomeAccent">
                <option value="0" selected>nur 1. Schlag</option>
                <option value="2">jeder 2. Schlag</option>
                <option value="1">jeder Schlag</option>
            </select>
        </label>
    </div>

    <div class="metronome__sliders">
        <label class="metronome__sliderField" id="metronomeSwingControl">
            <span class="metronome__fieldLabel">Swing <span id="metronomeSwingValue" class="metronome__fieldValue">gerade</span></span>
            <input class="metronome__range" type="range" id="metronomeSwing" min="10" max="90" value="50" step="1" aria-label="Swing">
        </label>

        <label class="metronome__sliderField">
            <span class="metronome__fieldLabel">Lautstärke</span>
            <input class="metronome__range" type="range" id="metronomeVolume" min="0" max="1" value="0.75" step="0.01" aria-label="Lautstärke">
        </label>
    </div>
</div>
