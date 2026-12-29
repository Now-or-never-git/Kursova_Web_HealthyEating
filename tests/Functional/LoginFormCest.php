<?php

declare(strict_types=1);

namespace app\tests\Functional;

use app\tests\Fixtures\UserFixture;
use app\tests\Support\FunctionalTester;
use Yii;
use yii\helpers\Url;

final class LoginFormCest
{
    public function _fixtures(): array
    {
        return [
            'users' => UserFixture::class,
        ];
    }

    public function openLoginPage(FunctionalTester $I): void
    {
        $I->amOnRoute('site/login');
        $I->see('Вхід для автора', 'h1');
        $I->seeElement('#login-form');
    }

    public function loginWithEmptyCredentials(FunctionalTester $I): void
    {
        $I->amOnRoute('site/login');
        $I->submitForm('#login-form', []);
        $I->see('Поле «Логін» є обов’язковим для заповнення.');
        $I->see('Поле «Пароль» є обов’язковим для заповнення.');
    }

    public function loginWithWrongCredentials(FunctionalTester $I): void
    {
        $I->amOnRoute('site/login');
        $I->submitForm('#login-form', [
            'LoginForm[username]' => 'author1',
            'LoginForm[password]' => 'wrong_password',
        ]);
        $I->see('Неправильний логін або пароль.');
        $I->seeElement('#login-form');
    }

    public function loginSuccessfullyAndLogout(FunctionalTester $I): void
    {
        $I->amOnRoute('site/login');
        $I->submitForm('#login-form', [
            'LoginForm[username]' => 'author1',
            'LoginForm[password]' => 'Password123!',
        ]);

        $I->see('Вихід (author1)');
        $I->see('Адмін-панель');
        $I->dontSeeElement('#login-form');

        // Вихід дозволено лише POST-запитом
        $I->amOnRoute('site/logout');
        $I->seeResponseCodeIs(405);

        $I->sendAjaxPostRequest(Url::to(['/site/logout']));
        $I->assertTrue(Yii::$app->user->isGuest);
    }

    public function loggedInUserIsRedirectedFromLogin(FunctionalTester $I): void
    {
        $I->amLoggedInAs(1);
        $I->amOnRoute('site/login');
        $I->dontSeeElement('#login-form');
    }
}