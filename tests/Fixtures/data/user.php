<?php

declare(strict_types=1);

$hash = Yii::$app->security->generatePasswordHash('Password123!', 4);

return [
    'author1' => [
        'id' => 1,
        'username' => 'author1',
        'email' => 'author1@example.com',
        'password_hash' => $hash,
        'auth_key' => 'test-auth-key-author-1-000000000',
        'created_at' => '2026-12-01 10:00:00',
    ],
    'author2' => [
        'id' => 2,
        'username' => 'author2',
        'email' => 'author2@example.com',
        'password_hash' => $hash,
        'auth_key' => 'test-auth-key-author-2-000000000',
        'created_at' => '2026-12-01 10:05:00',
    ],
];