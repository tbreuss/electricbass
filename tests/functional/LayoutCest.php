<?php

class LayoutCest
{
    public function _before(\FunctionalTester $I)
    {
        $I->amOnPage('/sitemap');
    }

    public function openPage(\FunctionalTester $I)
    {
        // heading
        $I->see('Sitemap', 'h1');

        $I->see('▲ nach oben');

        // footer
        $I->see('Über ELECTRICBASS', '.footer__title');
        $I->see('Kontakt & Info', '.footer__title');

        $links = [
            'Impressum',
            'Kontakt',
            'Sitemap',
            'Facebook',
            'X.com'
        ];

        foreach ($links as $link) {
            $I->see($link, '.footer__list');
        }

        // bottom
        $I->see('© 1998-' . date('Y') . ' ELECTRICBASS');
        $I->see('tebe.ch');
    }

}
