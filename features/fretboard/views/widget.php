<div class="fretboard" id="fretboardApp">
    <div class="fretboard__title">Interaktives Griffbrett</div>
    <div class="fretboard__subtitle">für E-Bass</div>

    <div class="fretboard__controls">
        <div class="fretboard__controlGroup">
            <span class="fretboard__label">Note</span>
            <div class="fretboard__notes" id="fbNotes" role="group" aria-label="Note wählen">
                <button class="fretboard__noteBtn" data-note="C">C</button>
                <button class="fretboard__noteBtn" data-note="C#">C#</button>
                <button class="fretboard__noteBtn" data-note="D">D</button>
                <button class="fretboard__noteBtn" data-note="D#">D#</button>
                <button class="fretboard__noteBtn" data-note="E">E</button>
                <button class="fretboard__noteBtn" data-note="F">F</button>
                <button class="fretboard__noteBtn" data-note="F#">F#</button>
                <button class="fretboard__noteBtn" data-note="G">G</button>
                <button class="fretboard__noteBtn" data-note="G#">G#</button>
                <button class="fretboard__noteBtn" data-note="A">A</button>
                <button class="fretboard__noteBtn" data-note="A#">A#</button>
                <button class="fretboard__noteBtn" data-note="B">H</button>
            </div>
        </div>

        <div class="fretboard__controlRow">
            <label class="fretboard__selectLabel">Bünde
                <select class="fretboard__select" id="fbFrets">
                    <option value="12">12</option>
                    <option value="20" selected>20</option>
                    <option value="21">21</option>
                    <option value="22">22</option>
                    <option value="24">24</option>
                </select>
            </label>
            <label class="fretboard__selectLabel">Stimmung
                <select class="fretboard__select" id="fbTuning">
                    <option value="E1,A1,D2,G2" selected>4-saitig (E–A–D–G)</option>
                    <option value="B0,E1,A1,D2,G2">5-saitig (H–E–A–D–G)</option>
                    <option value="B0,E1,A1,D2,G2,C3">6-saitig (H–E–A–D–G–C)</option>
                </select>
            </label>
            <label class="fretboard__selectLabel">Vorzeichen
                <select class="fretboard__select" id="fbAccidental">
                    <option value="sharp" selected># (Kreuze)</option>
                    <option value="flat">b (Bs)</option>
                </select>
            </label>
            <label class="fretboard__selectLabel fretboard__selectLabel--inline">
                <input type="checkbox" id="fbSound">
                <span>Ton bei Klick</span>
            </label>
            <button class="fretboard__clearBtn" id="fbClear" type="button">Auswahl löschen</button>
        </div>
    </div>

    <div class="fretboard__info" id="fbInfo" aria-live="polite">Wähle eine Note oder klicke auf das Griffbrett.</div>

    <div class="fretboard__scroll">
        <svg class="fretboard__svg" id="fbSvg" xmlns="http://www.w3.org/2000/svg" role="group" aria-label="Bass-Griffbrett"></svg>
    </div>

    <p class="fretboard__hint">Tipp: Klicke auf einen Bund, um die Note zu sehen. Markierte Punkte zeigen alle Lagen der gewählten Note.</p>
</div>
