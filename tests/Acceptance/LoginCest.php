<?php

declare(strict_types=1);

namespace app\tests\Acceptance;

use app\tests\Support\AcceptanceTester;
use yii\helpers\Url;

/**
 * End-to-end: the login page renders its form. The shared LoginForm accepts a
 * username OR email, so the label is "Username or email".
 */
final class LoginCest
{
    public function ensureThatLoginPageRenders(AcceptanceTester $I): void
    {
        $I->amOnPage(Url::toRoute('/site/login'));
        $I->see('Sign in', 'h1');
        $I->seeElement('#login-form');
        $I->seeElement('input[name="LoginForm[username]"]');
        $I->seeElement('input[name="LoginForm[password]"]');
    }
}
