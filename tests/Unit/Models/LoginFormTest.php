<?php

declare(strict_types=1);

namespace app\tests\Unit\Models;

use app\models\LoginForm;
use app\tests\Fixtures\UserFixture;
use Codeception\Test\Unit;
use Yii;
use yii\base\Security;

final class LoginFormTest extends Unit
{
    public function _fixtures(): array
    {
        return [
            'users' => UserFixture::class,
        ];
    }

    protected function _after(): void
    {
        Yii::$app->user->logout();
    }

    public function testEmptyCredentialsFailValidation(): void
    {
        $model = new LoginForm(new Security());

        verify($model->login())->false();
        verify($model->errors)->arrayHasKey('username');
        verify($model->errors)->arrayHasKey('password');
        verify(Yii::$app->user->isGuest)->true();
    }

    public function testLoginNonExistingUser(): void
    {
        $model = new LoginForm(new Security(), [
            'username' => 'no_such_author',
            'password' => 'Password123!',
        ]);

        verify($model->login())->false();
        verify($model->getFirstError('password'))->equals('Неправильний логін або пароль.');
        verify(Yii::$app->user->isGuest)->true();
    }

    public function testLoginWrongPassword(): void
    {
        $model = new LoginForm(new Security(), [
            'username' => 'author1',
            'password' => 'wrong_password',
        ]);

        verify($model->login())->false();
        verify($model->getFirstError('password'))->equals('Неправильний логін або пароль.');
        verify(Yii::$app->user->isGuest)->true();
    }

    public function testLoginCorrectCredentials(): void
    {
        $model = new LoginForm(new Security(), [
            'username' => '  author1  ',
            'password' => 'Password123!',
        ]);

        verify($model->login())->true();
        verify($model->errors)->arrayHasNotKey('password');
        verify(Yii::$app->user->isGuest)->false();
        verify(Yii::$app->user->id)->equals(1);
    }
}