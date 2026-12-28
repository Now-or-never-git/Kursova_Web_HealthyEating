<?php

declare(strict_types=1);

namespace app\tests\Unit\Models;

use app\models\User;
use app\tests\Fixtures\UserFixture;
use Codeception\Test\Unit;

final class UserTest extends Unit
{
    public function _fixtures(): array
    {
        return [
            'users' => UserFixture::class,
        ];
    }

    public function testFindIdentity(): void
    {
        $user = User::findIdentity(1);

        verify($user)->notEmpty();
        verify($user->username)->equals('author1');
        verify($user->getId())->equals(1);
        verify(User::findIdentity(999))->empty();
    }

    public function testFindByUsername(): void
    {
        $user = User::findByUsername('author1');

        verify($user)->notEmpty();
        verify($user->email)->equals('author1@example.com');
        verify(User::findByUsername('non_existing_user'))->empty();
    }

    public function testFindIdentityByAccessTokenReturnsNull(): void
    {
        verify(User::findIdentityByAccessToken('any-token'))->empty();
    }

    public function testValidateAuthKeyAndPassword(): void
    {
        $user = User::findByUsername('author1');

        verify($user->validateAuthKey('test-auth-key-author-1-000000000'))->true();
        verify($user->validateAuthKey('wrong-key'))->false();

        verify($user->validatePassword('Password123!'))->true();
        verify($user->validatePassword('WrongPassword!'))->false();
    }

    public function testSetPasswordAndGenerateAuthKey(): void
    {
        $user = new User();
        $user->setPassword('MySecretPass99');
        $user->generateAuthKey();

        verify($user->password_hash)->notEquals('MySecretPass99');
        verify($user->validatePassword('MySecretPass99'))->true();
        verify(strlen($user->auth_key))->equals(32);
    }
}