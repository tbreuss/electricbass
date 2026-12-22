<?php

class ContactCest
{
    public function _before(\FunctionalTester $I)
    {
        $I->amOnPage('/kontakt');
    }

    public function openContactPage(\FunctionalTester $I)
    {
        $I->see('Kontakt', 'h1');
    }

}
