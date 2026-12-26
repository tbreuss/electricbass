<?php

class FretboardCest
{
    public function _before(\FunctionalTester $I)
    {
        $I->amOnPage('/tools/griffbrett');
    }

    public function openFretboardPage(\FunctionalTester $I)
    {
        $I->see('Interaktives Griffbrett', '.fretboard__title');
    }

    public function seeFretboardControls(\FunctionalTester $I)
    {
        $I->see('Note');
        $I->see('Bünde');
        $I->see('Stimmung');
        $I->see('Vorzeichen');
    }

    public function seeNoteButtons(\FunctionalTester $I)
    {
        $I->seeElement('.fretboard__noteBtn[data-note="C"]');
        $I->seeElement('.fretboard__noteBtn[data-note="B"]');
        $I->seeElement('#fbSvg');
    }

    public function seeTuningOptions(\FunctionalTester $I)
    {
        $I->see('4-saitig (E–A–D–G)');
        $I->see('5-saitig (H–E–A–D–G)');
        $I->see('6-saitig (H–E–A–D–G–C)');
    }
}
