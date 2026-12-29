<?php

declare(strict_types=1);

namespace app\tests\Functional;

use app\models\User;
use app\tests\Fixtures\UserFixture;
use app\tests\Support\FunctionalTester;

final class SignupCest
{
    public function _fixtures(): array
    {
        return [
            'users' => UserFixture::class,
        ];
    }

    public function openSignupPage(FunctionalTester $I): void
    {
        $I->amOnRoute('site/signup');
        $I->see('Реєстрація автора', 'h1');
        $I->seeElement('#signup-form');
    }

    public function signupWithEmptyFormShowsErrors(FunctionalTester $I): void
    {
        $I->amOnRoute('site/signup');
        $I->submitForm('#signup-form', []);
        $I->see('Поле «Логін» є обов’язковим для заповнення.');
        $I->see('Поле «Електронна пошта» є обов’язковим для заповнення.');
        $I->see('Поле «Пароль» є обов’язковим для заповнення.');
        $I->see('Поле «Підтвердження пароля» є обов’язковим для заповнення.');
    }

    public function signupWithInvalidAndDuplicateDataShowsErrors(FunctionalTester $I): void
    {
        $I->amOnRoute('site/signup');
        $I->submitForm('#signup-form', [
            'SignupForm[username]' => 'author1',
            'SignupForm[email]' => 'author1@example.com',
            'SignupForm[password]' => 'StrongPass123',
            'SignupForm[password_confirm]' => 'MismatchPass123',
        ]);

        $I->see('Автор із таким логіном уже зареєстрований.');
        $I->see('Ця електронна пошта вже використовується.');
        $I->see('Паролі не збігаються.');
    }

    public function signupSuccessfullyCreatesUserAndRedirectsToLogin(FunctionalTester $I): void
    {
        $I->amOnRoute('site/signup');
        $I->submitForm('#signup-form', [
            'SignupForm[username]' => 'new_author_ui',
            'SignupForm[email]' => 'NewUser@Example.com',
            'SignupForm[password]' => 'StrongPass123',
            'SignupForm[password_confirm]' => 'StrongPass123',
        ]);

        $I->see('Реєстрація успішна! Тепер ви можете увійти у свій обліковий запис автора.');
        $I->see('Вхід для автора', 'h1');
        $I->seeRecord(User::class, [
            'username' => 'new_author_ui',
            'email' => 'newuser@example.com',
        ]);
    }

    public function loggedInUserIsRedirectedFromSignup(FunctionalTester $I): void
    {
        $I->amLoggedInAs(1);
        $I->amOnRoute('site/signup');
        $I->dontSeeElement('#signup-form');
    }
}