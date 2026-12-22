<?php

class SearchCest
{
    public function _before(\FunctionalTester $I)
    {
        $I->amOnPage('/suche');
    }

    public function openSearchPage(\FunctionalTester $I)
    {
        $I->see('Suche', 'h1');
    }

}
