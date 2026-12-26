(function () {
  const SVG_NS = 'http://www.w3.org/2000/svg';
  const NOTE_NAMES = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
  const NOTE_DISPLAY_SHARP = {
    'C': 'C', 'C#': 'C#', 'D': 'D', 'D#': 'D#', 'E': 'E', 'F': 'F',
    'F#': 'F#', 'G': 'G', 'G#': 'G#', 'A': 'A', 'A#': 'A#', 'B': 'H'
  };
  const NOTE_DISPLAY_FLAT = {
    'C': 'C', 'C#': 'Db', 'D': 'D', 'D#': 'Eb', 'E': 'E', 'F': 'F',
    'F#': 'Gb', 'G': 'G', 'G#': 'Ab', 'A': 'A', 'A#': 'B', 'B': 'H'
  };

  const svg = document.getElementById('fbSvg');
  const infoEl = document.getElementById('fbInfo');
  const fretsSelect = document.getElementById('fbFrets');
  const tuningSelect = document.getElementById('fbTuning');
  const accidentalSelect = document.getElementById('fbAccidental');
  const clearBtn = document.getElementById('fbClear');
  const soundToggle = document.getElementById('fbSound');
  const noteButtons = Array.from(document.querySelectorAll('.fretboard__noteBtn'));

  let audioCtx = null;

  if (!svg) return;

  let selectedNote = null; // e.g. 'C#'
  let selectedPos = null;  // { stringIndex, fret }

  function parseNoteName(s) {
    // s like "E1", "C#2", "Bb2"
    const m = s.match(/^([A-G](?:#|b)?)(-?\d+)$/);
    if (!m) return null;
    let name = m[1];
    const octave = parseInt(m[2], 10);
    const flatToSharp = { Db: 'C#', Eb: 'D#', Gb: 'F#', Ab: 'G#', Bb: 'A#' };
    if (flatToSharp[name]) name = flatToSharp[name];
    return { name, octave };
  }

  function noteIndex(name) {
    return NOTE_NAMES.indexOf(name);
  }

  function noteAt(openName, openOctave, fret) {
    const idx = noteIndex(openName);
    const midi = (openOctave + 1) * 12 + idx + fret;
    const name = NOTE_NAMES[((midi % 12) + 12) % 12];
    const octave = Math.floor(midi / 12) - 1;
    return { name, octave, midi };
  }

  function getTuning() {
    return tuningSelect.value.split(',').map(parseNoteName).filter(Boolean);
  }

  function getFretCount() {
    return parseInt(fretsSelect.value, 10);
  }

  function currentDisplayMap() {
    return accidentalSelect && accidentalSelect.value === 'flat' ? NOTE_DISPLAY_FLAT : NOTE_DISPLAY_SHARP;
  }

  function displayName(name) {
    return currentDisplayMap()[name] || name;
  }

  function updateNoteButtonLabels() {
    const map = currentDisplayMap();
    noteButtons.forEach(btn => {
      btn.textContent = map[btn.dataset.note] || btn.dataset.note;
    });
  }

  function setInfo(text) {
    infoEl.textContent = text;
  }

  function clearSelection() {
    selectedNote = null;
    selectedPos = null;
    noteButtons.forEach(b => {
      b.classList.remove('fretboard__noteBtn--active');
      b.setAttribute('aria-pressed', 'false');
    });
    render();
    setInfo('Wähle eine Note oder klicke auf das Griffbrett.');
  }

  function render() {
    const tuning = getTuning(); // low to high
    const fretCount = getFretCount();
    const strings = tuning.slice().reverse(); // high to low (top to bottom)

    const marginLeft = 38;
    const marginRight = 16;
    const marginTop = 20;
    const marginBottom = 35;
    const stringGap = 36;
    const nutX = marginLeft;
    const fretWidth = fretCount <= 12 ? 68 : fretCount <= 20 ? 56 : fretCount <= 22 ? 54 : 52;
    const boardWidth = fretCount * fretWidth;
    const height = marginTop + (strings.length - 1) * stringGap + marginBottom;
    const width = marginLeft + boardWidth + marginRight;

    svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
    svg.setAttribute('width', '100%');
    svg.style.height = 'auto';
    svg.style.maxWidth = width + 'px';

    while (svg.firstChild) svg.removeChild(svg.firstChild);

    const defs = el('defs');
    defs.innerHTML = `
      <filter id="fbShadow" x="-20%" y="-20%" width="140%" height="140%">
        <feDropShadow dx="0" dy="1" stdDeviation="1" flood-color="#000" flood-opacity="0.25"/>
      </filter>
    `;
    svg.appendChild(defs);

    // background
    const bg = el('rect', { x: 0, y: 0, width, height, fill: '#2a2f36', rx: 6 });
    svg.appendChild(bg);

    // fretboard area
    const fbTop = marginTop;
    const fbBottom = marginTop + (strings.length - 1) * stringGap;
    const fbHeight = fbBottom - fbTop;

    const board = el('rect', {
      x: nutX, y: fbTop - 10, width: boardWidth, height: fbHeight + 20,
      fill: '#3a2f25', rx: 2
    });
    svg.appendChild(board);

    // nut
    svg.appendChild(el('rect', {
      x: nutX - 4, y: fbTop - 10, width: 5, height: fbHeight + 20,
      fill: '#d8d2c8', rx: 1
    }));

    // frets
    for (let f = 1; f <= fretCount; f++) {
      const x = nutX + f * fretWidth;
      svg.appendChild(el('line', {
        x1: x, y1: fbTop - 10, x2: x, y2: fbBottom + 10,
        stroke: '#9a8f82', 'stroke-width': f % 12 === 0 ? 2.5 : 1.5
      }));
    }

    // fret numbers
    for (let f = 0; f <= fretCount; f++) {
      const x = f === 0 ? nutX - 18 : nutX + (f - 0.5) * fretWidth;
      const label = el('text', {
        x, y: fbBottom + 28,
        'text-anchor': 'middle',
        'font-size': '11',
        fill: '#a8adb3',
        'font-family': 'Arial, sans-serif'
      });
      label.textContent = String(f);
      svg.appendChild(label);
    }

    // position markers (dots)
    const dotFrets = [3, 5, 7, 9, 12, 15, 17, 19, 21, 24];
    dotFrets.forEach(f => {
      if (f > fretCount) return;
      const x = nutX + (f - 0.5) * fretWidth;
      const isDouble = f % 12 === 0;
      const dotY = fbTop + fbHeight / 2;
      if (isDouble) {
        svg.appendChild(el('circle', { cx: x, cy: dotY - stringGap * 0.8, r: 4, fill: '#7a7168' }));
        svg.appendChild(el('circle', { cx: x, cy: dotY + stringGap * 0.8, r: 4, fill: '#7a7168' }));
      } else {
        svg.appendChild(el('circle', { cx: x, cy: dotY, r: 4, fill: '#7a7168' }));
      }
    });

    // strings and notes
    strings.forEach((s, row) => {
      const y = fbTop + row * stringGap;
      const thickness = 1 + (strings.length - 1 - row) * 0.6;
      svg.appendChild(el('line', {
        x1: nutX - 4, y1: y, x2: nutX + boardWidth, y2: y,
        stroke: '#c8b89a', 'stroke-width': thickness
      }));

      // string label (hidden when open string is shown as marker)
      const openNote = noteAt(s.name, s.octave, 0);
      const openMatched = (selectedNote !== null && openNote.name === selectedNote) || (selectedPos && selectedPos.row === row && selectedPos.fret === 0);
      if (!openMatched) {
        const label = el('text', {
          x: 18, y: y + 4,
          'text-anchor': 'middle',
          'font-size': '13',
          fill: '#d7dbe0',
          'font-family': 'Arial, sans-serif',
          'font-weight': '700'
        });
        label.textContent = displayName(s.name);
        svg.appendChild(label);
      }

      for (let fret = 0; fret <= fretCount; fret++) {
        const n = noteAt(s.name, s.octave, fret);
        const isMatch = selectedNote !== null && n.name === selectedNote;
        const isSelectedPos = selectedPos && selectedPos.row === row && selectedPos.fret === fret;
        const isOpen = fret === 0;
        const x = isOpen ? 18 : nutX + (fret - 0.5) * fretWidth;

        // hit area
        const fretLabel = fret === 0 ? 'Leersaite' : fret + '. Bund';
        const hit = el('rect', {
          x: isOpen ? 0 : nutX + (fret - 1) * fretWidth,
          y: y - stringGap / 2,
          width: isOpen ? nutX : fretWidth,
          height: stringGap,
          fill: 'transparent',
          cursor: 'pointer',
          tabindex: '0',
          focusable: 'true',
          role: 'button',
          'aria-label': displayName(s.name) + '-Saite, ' + fretLabel + ', ' + displayName(n.name)
        });
        hit.addEventListener('click', () => onPosClick(row, fret, s, n));
        hit.addEventListener('keydown', (e) => {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            onPosClick(row, fret, s, n);
          }
        });
        svg.appendChild(hit);

        // show marker if note is selected or this pos is selected
        if (isMatch || isSelectedPos) {
          const r = 13;
          const fill = isSelectedPos ? '#f0b429' : (n.name === selectedNote ? '#2a9d6a' : '#555');
          const textFill = isSelectedPos ? '#1e1e1e' : '#fff';
          svg.appendChild(el('circle', {
            cx: x, cy: y, r,
            fill: fill,
            stroke: isSelectedPos ? '#ffd36a' : 'none',
            'stroke-width': isSelectedPos ? 2 : 0,
            filter: 'url(#fbShadow)',
            'pointer-events': 'none'
          }));
          const t = el('text', {
            x, y: y + 4,
            'text-anchor': 'middle',
            'font-size': '10',
            fill: textFill,
            'font-family': 'Arial, sans-serif',
            'font-weight': '700',
            'pointer-events': 'none'
          });
          t.textContent = displayName(n.name);
          svg.appendChild(t);
        }
      }
    });

    // marker when nothing selected: show all note names on hover/click only (kept clean)
  }

  function midiToFreq(midi) {
    return 440 * Math.pow(2, (midi - 69) / 12);
  }

  async function playNote(midi) {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!audioCtx) audioCtx = new AudioCtx();
    if (audioCtx.state === 'suspended') await audioCtx.resume();

    const freq = midiToFreq(midi);
    const now = audioCtx.currentTime;
    const osc = audioCtx.createOscillator();
    const gain = audioCtx.createGain();

    osc.type = 'sine';
    osc.frequency.value = freq;

    gain.gain.setValueAtTime(0.0001, now);
    gain.gain.exponentialRampToValueAtTime(0.2, now + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.9);

    osc.connect(gain);
    gain.connect(audioCtx.destination);
    osc.start(now);
    osc.stop(now + 0.95);
  }

  function onPosClick(row, fret, stringInfo, noteInfo) {
    selectedPos = { row, fret };
    const stringName = displayName(stringInfo.name);
    const noteName = displayName(noteInfo.name);
    const fretLabel = fret === 0 ? 'Leersaite' : fret + '. Bund';
    setInfo(`${noteName}  –  ${stringName}-Saite, ${fretLabel} (${noteName}${noteInfo.octave})`);

    // also select this note for highlighting
    selectedNote = noteInfo.name;
    noteButtons.forEach(b => {
      const active = b.dataset.note === selectedNote;
      b.classList.toggle('fretboard__noteBtn--active', active);
      b.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    render();

    if (soundToggle && soundToggle.checked) {
      playNote(noteInfo.midi);
    }
  }

  function el(name, attrs) {
    const node = document.createElementNS(SVG_NS, name);
    if (attrs) {
      Object.keys(attrs).forEach(k => node.setAttribute(k, attrs[k]));
    }
    return node;
  }

  noteButtons.forEach(btn => {
    btn.setAttribute('aria-pressed', 'false');
    btn.addEventListener('click', () => {
      const note = btn.dataset.note;
      if (selectedNote === note) {
        clearSelection();
        return;
      }
      selectedNote = note;
      selectedPos = null;
      noteButtons.forEach(b => {
        const active = b.dataset.note === selectedNote;
        b.classList.toggle('fretboard__noteBtn--active', active);
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      setInfo(`${displayName(note)} – alle Positionen auf dem Griffbrett sind markiert.`);
      render();
    });
  });

  fretsSelect.addEventListener('change', () => { selectedPos = null; render(); });
  tuningSelect.addEventListener('change', () => { selectedPos = null; render(); });
  if (accidentalSelect) {
    accidentalSelect.addEventListener('change', () => {
      updateNoteButtonLabels();
      if (selectedPos && selectedNote) {
        const tuning = getTuning().slice().reverse();
        const s = tuning[selectedPos.row];
        if (s) {
          const n = noteAt(s.name, s.octave, selectedPos.fret);
          const fretLabel = selectedPos.fret === 0 ? 'Leersaite' : selectedPos.fret + '. Bund';
          setInfo(`${displayName(n.name)}  –  ${displayName(s.name)}-Saite, ${fretLabel} (${displayName(n.name)}${n.octave})`);
        }
      } else if (selectedNote) {
        setInfo(`${displayName(selectedNote)} – alle Positionen auf dem Griffbrett sind markiert.`);
      }
      render();
    });
  }
  clearBtn.addEventListener('click', clearSelection);

  updateNoteButtonLabels();
  render();
})();
