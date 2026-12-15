<?php

declare(strict_types=1);

namespace app\tests\Functional;

use common\models\User;
use Yii;
use app\tests\Support\FunctionalTester;

/**
 * Frontend login flow (site/login).
 *
 * Exercises the real shared LoginForm (common\models\LoginForm) against the
 * {{%users}} table. Each test creates its own user so the suite is
 * independent of any seeded credentials.
 */
final class LoginFormCest
{
    private string $username;
    private int $userId = 0;

    public function _before(FunctionalTester $I): void
    {
        $I->amOnRoute('site/login');

        $this->username = 'logintest_' . uniqid('', false);
        $user = new User();
        $user->username = $this->username;
        $user->email = $this->username . '@example.com';
        $user->setPassword('Passw0rd!');
        $user->auth_key = Yii::$app->security->generateRandomString();
        $user->status = User::STATUS_ACTIVE;
        $user->save(false);
        $this->userId = (int) $user->id;
    }

    public function _after(FunctionalTester $I): void
    {
        User::deleteAll(['id' => $this->userId]);
    }

    public function openLoginPage(FunctionalTester $I): void
    {
        $I->see('Sign in', 'h1');
        $I->seeElement('form#login-form');
        $I->seeElement('input[name="LoginForm[username]"]');
        $I->seeElement('input[name="LoginForm[password]"]');
    }

    public function loginWithEmptyCredentials(FunctionalTester $I): void
    {
        $I->submitForm('#login-form', []);
        $I->expectTo('see validation errors');
        $I->see('Username or email cannot be blank.');
        $I->see('Password cannot be blank.');
    }

    public function loginWithWrongCredentials(FunctionalTester $I): void
    {
        $I->submitForm('#login-form', [
            'LoginForm[username]' => $this->username,
            'LoginForm[password]' => 'definitely-wrong',
        ]);
        $I->expectTo('see a generic auth error (no enumeration), and remain anonymous');
        $I->see('Incorrect username or password.');
        $I->assertSame(0, (int) Yii::$app->user->id, 'user must stay anonymous after a failed login');
    }

    public function loginSuccessfully(FunctionalTester $I): void
    {
        $I->submitForm('#login-form', [
            'LoginForm[username]' => $this->username,
            'LoginForm[password]' => 'Passw0rd!',
        ]);
        $I->expectTo('be authenticated as the user created in _before');
        $I->assertSame($this->userId, (int) Yii::$app->user->id, 'login should authenticate the created user');
    }
}
