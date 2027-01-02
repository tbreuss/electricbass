<div class="amp">
    <h1 class="amp__title">Amp-Simulator</h1>
    <div class="amp__subtitle">für E-Bass · lernen durch Hören</div>

    <div class="amp__panel amp__panel--source">
        <div class="amp__row amp__row--source">
            <div class="amp__field">
                <span class="amp__label">Quelle</span>
                <div class="amp__toggle-group" id="ampSourceGroup">
                    <button class="amp__toggle amp__toggle--active" data-source="demo">Demo-Loop</button>
                    <button class="amp__toggle" data-source="mic">Bass / Interface</button>
                </div>
            </div>
            <div class="amp__field amp__field--device" id="ampDeviceField">
                <label class="amp__label" for="ampDevice">Eingang</label>
                <select class="amp__select" id="ampDevice">
                    <option value="">Standard-Eingang</option>
                </select>
            </div>
            <div class="amp__field amp__field--actions">
                <span class="amp__label">&nbsp;</span>
                <button class="amp__button amp__button--start" id="ampStart">Demo starten</button>
            </div>
        </div>
        <div class="amp__row amp__row--meta">
            <label class="amp__check"><input type="checkbox" id="ampMonitor"> Monitoring (Live-Signal hörbar)</label>
            <span class="amp__status" id="ampStatus">Bereit. Demo-Loop benötigt kein Audio-Interface.</span>
        </div>
        <p class="amp__warning" id="ampWarning">Bei „Bass / Interface“ bitte <strong>Kopfhörer</strong> verwenden, sonst kann es zu Rückkopplungen kommen. Monitoring ist standardmässig aus.</p>
    </div>

    <div class="amp__panel">
        <div class="amp__panel-head amp__panel-head--preset">
            <div class="amp__field amp__field--preset">
                <label class="amp__label" for="ampPresetSelect">Stil-Preset</label>
                <select class="amp__select amp__select--preset" id="ampPresetSelect">
                    <option value="flat">Neutral</option>
                    <option value="motown">Motown / Warm</option>
                    <option value="jazz">Jazz / Round</option>
                    <option value="funk">Funk / Tight</option>
                    <option value="reggae">Reggae / Dub</option>
                    <option value="slap">Slap / Scoop</option>
                    <option value="rock">Rock / Punch</option>
                    <option value="pickmetal">Pick / Rock-Metal</option>
                    <option value="pbass">P-Bass (klassisch, Finger)</option>
                    <option value="jaco">Jaco / Bridge-Growl</option>
                    <option value="fretless">Fretless / Mwah</option>
                    <option value="modern">Modern / Bright</option>
                    <option value="hifi">Hi-Fi / Solo-Bass</option>
                    <option value="overdrive">Overdrive</option>
                </select>
            </div>
            <div class="amp__preset-desc-wrap">
                <span class="amp__label">Klang-Charakter</span>
                <span class="amp__preset-desc" id="ampPresetDesc">Neutraler Ausgangssound zum Vergleichen (alles flach).</span>
            </div>
        </div>
    </div>

    <div class="amp__modules">
        <section class="amp__module" id="moduleEq3">
            <div class="amp__module-head">
                <div>
                    <h2 class="amp__module-title">3-Band-EQ</h2>
                    <div class="amp__module-sub">klassischer Amp</div>
                </div>
                <label class="amp__bypass"><input type="checkbox" id="eq3Enabled" checked> Aktiv</label>
            </div>
            <div class="amp__knobs">
                <div class="amp__knob">
                    <label class="amp__knob-label" for="eq3Bass">Bass</label>
                    <input class="amp__range" type="range" id="eq3Bass" min="-12" max="12" step="0.5" value="0">
                    <div class="amp__knob-value" id="eq3BassVal">0 dB</div>
                    <div class="amp__knob-hint">80 Hz</div>
                </div>
                <div class="amp__knob">
                    <label class="amp__knob-label" for="eq3Mid">Mitten</label>
                    <input class="amp__range" type="range" id="eq3Mid" min="-12" max="12" step="0.5" value="0">
                    <div class="amp__knob-value" id="eq3MidVal">0 dB</div>
                    <div class="amp__knob-hint">800 Hz</div>
                </div>
                <div class="amp__knob">
                    <label class="amp__knob-label" for="eq3Treble">Höhen</label>
                    <input class="amp__range" type="range" id="eq3Treble" min="-12" max="12" step="0.5" value="0">
                    <div class="amp__knob-value" id="eq3TrebleVal">0 dB</div>
                    <div class="amp__knob-hint">3.2 kHz</div>
                </div>
            </div>
        </section>

        <section class="amp__module" id="modulePeq">
            <div class="amp__module-head">
                <div>
                    <h2 class="amp__module-title">Parametrischer EQ</h2>
                    <div class="amp__module-sub">gezielt formen</div>
                </div>
                <label class="amp__bypass"><input type="checkbox" id="peqEnabled"> Aktiv</label>
            </div>
            <div class="amp__peq-bands">
                <div class="amp__peq-band">
                    <div class="amp__peq-band-name">Band 1 · Low</div>
                    <div class="amp__peq-knobs">
                        <div class="amp__knob amp__knob--sm">
                            <label class="amp__knob-label" for="peq1Freq">Freq</label>
                            <input class="amp__range" type="range" id="peq1Freq" min="40" max="400" step="1" value="80">
                            <div class="amp__knob-value" id="peq1FreqVal">80 Hz</div>
                        </div>
                        <div class="amp__knob amp__knob--sm">
                            <label class="amp__knob-label" for="peq1Gain">Gain</label>
                            <input class="amp__range" type="range" id="peq1Gain" min="-12" max="12" step="0.5" value="0">
                            <div class="amp__knob-value" id="peq1GainVal">0 dB</div>
                        </div>
                        <div class="amp__knob amp__knob--sm">
                            <label class="amp__knob-label" for="peq1Q">Q</label>
                            <input class="amp__range" type="range" id="peq1Q" min="0.3" max="8" step="0.1" value="1.0">
                            <div class="amp__knob-value" id="peq1QVal">1.0</div>
                        </div>
                    </div>
                </div>
                <div class="amp__peq-band">
                    <div class="amp__peq-band-name">Band 2 · Mid</div>
                    <div class="amp__peq-knobs">
                        <div class="amp__knob amp__knob--sm">
                            <label class="amp__knob-label" for="peq2Freq">Freq</label>
                            <input class="amp__range" type="range" id="peq2Freq" min="200" max="2500" step="1" value="800">
                            <div class="amp__knob-value" id="peq2FreqVal">800 Hz</div>
                        </div>
                        <div class="amp__knob amp__knob--sm">
                            <label class="amp__knob-label" for="peq2Gain">Gain</label>
                            <input class="amp__range" type="range" id="peq2Gain" min="-12" max="12" step="0.5" value="0">
                            <div class="amp__knob-value" id="peq2GainVal">0 dB</div>
                        </div>
                        <div class="amp__knob amp__knob--sm">
                            <label class="amp__knob-label" for="peq2Q">Q</label>
                            <input class="amp__range" type="range" id="peq2Q" min="0.3" max="8" step="0.1" value="1.0">
                            <div class="amp__knob-value" id="peq2QVal">1.0</div>
                        </div>
                    </div>
                </div>
                <div class="amp__peq-band">
                    <div class="amp__peq-band-name">Band 3 · High</div>
                    <div class="amp__peq-knobs">
                        <div class="amp__knob amp__knob--sm">
                            <label class="amp__knob-label" for="peq3Freq">Freq</label>
                            <input class="amp__range" type="range" id="peq3Freq" min="1000" max="8000" step="1" value="3200">
                            <div class="amp__knob-value" id="peq3FreqVal">3200 Hz</div>
                        </div>
                        <div class="amp__knob amp__knob--sm">
                            <label class="amp__knob-label" for="peq3Gain">Gain</label>
                            <input class="amp__range" type="range" id="peq3Gain" min="-12" max="12" step="0.5" value="0">
                            <div class="amp__knob-value" id="peq3GainVal">0 dB</div>
                        </div>
                        <div class="amp__knob amp__knob--sm">
                            <label class="amp__knob-label" for="peq3Q">Q</label>
                            <input class="amp__range" type="range" id="peq3Q" min="0.3" max="8" step="0.1" value="1.0">
                            <div class="amp__knob-value" id="peq3QVal">1.0</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="amp__module" id="moduleDrive">
            <div class="amp__module-head">
                <div>
                    <h2 class="amp__module-title">Overdrive</h2>
                    <div class="amp__module-sub">Sättigung &amp; Biss</div>
                </div>
                <label class="amp__bypass"><input type="checkbox" id="driveEnabled"> Aktiv</label>
            </div>
            <div class="amp__knobs">
                <div class="amp__knob">
                    <label class="amp__knob-label" for="driveAmount">Drive</label>
                    <input class="amp__range" type="range" id="driveAmount" min="0" max="100" step="1" value="20">
                    <div class="amp__knob-value" id="driveAmountVal">20%</div>
                    <div class="amp__knob-hint">Sättigung</div>
                </div>
                <div class="amp__knob">
                    <label class="amp__knob-label" for="driveTone">Tone</label>
                    <input class="amp__range" type="range" id="driveTone" min="200" max="8000" step="10" value="2500">
                    <div class="amp__knob-value" id="driveToneVal">2500 Hz</div>
                    <div class="amp__knob-hint">Tiefpass</div>
                </div>
                <div class="amp__knob">
                    <label class="amp__knob-label" for="driveLevel">Level</label>
                    <input class="amp__range" type="range" id="driveLevel" min="0" max="100" step="1" value="80">
                    <div class="amp__knob-value" id="driveLevelVal">80%</div>
                    <div class="amp__knob-hint">Ausgang</div>
                </div>
            </div>
        </section>
    </div>

    <div class="amp__panel amp__panel--master">
        <div class="amp__row amp__row--master">
            <div class="amp__field amp__field--master">
                <label class="amp__label" for="ampMaster">Master-Lautstärke</label>
                <input class="amp__range amp__range--master" type="range" id="ampMaster" min="0" max="100" step="1" value="75">
                <span class="amp__knob-value" id="ampMasterVal">75%</span>
            </div>
            <div class="amp__field">
                <label class="amp__check"><input type="checkbox" id="ampBypassAll"> Alle Effekte bypass</label>
            </div>
            <div class="amp__field amp__field--viz">
                <div class="amp__viz-head">
                    <span class="amp__label">Spektrum</span>
                    <div class="amp__toggle-group amp__toggle-group--small" id="ampVizMode">
                        <button class="amp__toggle" data-viz="pre" type="button">Pre</button>
                        <button class="amp__toggle amp__toggle--active" data-viz="post" type="button">Post</button>
                    </div>
                </div>
                <canvas class="amp__viz" id="ampViz" width="420" height="96" aria-label="Spektrum-Anzeige"></canvas>
            </div>
        </div>
    </div>
</div>
