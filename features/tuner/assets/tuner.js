class Tuner {
  constructor() {
    this.audioContext = null;
    this.analyser = null;
    this.mediaStream = null;
    this.source = null;
    this.buffer = null;
    this.isRunning = false;
    this.rafId = null;
    this.onUpdate = null;
    this.onStatus = null;
  }

  async start() {
    if (this.isRunning) return;
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      this._status('Mikrofon wird von diesem Browser nicht unterstützt.');
      return;
    }
    try {
      this.mediaStream = await navigator.mediaDevices.getUserMedia({
        audio: {
          echoCancellation: false,
          noiseSuppression: false,
          autoGainControl: false
        }
      });
    } catch (e) {
      this._status('Mikrofonzugriff verweigert oder nicht verfügbar.');
      return;
    }

    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    this.audioContext = new AudioCtx();
    this.analyser = this.audioContext.createAnalyser();
    this.analyser.fftSize = 8192;
    this.buffer = new Float32Array(this.analyser.fftSize);
    this.source = this.audioContext.createMediaStreamSource(this.mediaStream);
    this.source.connect(this.analyser);
    this.isRunning = true;
    this._status('Höre zu … (' + this.audioContext.sampleRate + ' Hz)');
    this._tick();
  }

  async stop() {
    this.isRunning = false;
    if (this.rafId) {
      cancelAnimationFrame(this.rafId);
      this.rafId = null;
    }
    if (this.mediaStream) {
      this.mediaStream.getTracks().forEach(t => t.stop());
      this.mediaStream = null;
    }
    if (this.source) {
      try { this.source.disconnect(); } catch (e) {}
      this.source = null;
    }
    if (this.audioContext) {
      try { await this.audioContext.close(); } catch (e) {}
      this.audioContext = null;
    }
    this._status('Mikrofon aus');
    if (this.onUpdate) this.onUpdate(null);
  }

  async startStop() {
    if (this.isRunning) {
      await this.stop();
    } else {
      await this.start();
    }
  }

  _tick() {
    if (!this.isRunning) return;
    this.analyser.getFloatTimeDomainData(this.buffer);
    const freq = this._detectPitch(this.buffer, this.audioContext.sampleRate);
    if (this.onUpdate) this.onUpdate(freq);
    this.rafId = requestAnimationFrame(() => this._tick());
  }

  _status(msg) {
    if (this.onStatus) this.onStatus(msg);
  }

  _detectPitch(buf, sampleRate) {
    // RMS to ignore silence
    let rms = 0;
    for (let i = 0; i < buf.length; i++) rms += buf[i] * buf[i];
    rms = Math.sqrt(rms / buf.length);
    if (rms < 0.008) return null;

    // Autocorrelation
    const size = buf.length;
    const maxLag = Math.floor(sampleRate / 30);   // lowest ~30 Hz
    const minLag = Math.floor(sampleRate / 400);  // highest ~400 Hz (enough for bass)
    let bestLag = -1;
    let bestCorr = 0;

    // normalized autocorrelation
    for (let lag = minLag; lag <= maxLag; lag++) {
      let corr = 0;
      let norm1 = 0;
      let norm2 = 0;
      for (let i = 0; i < size - lag; i++) {
        const a = buf[i];
        const b = buf[i + lag];
        corr += a * b;
        norm1 += a * a;
        norm2 += b * b;
      }
      const denom = Math.sqrt(norm1 * norm2);
      const normCorr = denom > 0 ? corr / denom : 0;
      if (normCorr > bestCorr) {
        bestCorr = normCorr;
        bestLag = lag;
      }
    }

    if (bestLag === -1 || bestCorr < 0.9) return null;

    // Parabolic interpolation around bestLag
    const lag = this._parabolic(buf, bestLag, minLag, maxLag, size);
    const freq = sampleRate / lag;
    if (freq < 25 || freq > 450) return null;
    return freq;
  }

  _parabolic(buf, bestLag, minLag, maxLag, size) {
    const lags = [bestLag - 1, bestLag, bestLag + 1];
    if (lags[0] < minLag || lags[2] > maxLag) return bestLag;
    const vals = lags.map(lag => {
      let corr = 0, n1 = 0, n2 = 0;
      for (let i = 0; i < size - lag; i++) {
        const a = buf[i]; const b = buf[i + lag];
        corr += a * b; n1 += a * a; n2 += b * b;
      }
      const d = Math.sqrt(n1 * n2);
      return d > 0 ? corr / d : 0;
    });
    const a = vals[0], b = vals[1], c = vals[2];
    const denom = (a - 2 * b + c);
    if (denom === 0) return bestLag;
    const delta = (a - c) / (2 * denom);
    return bestLag + delta;
  }
}
