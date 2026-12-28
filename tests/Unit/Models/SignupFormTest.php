<?php

declare(strict_types=1);

namespace app\tests\Unit\Models;

use app\models\SignupForm;
use app\models\User;
use app\tests\Fixtures\UserFixture;
use Codeception\Test\Unit;

final class SignupFormTest extends Unit
{
    public function _fixtures(): array
    {
        return [
            'users' => UserFixture::class,
        ];
    }

    public function testEmptyFieldsFailValidation(): void
    {
        $form = new SignupForm();

        verify($form->signup())->empty();
        verify($form->errors)->arrayHasKey('username');
        verify($form->errors)->arrayHasKey('email');
        verify($form->errors)->arrayHasKey('password');
        verify($form->errors)->arrayHasKey('password_confirm');
    }

    public function testUsernameLengthAndFormatValidation(): void
    {
        $tooShort = new SignupForm([
            'username' => 'ab',
            'email' => 'valid1@example.com',
            'password' => 'StrongPass123',
            'password_confirm' => 'StrongPass123',
        ]);
        verify($tooShort->validate())->false();
        verify($tooShort->getFirstError('username'))->equals('Логін має містити щонайменше 3 символи.');

        $tooLong = new SignupForm([
            'username' => str_repeat('a', 51),
            'email' => 'valid2@example.com',
            'password' => 'StrongPass123',
            'password_confirm' => 'StrongPass123',
        ]);
        verify($tooLong->validate())->false();
        verify($tooLong->getFirstError('username'))->equals('Логін не може перевищувати 50 символів.');

        $invalidChars = new SignupForm([
            'username' => 'автор-1',
            'email' => 'valid3@example.com',
            'password' => 'StrongPass123',
            'password_confirm' => 'StrongPass123',
        ]);
        verify($invalidChars->validate())->false();
        verify($invalidChars->getFirstError('username'))
            ->equals('Логін може містити лише латинські літери, цифри та символ підкреслення.');
    }

    public function testEmailFormatAndLengthValidation(): void
    {
        $invalid = new SignupForm([
            'username' => 'new_user_1',
            'email' => 'not-an-email',
            'password' => 'StrongPass123',
            'password_confirm' => 'StrongPass123',
        ]);
        verify($invalid->validate())->false();
        verify($invalid->getFirstError('email'))->equals('Введіть коректну адресу електронної пошти.');

        $tooLong = new SignupForm([
            'username' => 'new_user_2',
            'email' => str_repeat('a', 92) . '@test.com',
            'password' => 'StrongPass123',
            'password_confirm' => 'StrongPass123',
        ]);
        verify($tooLong->validate())->false();
        verify($tooLong->getFirstError('email'))->equals('Електронна пошта не може перевищувати 100 символів.');
    }

    public function testPasswordLengthAndConfirmMismatch(): void
    {
        $tooShort = new SignupForm([
            'username' => 'new_user_3',
            'email' => 'pass1@example.com',
            'password' => '1234567',
            'password_confirm' => '1234567',
        ]);
        verify($tooShort->validate())->false();
        verify($tooShort->getFirstError('password'))->equals('Пароль має містити щонайменше 8 символів.');

        $tooLong = new SignupForm([
            'username' => 'new_user_4',
            'email' => 'pass2@example.com',
            'password' => str_repeat('x', 65),
            'password_confirm' => str_repeat('x', 65),
        ]);
        verify($tooLong->validate())->false();
        verify($tooLong->getFirstError('password'))->equals('Пароль не може перевищувати 64 символи.');

        $mismatch = new SignupForm([
            'username' => 'new_user_5',
            'email' => 'pass3@example.com',
            'password' => 'StrongPass123',
            'password_confirm' => 'DifferentPass123',
        ]);
        verify($mismatch->validate())->false();
        verify($mismatch->getFirstError('password_confirm'))->equals('Паролі не збігаються.');
    }

    public function testUniqueUsernameAndEmailValidation(): void
    {
        $form = new SignupForm([
            'username' => 'author1',
            'email' => 'author1@example.com',
            'password' => 'StrongPass123',
            'password_confirm' => 'StrongPass123',
        ]);

        verify($form->signup())->empty();
        verify($form->getFirstError('username'))->equals('Автор із таким логіном уже зареєстрований.');
        verify($form->getFirstError('email'))->equals('Ця електронна пошта вже використовується.');
    }

    public function testSuccessfulSignupCreatesUser(): void
    {
        $form = new SignupForm([
            'username' => '  fresh_author_1  ',
            'email' => '  Fresh.Author@Example.COM  ',
            'password' => 'StrongPass123',
            'password_confirm' => 'StrongPass123',
        ]);

        $user = $form->signup();

        verify($user)->notEmpty();
        verify($user->id)->notEmpty();
        verify($user->username)->equals('fresh_author_1');
        verify($user->email)->equals('fresh.author@example.com');
        verify($user->password_hash)->notEquals('StrongPass123');
        verify($user->validatePassword('StrongPass123'))->true();
        verify(strlen($user->auth_key))->equals(32);

        $saved = User::findByUsername('fresh_author_1');
        verify($saved)->notEmpty();
        verify($saved->email)->equals('fresh.author@example.com');
    }
}