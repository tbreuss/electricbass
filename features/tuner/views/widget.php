<div class="tuner">
    <div class="tuner__title">Online Stimmgerät</div>
    <div class="tuner__subtitle">für E-Bass</div>

    <div class="tuner__readout">
        <div class="tuner__note" id="tunerNote">--</div>
        <div class="tuner__freq" id="tunerFreq">0.0 Hz</div>
    </div>

    <div class="tuner__gauge">
        <div class="tuner__gaugeScale">
            <span>-50</span><span>-25</span><span>0</span><span>+25</span><span>+50</span>
        </div>
        <div class="tuner__gaugeTrack">
            <div class="tuner__gaugeCenter"></div>
            <div class="tuner__gaugeNeedle" id="tunerNeedle"></div>
        </div>
        <div class="tuner__cents" id="tunerCents">0 ct</div>
    </div>

    <div class="tuner__status" id="tunerStatus">Mikrofon aus</div>

    <div class="tuner__strings" id="tunerStrings" aria-label="Saitenwahl">
        <button class="tuner__string" data-note="B0" data-freq="30.87">H<span>B0</span></button>
        <button class="tuner__string" data-note="E1" data-freq="41.20">E<span>E1</span></button>
        <button class="tuner__string" data-note="A1" data-freq="55.00">A<span>A1</span></button>
        <button class="tuner__string" data-note="D2" data-freq="73.42">D<span>D2</span></button>
        <button class="tuner__string" data-note="G2" data-freq="98.00">G<span>G2</span></button>
        <button class="tuner__string" data-note="C3" data-freq="130.81">C<span>C3</span></button>
    </div>

    <div class="tuner__controls">
        <button class="tuner__button tuner__button--start" id="tunerStart">Stimmgerät starten</button>
        <button class="tuner__button tuner__button--tone" id="tunerTone">Referenzton</button>
    </div>

    <p class="tuner__hint" id="tunerHint">Tipp: Zupfe eine einzelne Saite und lasse sie ausklingen.</p>
</div>
