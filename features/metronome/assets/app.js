(function () {
  const STORAGE_KEY = 'metronome.settings';

  const metronome = new Metronome();

  const tempo = document.getElementById('metronomeTempo');
  const tempoRange = document.getElementById('metronomeTempoRange');
  const bar = document.getElementById('metronomeBar');
  const subdivision = document.getElementById('metronomeSubdivision');
  const accent = document.getElementById('metronomeAccent');
  const swing = document.getElementById('metronomeSwing');
  const swingValue = document.getElementById('metronomeSwingValue');
  const swingControl = document.getElementById('metronomeSwingControl');
  const volume = document.getElementById('metronomeVolume');
  const beatsContainer = document.getElementById('metronomeBeats');
  const playPauseIcon = document.getElementById('metronomePlayPauseIcon');
  const playButton = document.getElementById('metronomePlayPauseButton');
  const tapButton = document.getElementById('metronomeTapButton');

  function accentOptionsFor(beatsPerBar) {
    const options = [];
    if (beatsPerBar === 5) {
      options.push({ value: 'g:3,2', label: '3+2' });
      options.push({ value: 'g:2,3', label: '2+3' });
    } else if (beatsPerBar === 6) {
      options.push({ value: 'g:3,3', label: '3+3 (6/8)' });
      options.push({ value: 'g:2,2,2', label: '2+2+2' });
    } else if (beatsPerBar === 7) {
      options.push({ value: 'g:2,2,3', label: '2+2+3' });
      options.push({ value: 'g:2,3,2', label: '2+3+2' });
      options.push({ value: 'g:3,2,2', label: '3+2+2' });
    } else if (beatsPerBar === 8) {
      options.push({ value: 'g:3,3,2', label: '3+3+2' });
      options.push({ value: 'g:2,3,3', label: '2+3+3' });
      options.push({ value: 'g:3,2,3', label: '3+2+3' });
    } else if (beatsPerBar === 9) {
      options.push({ value: 'g:2,2,2,3', label: '2+2+2+3' });
      options.push({ value: 'g:3,3,3', label: '3+3+3' });
    }
    options.push({ value: 'a:0', label: 'nur 1. Schlag' });
    if (beatsPerBar >= 4 && beatsPerBar % 2 === 0) {
      options.push({ value: 'a:2', label: 'jeder 2. Schlag' });
    }
    options.push({ value: 'a:1', label: 'jeder Schlag' });
    return options;
  }

  function encodeAccentSetting() {
    if (Array.isArray(metronome.grouping) && metronome.grouping.length > 0) {
      return 'g:' + metronome.grouping.join(',');
    }
    return 'a:' + String(metronome.accent);
  }

  function applyAccentSetting(value) {
    if (typeof value !== 'string') return;
    if (value.startsWith('g:')) {
      const parts = value.slice(2).split(',').map((n) => parseInt(n, 10)).filter((n) => n > 0);
      const sum = parts.reduce((a, b) => a + b, 0);
      if (parts.length > 0 && sum === metronome.beatsPerBar) {
        metronome.grouping = parts;
        return;
      }
    }
    if (value.startsWith('a:')) {
      const n = parseInt(value.slice(2), 10);
      if (n === 0 || n === 1 || n === 2) {
        metronome.grouping = null;
        metronome.accent = n;
      }
    }
  }

  function syncAccentSelect() {
    const options = accentOptionsFor(metronome.beatsPerBar);
    const current = encodeAccentSetting();
    accent.innerHTML = '';
    options.forEach((option) => {
      const el = document.createElement('option');
      el.value = option.value;
      el.textContent = option.label;
      accent.appendChild(el);
    });
    const hasCurrent = options.some((o) => o.value === current);
    if (hasCurrent) {
      accent.value = current;
    } else {
      metronome.grouping = null;
      metronome.accent = 0;
      accent.value = 'a:0';
    }
  }

  function loadSettings() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) return;
      const data = JSON.parse(raw);
      if (typeof data.bpm === 'number') metronome.bpm = Math.min(208, Math.max(40, data.bpm));
      if (typeof data.beatsPerBar === 'number') metronome.beatsPerBar = Math.min(12, Math.max(2, data.beatsPerBar));
      if (typeof data.subdivision === 'number') metronome.subdivision = Math.min(4, Math.max(1, data.subdivision));
      if (typeof data.swing === 'number') metronome.swing = Math.min(90, Math.max(10, data.swing));
      if (typeof data.volume === 'number') metronome.volume = Math.min(1, Math.max(0, data.volume));
      if (typeof data.accentSetting === 'string') applyAccentSetting(data.accentSetting);
    } catch (e) {
      // ignore invalid stored settings
    }
  }

  function saveSettings() {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify({
        bpm: metronome.bpm,
        beatsPerBar: metronome.beatsPerBar,
        subdivision: metronome.subdivision,
        accentSetting: encodeAccentSetting(),
        swing: metronome.swing,
        volume: metronome.volume
      }));
    } catch (e) {
      // ignore storage errors
    }
  }

  function swingLabel(value) {
    return value === 50 ? 'gerade' : value + ' %';
  }

  function renderBeats(activeIndex) {
    beatsContainer.innerHTML = '';
    for (let i = 0; i < metronome.beatsPerBar; i++) {
      const dot = document.createElement('div');
      const isAccentBeat = metronome.isAccentBeat(i);
      dot.className = 'metronome__beat' + (isAccentBeat ? ' metronome__beat--accent' : '');
      if (i === activeIndex) {
        dot.classList.add('metronome__beat--active');
      }
      beatsContainer.appendChild(dot);
    }
  }

  function updateSwingVisibility() {
    swingControl.style.display = metronome.subdivision === 2 ? '' : 'none';
  }

  function resetCycle() {
    metronome.currentTick = 0;
    if (metronome.isRunning && metronome.audioContext) {
      metronome.nextNoteTime = metronome.audioContext.currentTime + 0.05;
    }
    renderBeats(-1);
  }

  function syncUI() {
    tempo.textContent = String(metronome.bpm);
    tempoRange.value = String(metronome.bpm);
    bar.value = String(metronome.beatsPerBar);
    subdivision.value = String(metronome.subdivision);
    syncAccentSelect();
    swing.value = String(metronome.swing);
    swingValue.textContent = swingLabel(metronome.swing);
    volume.value = String(metronome.volume);
    updateSwingVisibility();
    renderBeats(-1);
  }

  metronome.onBeat = function ({ beatIndex }) {
    renderBeats(beatIndex);
  };

  loadSettings();
  syncUI();

  playButton.addEventListener('click', () => {
    metronome.startStop();
    const running = metronome.isRunning;
    playPauseIcon.classList.toggle('metronome__playPauseIcon--playing', running);
    playPauseIcon.classList.toggle('metronome__playPauseIcon--pausing', !running);
    playButton.setAttribute('aria-pressed', running ? 'true' : 'false');
    playButton.setAttribute('aria-label', running ? 'Metronom stoppen' : 'Metronom starten');
    if (!running) {
      renderBeats(-1);
    }
  });

  tempoRange.addEventListener('input', () => {
    metronome.bpm = parseInt(tempoRange.value, 10);
    tempo.textContent = String(metronome.bpm);
    saveSettings();
  });

  bar.addEventListener('change', () => {
    metronome.beatsPerBar = parseInt(bar.value, 10);
    syncAccentSelect();
    resetCycle();
    saveSettings();
  });

  subdivision.addEventListener('change', () => {
    metronome.subdivision = parseInt(subdivision.value, 10);
    updateSwingVisibility();
    resetCycle();
    saveSettings();
  });

  accent.addEventListener('change', () => {
    applyAccentSetting(accent.value);
    renderBeats(-1);
    saveSettings();
  });

  swing.addEventListener('input', () => {
    metronome.swing = parseInt(swing.value, 10);
    swingValue.textContent = swingLabel(metronome.swing);
    saveSettings();
  });

  volume.addEventListener('input', () => {
    metronome.volume = parseFloat(volume.value);
    saveSettings();
  });

  const tapTimes = [];
  tapButton.addEventListener('click', () => {
    const now = performance.now();
    if (tapTimes.length > 0 && now - tapTimes[tapTimes.length - 1] > 2000) {
      tapTimes.length = 0;
    }
    tapTimes.push(now);
    if (tapTimes.length > 5) {
      tapTimes.shift();
    }
    if (tapTimes.length >= 2) {
      const intervals = [];
      for (let i = 1; i < tapTimes.length; i++) {
        intervals.push(tapTimes[i] - tapTimes[i - 1]);
      }
      const avg = intervals.reduce((a, b) => a + b, 0) / intervals.length;
      const bpm = Math.min(208, Math.max(40, Math.round(60000 / avg)));
      metronome.bpm = bpm;
      tempo.textContent = String(bpm);
      tempoRange.value = String(bpm);
      saveSettings();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.code !== 'Space' || event.repeat) return;
    const target = event.target;
    const tag = target && target.tagName ? target.tagName.toLowerCase() : '';
    if (tag === 'input' || tag === 'textarea' || tag === 'select' || tag === 'button' || (target && target.isContentEditable)) {
      return;
    }
    event.preventDefault();
    playButton.click();
  });
})();
