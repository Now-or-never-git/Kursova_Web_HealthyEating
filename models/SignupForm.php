<?php

declare(strict_types=1);

namespace app\models;

use yii\base\Model;

/**
 * Форма реєстрації нового автора блогу.
 */
class SignupForm extends Model
{
    public string $username = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirm = '';

    public function rules(): array
    {
        return [
            [['username', 'email'], 'trim'],
            [
                ['username', 'email', 'password', 'password_confirm'],
                'required',
                'message' => 'Поле «{attribute}» є обов’язковим для заповнення.',
            ],

            [
                'username',
                'string',
                'min' => 3,
                'max' => 50,
                'tooShort' => 'Логін має містити щонайменше 3 символи.',
                'tooLong' => 'Логін не може перевищувати 50 символів.',
            ],
            [
                'username',
                'match',
                'pattern' => '/^[a-zA-Z0-9_]+$/',
                'message' => 'Логін може містити лише латинські літери, цифри та символ підкреслення.',
            ],
            [
                'username',
                'unique',
                'targetClass' => User::class,
                'targetAttribute' => 'username',
                'message' => 'Автор із таким логіном уже зареєстрований.',
            ],

            [
                'email',
                'string',
                'max' => 100,
                'tooLong' => 'Електронна пошта не може перевищувати 100 символів.',
            ],
            [
                'email',
                'email',
                'message' => 'Введіть коректну адресу електронної пошти.',
            ],
            [
                'email',
                'unique',
                'targetClass' => User::class,
                'targetAttribute' => 'email',
                'message' => 'Ця електронна пошта вже використовується.',
            ],

            [
                'password',
                'string',
                'min' => 8,
                'max' => 64,
                'tooShort' => 'Пароль має містити щонайменше 8 символів.',
                'tooLong' => 'Пароль не може перевищувати 64 символи.',
            ],
            [
                'password_confirm',
                'compare',
                'compareAttribute' => 'password',
                'message' => 'Паролі не збігаються.',
            ],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'username' => 'Логін',
            'email' => 'Електронна пошта',
            'password' => 'Пароль',
            'password_confirm' => 'Підтвердження пароля',
        ];
    }

    /**
     * Реєструє нового автора після проходження всіх правил валідації.
     */
    public function signup(): ?User
    {
        if (!$this->validate()) {
            return null;
        }

        $user = new User();
        $user->username = $this->username;
        $user->email = mb_strtolower($this->email);
        $user->setPassword($this->password);
        $user->generateAuthKey();

        return $user->save() ? $user : null;
    }
}