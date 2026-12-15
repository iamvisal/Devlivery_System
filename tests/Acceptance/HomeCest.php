<?php

declare(strict_types=1);

namespace app\tests\Acceptance;

use app\tests\Support\AcceptanceTester;
use yii\helpers\Url;

/**
 * End-to-end: the public booking landing page renders its hero and brand.
 */
final class HomeCest
{
    public function ensureThatHomePageWorks(AcceptanceTester $I): void
    {
        $I->amOnPage(Url::toRoute('/site/index'));
        $I->see('Send a parcel across Phnom Penh', 'h1');
        $I->see('visal Delivery');
    }
}
