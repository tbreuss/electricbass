<?php

class ImpressumCest
{
    public function _before(\FunctionalTester $I)
    {
        $I->amOnPage('/impressum');
    }

    public function openImpressumPage(\FunctionalTester $I)
    {
        $I->see('Impressum', 'h1');
    }

}
