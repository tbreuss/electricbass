class Metronome {
  constructor() {
    this.bpm = 100;
    this.beatsPerBar = 4;
    this.subdivision = 1; // 1=Viertel, 2=Achtel, 3=Triolen, 4=16tel
    this.accent = 0; // 0=nur 1. Schlag, 1=jeder Schlag, 2=jeder 2. (used when grouping is null)
    this.grouping = null; // e.g. [3,2] or [2,2,3]; overrides accent when set
    this.swing = 50; // 50 = gerade
    this.volume = 0.75;

    this.audioContext = null;
    this.isRunning = false;
    this.intervalID = null;
    this.nextNoteTime = 0;
    this.currentTick = 0;
    this.lookahead = 25;
    this.scheduleAheadTime = 0.1;
    this.onBeat = null;
  }

  isAccentBeat(beatIndex) {
    if (beatIndex === 0) return true;
    if (Array.isArray(this.grouping) && this.grouping.length > 0) {
      let pos = 0;
      for (let i = 0; i < this.grouping.length; i++) {
        if (beatIndex === pos) return true;
        pos += this.grouping[i];
      }
      return false;
    }
    return this.accent > 0 && beatIndex % this.accent === 0;
  }

  nextNote() {
    const secondsPerBeat = 60.0 / this.bpm;
    const sub = this.subdivision;
    const subIndex = this.currentTick % sub;

    if (sub === 2) {
      const sw = this.swing / 100;
      this.nextNoteTime += secondsPerBeat * (subIndex === 0 ? sw : (1 - sw));
    } else {
      this.nextNoteTime += secondsPerBeat / sub;
    }

    this.currentTick++;
    if (this.currentTick >= this.beatsPerBar * sub) {
      this.currentTick = 0;
    }
  }

  scheduleNote(time) {
    const sub = this.subdivision;
    const isOnBeat = (this.currentTick % sub) === 0;
    const beatIndex = Math.floor(this.currentTick / sub);
    const isAccent = this.isAccentBeat(beatIndex);

    if (this.onBeat && isOnBeat) {
      const delay = Math.max(0, (time - this.audioContext.currentTime) * 1000);
      const beatsPerBar = this.beatsPerBar;
      setTimeout(() => {
        if (this.isRunning) {
          this.onBeat({ beatIndex, beatsPerBar, isAccent });
        }
      }, delay);
    }

    let volume = this.volume;
    if (!isOnBeat) {
      volume = this.volume * 0.25;
    }

    if (volume <= 0) {
      return;
    }

    const osc = this.audioContext.createOscillator();
    osc.frequency.value = (isOnBeat && isAccent) ? 1000 : 800;

    const gain = this.audioContext.createGain();
    gain.gain.value = 1;
    gain.gain.exponentialRampToValueAtTime(volume, time + 0.001);
    gain.gain.exponentialRampToValueAtTime(0.001, time + 0.02);

    osc.connect(gain);
    gain.connect(this.audioContext.destination);

    osc.start(time);
    osc.stop(time + 0.03);
  }

  scheduler() {
    while (this.nextNoteTime < this.audioContext.currentTime + this.scheduleAheadTime) {
      this.scheduleNote(this.nextNoteTime);
      this.nextNote();
    }
  }

  start() {
    if (this.isRunning) return;

    if (this.audioContext == null) {
      this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
    }

    this.isRunning = true;
    this.currentTick = 0;
    this.nextNoteTime = this.audioContext.currentTime + 0.05;
    this.intervalID = setInterval(() => this.scheduler(), this.lookahead);
  }

  stop() {
    this.isRunning = false;
    clearInterval(this.intervalID);
  }

  startStop() {
    if (this.isRunning) {
      this.stop();
    } else {
      this.start();
    }
  }
}
