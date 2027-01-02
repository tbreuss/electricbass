(function () {
  const NOTE_NAMES = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
  const A4 = 440;

  const noteEl = document.getElementById('tunerNote');
  const freqEl = document.getElementById('tunerFreq');
  const centsEl = document.getElementById('tunerCents');
  const needleEl = document.getElementById('tunerNeedle');
  const statusEl = document.getElementById('tunerStatus');
  const startBtn = document.getElementById('tunerStart');
  const hintEl = document.getElementById('tunerHint');
  const stringButtons = Array.from(document.querySelectorAll('.tuner__string'));

  if (!noteEl || !startBtn) return;

  let targetFreq = null;
  let smoothCents = 0;
  let hasSmooth = false;

  function freqToNote(freq) {
    const midi = Math.round(12 * Math.log2(freq / A4) + 69);
    const ref = A4 * Math.pow(2, (midi - 69) / 12);
    const cents = 1200 * Math.log2(freq / ref);
    const name = NOTE_NAMES[((midi % 12) + 12) % 12];
    const octave = Math.floor(midi / 12) - 1;
    return { midi, name, octave, cents, ref };
  }

  function setNeedle(cents) {
    const clamped = Math.max(-50, Math.min(50, cents));
    const percent = clamped + 50; // -50..+50 cents -> 0..100%
    needleEl.style.left = percent + '%';
    if (Math.abs(cents) <= 5) {
      needleEl.classList.add('tuner__gaugeNeedle--ok');
    } else {
      needleEl.classList.remove('tuner__gaugeNeedle--ok');
    }
  }

  function setStatusByCents(cents) {
    if (Math.abs(cents) <= 5) {
      statusEl.textContent = 'Gestimmt';
      statusEl.className = 'tuner__status tuner__status--ok';
    } else if (cents < 0) {
      statusEl.textContent = 'Zu tief';
      statusEl.className = 'tuner__status tuner__status--low';
    } else {
      statusEl.textContent = 'Zu hoch';
      statusEl.className = 'tuner__status tuner__status--high';
    }
  }

  function clearReading() {
    noteEl.textContent = '--';
    freqEl.textContent = '0.0 Hz';
    centsEl.textContent = '0 ct';
    setNeedle(0);
    hasSmooth = false;
    stringButtons.forEach(b => b.classList.remove('tuner__string--active', 'tuner__string--ok'));
  }

  function markActiveString(noteName, octave) {
    const label = noteName + octave;
    let matched = false;
    stringButtons.forEach(b => {
      const isMatch = b.dataset.note === label;
      b.classList.toggle('tuner__string--active', isMatch);
      if (isMatch) matched = true;
    });
    if (!matched) {
      // also match by note name only (ignore octave) if nothing exact
      stringButtons.forEach(b => {
        b.classList.toggle('tuner__string--active', b.dataset.note.replace(/[0-9-]/g, '') === noteName);
      });
    }
  }

  const tuner = new Tuner();

  tuner.onStatus = function (msg) {
    statusEl.textContent = msg;
    if (msg === 'Mikrofon aus') {
      statusEl.className = 'tuner__status';
      startBtn.textContent = 'Stimmgerät starten';
      startBtn.classList.remove('tuner__button--stop');
      clearReading();
    }
  };

  tuner.onUpdate = function (freq) {
    if (!freq) {
      // keep last display briefly? just soften to center
      if (hasSmooth) {
        smoothCents = smoothCents * 0.9;
        setNeedle(smoothCents);
      }
      return;
    }

    const info = freqToNote(freq);
    let cents = info.cents;
    let displayName = info.name;
    let displayOctave = info.octave;
    let displayFreq = freq;

    // Wenn eine Zielsaite gewählt ist, Abweichung zur Zielsaite anzeigen
    if (targetFreq) {
      cents = 1200 * Math.log2(freq / targetFreq);
    }

    // smoothing
    if (!hasSmooth) { smoothCents = cents; hasSmooth = true; }
    else { smoothCents = smoothCents * 0.75 + cents * 0.25; }

    noteEl.textContent = displayName;
    noteEl.innerHTML = displayName + '<small>' + displayOctave + '</small>';
    freqEl.textContent = freq.toFixed(1) + ' Hz';
    const rounded = Math.round(smoothCents);
    centsEl.textContent = (rounded > 0 ? '+' : '') + rounded + ' ct';
    setNeedle(smoothCents);
    setStatusByCents(smoothCents);

    // mark which string is closest (by detected note)
    const detected = freqToNote(freq);
    markActiveString(detected.name, detected.octave);
    // green when in tune on active
    stringButtons.forEach(b => {
      const isMatch = b.classList.contains('tuner__string--active');
      b.classList.toggle('tuner__string--ok', isMatch && Math.abs(smoothCents) <= 5);
    });
  };

  startBtn.addEventListener('click', async () => {
    if (tuner.isRunning) {
      await tuner.stop();
      startBtn.textContent = 'Stimmgerät starten';
      startBtn.classList.remove('tuner__button--stop');
    } else {
      startBtn.textContent = 'Starte …';
      await tuner.start();
      if (tuner.isRunning) {
        startBtn.textContent = 'Stimmgerät stoppen';
        startBtn.classList.add('tuner__button--stop');
      } else {
        startBtn.textContent = 'Stimmgerät starten';
        startBtn.classList.remove('tuner__button--stop');
      }
    }
  });

  // Referenzton
  const toneBtn = document.getElementById('tunerTone');
  let toneCtx = null;
  let toneOsc = null;
  let toneGain = null;
  let playingFreq = null;
  const octaveUp = true; // Referenzton eine Oktave höher (besser hörbar)

  function stopTone() {
    if (toneOsc) {
      try { toneOsc.stop(); } catch (e) {}
      try { toneOsc.disconnect(); } catch (e) {}
      toneOsc = null;
    }
    if (toneGain) {
      try { toneGain.disconnect(); } catch (e) {}
      toneGain = null;
    }
    playingFreq = null;
    if (toneBtn) {
      toneBtn.textContent = 'Referenzton';
      toneBtn.classList.remove('tuner__button--tone-active');
    }
  }

  function effectiveToneFreq(freq) {
    return octaveUp ? freq * 2 : freq;
  }

  async function playTone(freq) {
    stopTone();
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!toneCtx) toneCtx = new AudioCtx();
    if (toneCtx.state === 'suspended') await toneCtx.resume();
    toneOsc = toneCtx.createOscillator();
    toneGain = toneCtx.createGain();
    toneOsc.type = 'sine';
    toneOsc.frequency.value = effectiveToneFreq(freq);
    toneGain.gain.value = 0.2;
    toneOsc.connect(toneGain);
    toneGain.connect(toneCtx.destination);
    toneOsc.start();
    playingFreq = freq;
    if (toneBtn) {
      toneBtn.textContent = 'Ton stoppen';
      toneBtn.classList.add('tuner__button--tone-active');
    }
  }

  if (toneBtn) {
    toneBtn.addEventListener('click', async () => {
      const freq = targetFreq || 55.0; // Standard: A1
      if (playingFreq === freq) {
        stopTone();
      } else {
        await playTone(freq);
      }
    });
  }



  stringButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      const freq = parseFloat(btn.dataset.freq);
      const note = btn.dataset.note;
      if (targetFreq === freq) {
        targetFreq = null;
        btn.classList.remove('tuner__string--selected');
        hintEl.textContent = 'Tipp: Zupfe eine einzelne Saite und lasse sie ausklingen.';
        stopTone();
      } else {
        targetFreq = freq;
        stringButtons.forEach(b => b.classList.remove('tuner__string--selected'));
        btn.classList.add('tuner__string--selected');
        const name = note.replace(/[0-9-]/g, '');
        hintEl.textContent = 'Zielsaite: ' + name + ' (' + freq.toFixed(2) + ' Hz). Zupfe die Saite und stimme auf die Mitte.';
        if (playingFreq !== null) {
          playTone(freq);
        }
      }
    });
  });
})();
