(() => {
  'use strict';

  const $ = (id) => document.getElementById(id);

  const presets = {
    flat: {
      label: 'Neutral',
      desc: 'Neutraler Ausgangssound zum Vergleichen (alles flach).',
      eq3: { on: true, bass: 0, mid: 0, treble: 0 },
      peq: { on: false, b1: [80, 0, 1.0], b2: [800, 0, 1.0], b3: [3200, 0, 1.0] },
      drive: { on: false, amount: 20, tone: 2500, level: 80 }
    },
    motown: {
      label: 'Motown / Warm',
      desc: 'Viel Fundament, deutlich weniger Höhen – rund und vintage.',
      eq3: { on: true, bass: 6, mid: -3, treble: -9 },
      peq: { on: false, b1: [70, 1, 0.9], b2: [700, -1, 1.0], b3: [2500, -2, 0.8] },
      drive: { on: false, amount: 10, tone: 1800, level: 85 }
    },
    jazz: {
      label: 'Jazz / Round',
      desc: 'Warm, rund, wenig Attack: etwas Bass, Höhen deutlich runter, Mitten leicht zurück.',
      eq3: { on: true, bass: 4, mid: -2, treble: -7 },
      peq: { on: false, b1: [80, 0, 1.0], b2: [900, -1, 1.0], b3: [3000, -2, 0.8] },
      drive: { on: false, amount: 8, tone: 1600, level: 85 }
    },
    funk: {
      label: 'Funk / Tight',
      desc: 'Perkussiv und definiert: tightes Low-End, präsente Mitten, Höhen für Snappigkeit.',
      eq3: { on: true, bass: -2, mid: 4, treble: 5 },
      peq: { on: true, b1: [60, -3, 1.0], b2: [1200, 2, 1.0], b3: [3500, 2, 0.8] },
      drive: { on: false, amount: 10, tone: 3500, level: 85 }
    },
    reggae: {
      label: 'Reggae / Dub',
      desc: 'Tief und weich: viel Bass, Höhen stark runter, Mitten leicht zurück.',
      eq3: { on: true, bass: 8, mid: -3, treble: -10 },
      peq: { on: true, b1: [55, 3, 0.8], b2: [700, -1, 1.0], b3: [2500, -3, 0.8] },
      drive: { on: false, amount: 5, tone: 1200, level: 85 }
    },
    slap: {
      label: 'Slap / Scoop',
      desc: 'Starke Mitten-Senke, viel Bass und Höhen – klassischer Scooped-Slap.',
      eq3: { on: true, bass: 7, mid: -9, treble: 8 },
      peq: { on: false, b1: [70, 2, 0.8], b2: [900, -3, 1.2], b3: [4000, 3, 0.7] },
      drive: { on: false, amount: 10, tone: 3500, level: 82 }
    },
    rock: {
      label: 'Rock / Punch',
      desc: 'Mitten nach vorn für Punch im Mix, tighter Low-End.',
      eq3: { on: true, bass: 3, mid: 7, treble: 2 },
      peq: { on: true, b1: [90, -2, 1.0], b2: [900, 4, 1.2], b3: [2500, 1, 0.8] },
      drive: { on: false, amount: 15, tone: 2200, level: 82 }
    },
    pickmetal: {
      label: 'Pick / Rock-Metal',
      desc: 'Aggressiver Angriff: Mitten/Höhen hoch, Bass kontrolliert, etwas Sättigung.',
      eq3: { on: true, bass: 2, mid: 6, treble: 6 },
      peq: { on: true, b1: [80, -3, 1.0], b2: [1500, 4, 1.0], b3: [3500, 3, 0.8] },
      drive: { on: true, amount: 55, tone: 2200, level: 72 }
    },
    pbass: {
      label: 'P-Bass (klassisch, Finger)',
      desc: 'Sitzt von allein: leichte Mitten, moderate Höhen, runder Bass.',
      eq3: { on: true, bass: 3, mid: 2, treble: -1 },
      peq: { on: false, b1: [80, 0, 1.0], b2: [800, 1, 1.0], b3: [2500, 0, 1.0] },
      drive: { on: false, amount: 8, tone: 2000, level: 85 }
    },
    jaco: {
      label: 'Jaco / Bridge-Growl',
      desc: 'Nasal/growlig: obere Mitten anheben, Bass etwas weg, moderat helle Höhen.',
      eq3: { on: true, bass: -2, mid: 6, treble: 2 },
      peq: { on: true, b1: [100, -2, 1.0], b2: [1500, 5, 1.4], b3: [3000, 1, 0.8] },
      drive: { on: false, amount: 12, tone: 2800, level: 85 }
    },
    fretless: {
      label: 'Fretless / Mwah',
      desc: 'Singend: obere Mitten betonen (Mwah), Höhen nicht zu hart, Bass moderat.',
      eq3: { on: true, bass: 1, mid: 5, treble: 1 },
      peq: { on: true, b1: [90, 0, 1.0], b2: [1200, 6, 2.0], b3: [3500, -1, 0.8] },
      drive: { on: false, amount: 8, tone: 2600, level: 85 }
    },
    modern: {
      label: 'Modern / Bright',
      desc: 'Klar und hi-fi: Bass definiert, Mitten leicht abgesenkt, Höhen deutlich oben.',
      eq3: { on: true, bass: 4, mid: -4, treble: 8 },
      peq: { on: true, b1: [55, 3, 0.8], b2: [800, -3, 1.4], b3: [4500, 5, 0.7] },
      drive: { on: false, amount: 10, tone: 5000, level: 82 }
    },
    hifi: {
      label: 'Hi-Fi / Solo-Bass',
      desc: 'Sehr klar/breit: Bass + Höhen, Mitten-Senke – solo toll, im Mix oft dünn.',
      eq3: { on: true, bass: 5, mid: -6, treble: 8 },
      peq: { on: true, b1: [60, 2, 0.8], b2: [900, -2, 1.2], b3: [5000, 4, 0.7] },
      drive: { on: false, amount: 8, tone: 5000, level: 82 }
    },
    overdrive: {
      label: 'Overdrive',
      desc: 'Deutlich mehr Sättigung und Mitten – aggressiver Rock-Sound.',
      eq3: { on: true, bass: 3, mid: 6, treble: -2 },
      peq: { on: true, b1: [90, -2, 1.0], b2: [700, 4, 1.1], b3: [2500, -1, 0.8] },
      drive: { on: true, amount: 70, tone: 1600, level: 70 }
    }
  };

  const state = {
    ctx: null,
    started: false,
    sourceMode: 'demo', // demo | mic
    micStream: null,
    micSource: null,
    demo: { timer: null, nextTime: 0, step: 0, master: null, filter: null, osc: null, noteGain: null },
    nodes: null,
    monitoring: false,
    vizMode: 'post' // pre | post
  };

  function clamp(v, min, max) { return Math.min(max, Math.max(min, v)); }

  function fmtDb(v) {
    const n = Number(v);
    return (n > 0 ? '+' : '') + n.toFixed(1).replace(/\.0$/, '') + ' dB';
  }
  function fmtHz(v) {
    const n = Math.round(Number(v));
    return n >= 1000 ? (n / 1000).toFixed(n % 1000 === 0 ? 0 : 1) + ' kHz' : n + ' Hz';
  }
  function fmtPct(v) { return Math.round(Number(v)) + '%'; }

  function ensureContext() {
    if (state.ctx) return state.ctx;
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) {
      setStatus('Web Audio wird von diesem Browser nicht unterstützt.');
      return null;
    }
    state.ctx = new Ctx();
    buildGraph();
    return state.ctx;
  }

  function makeDistortionCurve(amount) {
    const k = clamp(Number(amount), 0, 100);
    const n = 44100;
    const curve = new Float32Array(n);
    // amount 0 => nearly linear, higher => more saturation
    const drive = 1 + Math.pow(k / 100, 2) * 180;
    for (let i = 0; i < n; i++) {
      const x = (i * 2) / n - 1;
      // soft clip
      curve[i] = ((1 + drive) * x) / (1 + drive * Math.abs(x));
    }
    return curve;
  }

  function buildGraph() {
    const ctx = state.ctx;
    const input = ctx.createGain();
    input.gain.value = 1;

    // 3-band EQ
    const low = ctx.createBiquadFilter();
    low.type = 'lowshelf';
    low.frequency.value = 80;
    low.gain.value = 0;

    const mid = ctx.createBiquadFilter();
    mid.type = 'peaking';
    mid.frequency.value = 800;
    mid.Q.value = 0.7;
    mid.gain.value = 0;

    const high = ctx.createBiquadFilter();
    high.type = 'highshelf';
    high.frequency.value = 3200;
    high.gain.value = 0;

    // Parametric EQ (3 peaking bands)
    const p1 = ctx.createBiquadFilter();
    p1.type = 'peaking'; p1.frequency.value = 80; p1.Q.value = 1; p1.gain.value = 0;
    const p2 = ctx.createBiquadFilter();
    p2.type = 'peaking'; p2.frequency.value = 800; p2.Q.value = 1; p2.gain.value = 0;
    const p3 = ctx.createBiquadFilter();
    p3.type = 'peaking'; p3.frequency.value = 3200; p3.Q.value = 1; p3.gain.value = 0;

    // Overdrive
    const preGain = ctx.createGain();
    preGain.gain.value = 1;
    const shaper = ctx.createWaveShaper();
    shaper.curve = makeDistortionCurve(20);
    shaper.oversample = '2x';
    const tone = ctx.createBiquadFilter();
    tone.type = 'lowpass';
    tone.frequency.value = 2500;
    tone.Q.value = 0.5;
    const driveLevel = ctx.createGain();
    driveLevel.gain.value = 0.8;

    // Master / output
    const master = ctx.createGain();
    master.gain.value = 0.75;
    const analyserPost = ctx.createAnalyser();
    analyserPost.fftSize = 2048;
    analyserPost.smoothingTimeConstant = 0.85;
    const analyserPre = ctx.createAnalyser();
    analyserPre.fftSize = 2048;
    analyserPre.smoothingTimeConstant = 0.85;
    const output = ctx.createGain();
    output.gain.value = 1; // controlled by monitoring/source mode

    // Wiring
    input.connect(low);
    low.connect(mid);
    mid.connect(high);
    high.connect(p1);
    p1.connect(p2);
    p2.connect(p3);
    p3.connect(preGain);
    preGain.connect(shaper);
    shaper.connect(tone);
    tone.connect(driveLevel);
    driveLevel.connect(master);
    master.connect(analyserPost);
    analyserPost.connect(output);
    output.connect(ctx.destination);

    // Pre-Effekt Tap (parallel, beeinflusst Signal nicht)
    input.connect(analyserPre);

    state.nodes = { input, low, mid, high, p1, p2, p3, preGain, shaper, tone, driveLevel, master, analyser: analyserPost, analyserPre, analyserPost, output };
  }

  function setStatus(msg) {
    const el = $('ampStatus');
    if (el) el.textContent = msg;
  }

  function isRunning() {
    return !!(state.ctx && state.started);
  }

  function updateOutputRouting() {
    if (!state.nodes) return;
    const audible = state.sourceMode === 'demo' || (state.sourceMode === 'mic' && state.monitoring);
    state.nodes.output.gain.value = audible ? 1 : 0;
  }

  function readUI() {
    return {
      eq3: {
        on: $('eq3Enabled').checked,
        bass: Number($('eq3Bass').value),
        mid: Number($('eq3Mid').value),
        treble: Number($('eq3Treble').value)
      },
      peq: {
        on: $('peqEnabled').checked,
        b1: [Number($('peq1Freq').value), Number($('peq1Gain').value), Number($('peq1Q').value)],
        b2: [Number($('peq2Freq').value), Number($('peq2Gain').value), Number($('peq2Q').value)],
        b3: [Number($('peq3Freq').value), Number($('peq3Gain').value), Number($('peq3Q').value)]
      },
      drive: {
        on: $('driveEnabled').checked,
        amount: Number($('driveAmount').value),
        tone: Number($('driveTone').value),
        level: Number($('driveLevel').value)
      },
      master: Number($('ampMaster').value),
      bypassAll: $('ampBypassAll').checked
    };
  }

  function applyToAudio() {
    if (!state.nodes) return;
    const ui = readUI();
    const n = state.nodes;
    const bypassAll = ui.bypassAll;

    // 3-band
    const eq3On = ui.eq3.on && !bypassAll;
    n.low.gain.value = eq3On ? ui.eq3.bass : 0;
    n.mid.gain.value = eq3On ? ui.eq3.mid : 0;
    n.high.gain.value = eq3On ? ui.eq3.treble : 0;

    // Parametric
    const peqOn = ui.peq.on && !bypassAll;
    const bands = [n.p1, n.p2, n.p3];
    const vals = [ui.peq.b1, ui.peq.b2, ui.peq.b3];
    for (let i = 0; i < 3; i++) {
      bands[i].frequency.value = vals[i][0];
      bands[i].gain.value = peqOn ? vals[i][1] : 0;
      bands[i].Q.value = vals[i][2];
    }

    // Overdrive
    const driveOn = ui.drive.on && !bypassAll;
    if (driveOn) {
      n.shaper.curve = makeDistortionCurve(ui.drive.amount);
      n.preGain.gain.value = 1 + (ui.drive.amount / 100) * 4;
      n.tone.frequency.value = ui.drive.tone;
      n.driveLevel.gain.value = ui.drive.level / 100;
    } else {
      n.shaper.curve = makeDistortionCurve(0);
      n.preGain.gain.value = 1;
      n.tone.frequency.value = 12000;
      n.driveLevel.gain.value = 1;
    }

    n.master.gain.value = ui.master / 100;
    updateOutputRouting();
  }

  function syncLabels() {
    $('eq3BassVal').textContent = fmtDb($('eq3Bass').value);
    $('eq3MidVal').textContent = fmtDb($('eq3Mid').value);
    $('eq3TrebleVal').textContent = fmtDb($('eq3Treble').value);

    $('peq1FreqVal').textContent = fmtHz($('peq1Freq').value);
    $('peq1GainVal').textContent = fmtDb($('peq1Gain').value);
    $('peq1QVal').textContent = Number($('peq1Q').value).toFixed(1);
    $('peq2FreqVal').textContent = fmtHz($('peq2Freq').value);
    $('peq2GainVal').textContent = fmtDb($('peq2Gain').value);
    $('peq2QVal').textContent = Number($('peq2Q').value).toFixed(1);
    $('peq3FreqVal').textContent = fmtHz($('peq3Freq').value);
    $('peq3GainVal').textContent = fmtDb($('peq3Gain').value);
    $('peq3QVal').textContent = Number($('peq3Q').value).toFixed(1);

    $('driveAmountVal').textContent = fmtPct($('driveAmount').value);
    $('driveToneVal').textContent = fmtHz($('driveTone').value);
    $('driveLevelVal').textContent = fmtPct($('driveLevel').value);
    $('ampMasterVal').textContent = fmtPct($('ampMaster').value);
  }

  function setPreset(name) {
    const p = presets[name];
    if (!p) return;
    $('eq3Enabled').checked = p.eq3.on;
    $('eq3Bass').value = p.eq3.bass;
    $('eq3Mid').value = p.eq3.mid;
    $('eq3Treble').value = p.eq3.treble;

    $('peqEnabled').checked = p.peq.on;
    $('peq1Freq').value = p.peq.b1[0]; $('peq1Gain').value = p.peq.b1[1]; $('peq1Q').value = p.peq.b1[2];
    $('peq2Freq').value = p.peq.b2[0]; $('peq2Gain').value = p.peq.b2[1]; $('peq2Q').value = p.peq.b2[2];
    $('peq3Freq').value = p.peq.b3[0]; $('peq3Gain').value = p.peq.b3[1]; $('peq3Q').value = p.peq.b3[2];

    $('driveEnabled').checked = p.drive.on;
    $('driveAmount').value = p.drive.amount;
    $('driveTone').value = p.drive.tone;
    $('driveLevel').value = p.drive.level;

    $('ampPresetDesc').textContent = p.desc;
    const sel = $('ampPresetSelect');
    if (sel) sel.value = name;
    syncLabels();
    syncKnobs();
    applyToAudio();
  }
  // ---------- Demo loop ----------
  // Echte E-Bass-Samples (FluidR3 GM, CC BY 3.0) für einen glaubwürdigen Demo-Sound.
  // 8tel-Groove: C C A R G R A C R C A R G G A G (R = Pause)
  const demoPattern = [
    {n:'C2',v:1.00}, {n:'C2',v:0.78}, {n:'A1',v:0.90}, null,
    {n:'G1',v:0.85}, null,            {n:'A1',v:0.90}, {n:'C2',v:0.80},
    null,            {n:'C2',v:0.95}, {n:'A1',v:0.85}, null,
    {n:'G1',v:0.82}, {n:'G1',v:0.76}, {n:'A1',v:0.88}, {n:'G1',v:0.80}
  ];
  const demoSampleNames = ['E1', 'G1', 'A1', 'B1', 'C2', 'D2'];
  const demoBuffers = {};
  let demoSamplesLoading = null;
  const scriptBase = (() => {
    const s = document.currentScript;
    if (s && s.src) return s.src.replace(/app\.js(\?.*)?$/, '');
    const scripts = document.getElementsByTagName('script');
    for (let i = scripts.length - 1; i >= 0; i--) {
      const src = scripts[i].src || '';
      if (src.indexOf('app.js') !== -1) return src.replace(/app\.js(\?.*)?$/, '');
    }
    return '';
  })();

  async function loadDemoSamples() {
    if (Object.keys(demoBuffers).length === demoSampleNames.length) return true;
    if (demoSamplesLoading) return demoSamplesLoading;
    const ctx = ensureContext();
    if (!ctx) return false;
    const base = scriptBase;
    demoSamplesLoading = Promise.all(demoSampleNames.map(async (name) => {
      if (demoBuffers[name]) return;
      const url = base + 'samples/' + name + '.mp3';
      const res = await fetch(url);
      if (!res.ok) throw new Error('Sample nicht ladbar: ' + url);
      const arr = await res.arrayBuffer();
      demoBuffers[name] = await ctx.decodeAudioData(arr);
    })).then(() => true).catch((err) => {
      console.warn('Demo-Samples konnten nicht geladen werden, Fallback auf Synth.', err);
      demoSamplesLoading = null;
      return false;
    });
    return demoSamplesLoading;
  }

  function stopDemo() {
    if (state.demo.timer) {
      clearInterval(state.demo.timer);
      state.demo.timer = null;
    }
    if (state.demo.master) {
      try { state.demo.master.disconnect(); } catch (e) {}
      state.demo.master = null;
    }
    state.demo.step = 0;
  }

  async function startDemo() {
    stopDemo();
    setStatus('Demo-Loop wird geladen …');
    const loaded = await loadDemoSamples();
    if (!state.started || state.sourceMode !== 'demo') return false; // abgebrochen

    const ctx = state.ctx;
    const master = ctx.createGain();
    master.gain.value = 0.95;
    master.connect(state.nodes.input);
    state.demo.master = master;
    state.demo.nextTime = ctx.currentTime + 0.05;
    state.demo.step = 0;

    const bpm = 104;
    const stepDur = 60 / bpm / 2; // 8th notes
    const lookahead = 0.2;
    const interval = 25;

    function schedule() {
      while (state.demo.nextTime < ctx.currentTime + lookahead) {
        const step = demoPattern[state.demo.step % demoPattern.length];
        if (step) {
          playDemoNote(state.demo.nextTime, step.n, stepDur * 0.96, step.v);
        }
        state.demo.nextTime += stepDur;
        state.demo.step++;
      }
    }
    schedule();
    state.demo.timer = setInterval(schedule, interval);
    setStatus(loaded
      ? 'Demo-Loop läuft (echter E-Bass). Spiele mit den Reglern oder Presets.'
      : 'Demo-Loop läuft (Synth-Fallback). Spiele mit den Reglern oder Presets.');
    return true;
  }

  function playDemoNote(time, name, dur, vel) {
    const v = typeof vel === 'number' ? vel : 0.9;
    const buffer = demoBuffers[name];
    if (buffer) {
      const ctx = state.ctx;
      const src = ctx.createBufferSource();
      src.buffer = buffer;
      const gain = ctx.createGain();
      // Voller Ton, aber sauber vor der nächsten Note beendet
      gain.gain.setValueAtTime(0.0001, time);
      gain.gain.linearRampToValueAtTime(v, time + 0.015);
      gain.gain.setValueAtTime(v * 0.92, time + Math.max(0.03, dur - 0.03));
      gain.gain.linearRampToValueAtTime(0.0001, time + dur);
      src.connect(gain);
      gain.connect(state.demo.master);
      src.start(time);
      src.stop(time + dur + 0.1);
    } else {
      // Fallback: einfacher Synth, falls Samples nicht geladen werden konnten
      playDemoNoteSynth(time, name, dur, v);
    }
  }

  function noteToFreq(name) {
    const map = { C2: 65.41, D2: 73.42, E1: 41.20, G1: 49.00, A1: 55.00, B1: 61.74 };
    return map[name] || 55.0;
  }

  function playDemoNoteSynth(time, name, dur, vel) {
    const ctx = state.ctx;
    const freq = noteToFreq(name);
    const v = typeof vel === 'number' ? vel : 0.85;
    const osc1 = ctx.createOscillator();
    osc1.type = 'sine';
    osc1.frequency.setValueAtTime(freq * 1.015, time);
    osc1.frequency.exponentialRampToValueAtTime(freq, time + 0.04);
    const osc2 = ctx.createOscillator();
    osc2.type = 'triangle';
    osc2.frequency.setValueAtTime(freq * 1.015, time);
    osc2.frequency.exponentialRampToValueAtTime(freq, time + 0.04);
    const filter = ctx.createBiquadFilter();
    filter.type = 'lowpass';
    filter.Q.value = 0.8;
    filter.frequency.setValueAtTime(3200, time);
    filter.frequency.exponentialRampToValueAtTime(260, time + Math.min(dur, 0.35));
    const gain = ctx.createGain();
    gain.gain.setValueAtTime(0.0001, time);
    gain.gain.linearRampToValueAtTime(v, time + 0.012);
    gain.gain.exponentialRampToValueAtTime(0.0001, time + dur);
    const mix1 = ctx.createGain(); mix1.gain.value = 0.75;
    const mix2 = ctx.createGain(); mix2.gain.value = 0.35;
    osc1.connect(mix1); osc2.connect(mix2);
    mix1.connect(filter); mix2.connect(filter);
    filter.connect(gain); gain.connect(state.demo.master);
    osc1.start(time); osc2.start(time);
    const stopAt = time + dur + 0.02;
    osc1.stop(stopAt); osc2.stop(stopAt);
  }

  // ---------- Mic / Interface ----------
  async function startMic() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      setStatus('Mikrofon-Eingang wird von diesem Browser nicht unterstützt.');
      return false;
    }
    stopMic();
    const deviceId = $('ampDevice').value;
    const constraints = {
      audio: {
        echoCancellation: false,
        noiseSuppression: false,
        autoGainControl: false,
        latency: 0
      }
    };
    if (deviceId) {
      constraints.audio.deviceId = { exact: deviceId };
    }
    try {
      const stream = await navigator.mediaDevices.getUserMedia(constraints);
      state.micStream = stream;
      state.micSource = state.ctx.createMediaStreamSource(stream);
      state.micSource.connect(state.nodes.input);
      await populateDevices();
      const track = stream.getAudioTracks()[0];
      const label = track && track.label ? track.label : 'Audio-Eingang';
      setStatus('Live-Eingang aktiv: ' + label + (state.monitoring ? ' (Monitoring an)' : ' (Monitoring aus)'));
      return true;
    } catch (err) {
      console.error(err);
      setStatus('Mikrofon-Zugriff fehlgeschlagen. Bitte Berechtigung prüfen.');
      return false;
    }
  }

  function stopMic() {
    if (state.micSource) {
      try { state.micSource.disconnect(); } catch (e) {}
      state.micSource = null;
    }
    if (state.micStream) {
      state.micStream.getTracks().forEach((t) => t.stop());
      state.micStream = null;
    }
  }

  async function populateDevices() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;
    try {
      const devices = await navigator.mediaDevices.enumerateDevices();
      const inputs = devices.filter((d) => d.kind === 'audioinput');
      const sel = $('ampDevice');
      const current = sel.value;
      sel.innerHTML = '<option value="">Standard-Eingang</option>';
      inputs.forEach((d, i) => {
        const opt = document.createElement('option');
        opt.value = d.deviceId;
        opt.textContent = d.label || ('Eingang ' + (i + 1));
        sel.appendChild(opt);
      });
      if (current) sel.value = current;
    } catch (e) {
      // ignore
    }
  }

  // ---------- Start / Stop / Mode ----------
  async function start() {
    const ctx = ensureContext();
    if (!ctx) return;
    if (ctx.state === 'suspended') {
      try { await ctx.resume(); } catch (e) {}
    }

    // Clean previous source
    stopDemo();
    stopMic();

    if (state.sourceMode === 'demo') {
      state.started = true;
      const ok = await startDemo();
      if (!ok || !state.started) {
        state.started = false;
        updateStartButton();
        return;
      }
    } else {
      const ok = await startMic();
      state.started = ok;
      if (!ok) {
        updateStartButton();
        return;
      }
    }

    updateStartButton();
    updateOutputRouting();
    applyToAudio();
    drawViz();
  }

  function updateStartButton() {
    const btn = $('ampStart');
    if (!btn) return;
    if (state.started) {
      btn.textContent = state.sourceMode === 'mic' ? 'Eingang stoppen' : 'Demo stoppen';
      btn.classList.add('amp__button--active');
    } else {
      btn.textContent = state.sourceMode === 'mic' ? 'Eingang starten' : 'Demo starten';
      btn.classList.remove('amp__button--active');
    }
  }

  function stop() {
    stopDemo();
    stopMic();
    state.started = false;
    updateStartButton();
    setStatus('Gestoppt.');
    updateOutputRouting();
  }

  async function toggleStart() {
    if (state.started) {
      stop();
    } else {
      await start();
    }
  }

  async function setSourceMode(mode) {
    state.sourceMode = mode;
    document.querySelectorAll('#ampSourceGroup .amp__toggle').forEach((btn) => {
      btn.classList.toggle('amp__toggle--active', btn.dataset.source === mode);
    });
    const deviceField = $('ampDeviceField');
    deviceField.style.display = mode === 'mic' ? '' : 'none';
    $('ampWarning').style.display = mode === 'mic' ? '' : 'none';
    // Monitoring only meaningful for mic
    $('ampMonitor').disabled = mode !== 'mic';
    if (mode !== 'mic') {
      $('ampMonitor').checked = false;
      state.monitoring = false;
    }
    if (mode === 'mic') {
      populateDevices();
    }
    updateOutputRouting();

    if (state.started) {
      // restart with new source
      await start();
    } else {
      updateStartButton();
      setStatus(mode === 'demo'
        ? 'Bereit. Demo-Loop benötigt kein Audio-Interface.'
        : 'Bereit. Klicke „Eingang starten“ und erlaube den Mikrofonzugriff (Kopfhörer empfohlen).');
    }
  }

  // ---------- Visualizer ----------
  let vizRAF = null;
  function setupVizCanvas() {
    const canvas = $('ampViz');
    if (!canvas) return null;
    const dpr = window.devicePixelRatio || 1;
    const cssW = canvas.clientWidth || 420;
    const cssH = canvas.clientHeight || 96;
    const w = Math.round(cssW * dpr);
    const h = Math.round(cssH * dpr);
    if (canvas.width !== w || canvas.height !== h) {
      canvas.width = w;
      canvas.height = h;
    }
    const c = canvas.getContext('2d');
    c.setTransform(dpr, 0, 0, dpr, 0, 0);
    return { c, w: cssW, h: cssH };
  }

  function computeEqCurve(minHz, maxHz, points) {
    const freqs = new Float32Array(points);
    for (let i = 0; i < points; i++) {
      const t = i / (points - 1);
      freqs[i] = minHz * Math.pow(maxHz / minHz, t);
    }
    const totalMag = new Float32Array(points);
    totalMag.fill(1);
    const nodes = state.nodes ? [state.nodes.low, state.nodes.mid, state.nodes.high, state.nodes.p1, state.nodes.p2, state.nodes.p3] : [];
    const mag = new Float32Array(points);
    const phase = new Float32Array(points);
    nodes.forEach((node) => {
      if (!node || typeof node.getFrequencyResponse !== 'function') return;
      node.getFrequencyResponse(freqs, mag, phase);
      for (let i = 0; i < points; i++) totalMag[i] *= mag[i];
    });
    const db = new Float32Array(points);
    for (let i = 0; i < points; i++) {
      const m = totalMag[i];
      db[i] = 20 * Math.log10(m > 0.00001 ? m : 0.00001);
    }
    return { freqs, db };
  }

  function getActiveAnalyser() {
    if (!state.nodes) return null;
    return state.vizMode === 'pre' ? state.nodes.analyserPre : state.nodes.analyserPost;
  }

  function drawViz() {
    if (vizRAF) cancelAnimationFrame(vizRAF);
    const canvas = $('ampViz');
    if (!canvas) return;
    const analyser = getActiveAnalyser();
    if (!analyser) return;
    const buffer = new Uint8Array(analyser.frequencyBinCount);

    function frame() {
      vizRAF = requestAnimationFrame(frame);
      analyser.getByteFrequencyData(buffer);
      const ctxViz = setupVizCanvas();
      if (!ctxViz) return;
      const { c, w, h } = ctxViz;
      c.clearRect(0, 0, w, h);
      c.fillStyle = '#14181d';
      c.fillRect(0, 0, w, h);

      const sampleRate = state.ctx ? state.ctx.sampleRate : 44100;
      const binHz = sampleRate / analyser.fftSize;
      const minHz = 30;
      const maxHz = 8000;
      const padTop = 4;
      const padBottom = 14; // Platz für Frequenzlabels
      const plotH = h - padTop - padBottom;

      function xForHz(hz) {
        const t = Math.log(hz / minHz) / Math.log(maxHz / minHz);
        return t * w;
      }
      function yForDb(db) {
        const clamped = Math.max(-12, Math.min(12, db));
        const t = (clamped + 12) / 24; // -12..+12 => 0..1
        return padTop + (1 - t) * plotH;
      }

      // Grid lines + labels
      const markers = [50, 100, 200, 500, 1000, 2000, 5000];
      c.strokeStyle = 'rgba(255,255,255,0.07)';
      c.lineWidth = 1;
      c.fillStyle = 'rgba(255,255,255,0.45)';
      c.font = '9px Arial, sans-serif';
      c.textAlign = 'center';
      markers.forEach((hz) => {
        const x = Math.round(xForHz(hz)) + 0.5;
        c.beginPath();
        c.moveTo(x, 0);
        c.lineTo(x, padTop + plotH);
        c.stroke();
        const label = hz >= 1000 ? (hz / 1000) + 'k' : String(hz);
        c.fillText(label, x, h - 3);
      });

      // Spectrum bars
      const bars = Math.max(60, Math.floor(w / 5));
      const barW = w / bars;
      for (let i = 0; i < bars; i++) {
        const t0 = i / bars;
        const t1 = (i + 1) / bars;
        const hz0 = minHz * Math.pow(maxHz / minHz, t0);
        const hz1 = minHz * Math.pow(maxHz / minHz, t1);
        const b0 = Math.max(0, Math.floor(hz0 / binHz));
        const b1 = Math.min(buffer.length - 1, Math.ceil(hz1 / binHz));
        let sum = 0, count = 0;
        for (let b = b0; b <= b1; b++) { sum += buffer[b]; count++; }
        const v = (count ? (sum / count) : 0) / 255;
        const bh = Math.max(1, v * plotH);
        const hue = 120 - v * 90;
        c.fillStyle = `hsla(${hue}, 70%, 50%, 0.75)`;
        c.fillRect(i * barW + 1, padTop + plotH - bh, Math.max(1, barW - 2), bh);
      }

      // 0 dB baseline
      const y0 = yForDb(0);
      c.strokeStyle = 'rgba(255,255,255,0.18)';
      c.lineWidth = 1;
      c.beginPath();
      c.moveTo(0, y0 + 0.5);
      c.lineTo(w, y0 + 0.5);
      c.stroke();

      // EQ curve overlay (zeigt EQ-Einstellung; bei Pre als Referenz gedimmt)
      const curve = computeEqCurve(minHz, maxHz, 160);
      const isPre = state.vizMode === 'pre';
      c.beginPath();
      for (let i = 0; i < curve.db.length; i++) {
        const x = xForHz(curve.freqs[i]);
        const y = isPre ? yForDb(0) : yForDb(curve.db[i]);
        if (i === 0) c.moveTo(x, y);
        else c.lineTo(x, y);
      }
      c.strokeStyle = isPre ? 'rgba(127,214,255,0.35)' : '#7fd6ff';
      c.lineWidth = 2;
      if (isPre) c.setLineDash([4, 4]);
      c.stroke();
      c.setLineDash([]);

      // small legend
      c.fillStyle = isPre ? 'rgba(127,214,255,0.6)' : 'rgba(127,214,255,0.9)';
      c.font = '9px Arial, sans-serif';
      c.textAlign = 'left';
      c.fillText(isPre ? 'Pre (vor Effekten) · EQ-Kurve neutral' : 'Post (nach Effekten) · EQ-Kurve aktiv', 6, 10);
    }
    frame();
  }

  // ---------- Knobs (visual rotary controls) ----------
  function initKnobs() {
    document.querySelectorAll('.amp__knob').forEach((wrap) => {
      const range = wrap.querySelector('input[type="range"]');
      if (!range) return;
      const dial = document.createElement('div');
      dial.className = 'amp__dial';
      dial.setAttribute('role', 'slider');
      dial.setAttribute('tabindex', '0');
      dial.setAttribute('aria-label', ((wrap.querySelector('.amp__knob-label') || {}).textContent || 'Regler').trim());
      dial.innerHTML = '<div class="amp__dial-face"><div class="amp__dial-mark"></div></div>';
      range.classList.add('amp__range--hidden');
      range.parentNode.insertBefore(dial, range);

      function update() {
        const min = Number(range.min), max = Number(range.max), val = Number(range.value);
        const t = (val - min) / ((max - min) || 1);
        const angle = -135 + t * 270;
        dial.querySelector('.amp__dial-face').style.transform = 'rotate(' + angle + 'deg)';
        dial.setAttribute('aria-valuemin', range.min);
        dial.setAttribute('aria-valuemax', range.max);
        dial.setAttribute('aria-valuenow', range.value);
      }

      update();
      range.addEventListener('input', update);
      range.addEventListener('change', update);
      range.addEventListener('amp:sync', update);

      let dragging = false;
      let startY = 0;
      let startVal = 0;

      dial.addEventListener('pointerdown', (e) => {
        dragging = true;
        startY = e.clientY;
        startVal = Number(range.value);
        dial.setPointerCapture(e.pointerId);
        dial.classList.add('amp__dial--active');
        e.preventDefault();
      });
      dial.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        const min = Number(range.min), max = Number(range.max), step = Number(range.step) || 1;
        const dy = startY - e.clientY; // hoch = mehr
        const delta = (dy / 140) * (max - min);
        let next = startVal + delta;
        next = Math.round(next / step) * step;
        next = clamp(next, min, max);
        if (String(next) !== String(range.value)) {
          range.value = next;
          range.dispatchEvent(new Event('input', { bubbles: true }));
        }
      });
      function end() {
        dragging = false;
        dial.classList.remove('amp__dial--active');
      }
      dial.addEventListener('pointerup', end);
      dial.addEventListener('pointercancel', end);
      dial.addEventListener('lostpointercapture', end);

      dial.addEventListener('dblclick', () => {
        const min = Number(range.min), max = Number(range.max);
        const defaults = {
          driveAmount: 20, driveTone: 2500, driveLevel: 80,
          peq1Freq: 80, peq1Gain: 0, peq1Q: 1.0,
          peq2Freq: 800, peq2Gain: 0, peq2Q: 1.0,
          peq3Freq: 3200, peq3Gain: 0, peq3Q: 1.0,
          eq3Bass: 0, eq3Mid: 0, eq3Treble: 0
        };
        let def = Object.prototype.hasOwnProperty.call(defaults, range.id) ? defaults[range.id] : 0;
        def = clamp(def, min, max);
        range.value = def;
        range.dispatchEvent(new Event('input', { bubbles: true }));
      });

      dial.addEventListener('keydown', (e) => {
        const step = Number(range.step) || 1;
        let v = Number(range.value);
        if (e.key === 'ArrowUp' || e.key === 'ArrowRight') { v += step; e.preventDefault(); }
        else if (e.key === 'ArrowDown' || e.key === 'ArrowLeft') { v -= step; e.preventDefault(); }
        else return;
        range.value = clamp(v, Number(range.min), Number(range.max));
        range.dispatchEvent(new Event('input', { bubbles: true }));
      });
    });
  }

  // ---------- Wiring ----------
  function bind() {
    $('ampStart').addEventListener('click', toggleStart);

    document.querySelectorAll('#ampSourceGroup .amp__toggle').forEach((btn) => {
      btn.addEventListener('click', () => setSourceMode(btn.dataset.source));
    });

    $('ampMonitor').addEventListener('change', (e) => {
      state.monitoring = e.target.checked;
      updateOutputRouting();
      if (state.started && state.sourceMode === 'mic') {
        setStatus('Live-Eingang aktiv' + (state.monitoring ? ' (Monitoring an – Kopfhörer!)' : ' (Monitoring aus)'));
      }
    });

    $('ampDevice').addEventListener('change', async () => {
      if (state.started && state.sourceMode === 'mic') {
        await start();
      }
    });

    document.querySelectorAll('#ampVizMode .amp__toggle').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.vizMode = btn.dataset.viz === 'pre' ? 'pre' : 'post';
        document.querySelectorAll('#ampVizMode .amp__toggle').forEach((b) => {
          b.classList.toggle('amp__toggle--active', b.dataset.viz === state.vizMode);
        });
      });
    });

    const presetSel = $('ampPresetSelect');
    if (presetSel) {
      presetSel.addEventListener('change', () => {
        if (presetSel.value) setPreset(presetSel.value);
      });
    }

    // All controls: sync labels + apply
    const controls = [
      'eq3Enabled','eq3Bass','eq3Mid','eq3Treble',
      'peqEnabled','peq1Freq','peq1Gain','peq1Q','peq2Freq','peq2Gain','peq2Q','peq3Freq','peq3Gain','peq3Q',
      'driveEnabled','driveAmount','driveTone','driveLevel',
      'ampMaster','ampBypassAll'
    ];
    controls.forEach((id) => {
      const el = $(id);
      if (!el) return;
      const handler = () => {
        // When user touches controls, mark preset as custom
        if (!el.id.startsWith('ampMaster') && !el.id.startsWith('ampBypassAll')) {
          const sel = $('ampPresetSelect');
          if (sel) {
            let customOpt = sel.querySelector('option[value="__custom__"]');
            if (!customOpt) {
              customOpt = document.createElement('option');
              customOpt.value = '__custom__';
              customOpt.textContent = 'Eigenes Setting';
              sel.appendChild(customOpt);
            }
            sel.value = '__custom__';
          }
          $('ampPresetDesc').textContent = 'Eigenes Setting (manuell angepasst).';
        }
        syncLabels();
        applyToAudio();
      };
      el.addEventListener('input', handler);
      el.addEventListener('change', handler);
    });

    // Stop audio when leaving page (nice hygiene)
    window.addEventListener('beforeunload', stop);

    if (navigator.mediaDevices && navigator.mediaDevices.addEventListener) {
      navigator.mediaDevices.addEventListener('devicechange', () => {
        if (state.sourceMode === 'mic') populateDevices();
      });
    }
  }

  function syncKnobs() {
    document.querySelectorAll('.amp__knob input[type="range"]').forEach((r) => {
      r.dispatchEvent(new Event('amp:sync'));
    });
  }

  function init() {
    if (!$('ampStart')) return; // widget not on page
    bind();
    initKnobs();
    syncLabels();
    setSourceMode('demo');
    setPreset('flat');
    syncKnobs();
    // draw idle viz frame
    const vizCtx = setupVizCanvas();
    if (vizCtx) {
      const { c, w, h } = vizCtx;
      c.clearRect(0, 0, w, h);
      c.fillStyle = '#14181d';
      c.fillRect(0, 0, w, h);
      const minHz = 30, maxHz = 8000, padTop = 4, padBottom = 14, plotH = h - padTop - padBottom;
      function xForHz(hz) { const t = Math.log(hz / minHz) / Math.log(maxHz / minHz); return t * w; }
      function yForDb(db) { const clamped = Math.max(-12, Math.min(12, db)); const t2 = (clamped + 12) / 24; return padTop + (1 - t2) * plotH; }
      c.strokeStyle = 'rgba(255,255,255,0.07)';
      c.lineWidth = 1;
      c.fillStyle = 'rgba(255,255,255,0.45)';
      c.font = '9px Arial, sans-serif';
      c.textAlign = 'center';
      [50,100,200,500,1000,2000,5000].forEach((hz) => {
        const x = Math.round(xForHz(hz)) + 0.5;
        c.beginPath(); c.moveTo(x, 0); c.lineTo(x, padTop + plotH); c.stroke();
        c.fillText(hz >= 1000 ? (hz/1000)+'k' : String(hz), x, h - 3);
      });
      const y0 = yForDb(0);
      c.strokeStyle = 'rgba(255,255,255,0.18)';
      c.beginPath(); c.moveTo(0, y0 + 0.5); c.lineTo(w, y0 + 0.5); c.stroke();
      c.strokeStyle = '#7fd6ff';
      c.lineWidth = 2;
      c.beginPath(); c.moveTo(0, y0); c.lineTo(w, y0); c.stroke();
      c.fillStyle = 'rgba(127,214,255,0.9)';
      c.font = '9px Arial, sans-serif';
      c.textAlign = 'left';
      c.fillText('EQ-Kurve · Post', 6, 10);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
