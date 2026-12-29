<?php

declare(strict_types=1);

return [
    'passed5' => [
        'id' => 1,
        'post_id' => 1,
        'author_name' => 'Олена',
        'rating' => 5,
        'content' => 'Дуже корисна стаття, дякую!',
        'moderation_status' => 'preliminary_check_passed',
        'created_at' => '2026-12-03 12:00:00',
    ],
    'passed4' => [
        'id' => 2,
        'post_id' => 1,
        'author_name' => 'Андрій',
        'rating' => 4,
        'content' => 'Гарні поради щодо харчування.',
        'moderation_status' => 'preliminary_check_passed',
        'created_at' => '2026-12-04 12:00:00',
    ],
    'approved4' => [
        'id' => 3,
        'post_id' => 1,
        'author_name' => 'Марія',
        'rating' => 4,
        'content' => 'Спробую такий сніданок завтра.',
        'moderation_status' => 'approved',
        'created_at' => '2026-12-05 12:00:00',
    ],
    'pending1' => [
        'id' => 4,
        'post_id' => 1,
        'author_name' => 'Гість',
        'rating' => 1,
        'content' => 'Найкраще казино тільки тут.',
        'moderation_status' => 'pending_review',
        'created_at' => '2026-12-06 12:00:00',
    ],
    'pendingOnly' => [
        'id' => 5,
        'post_id' => 2,
        'author_name' => 'Гість',
        'rating' => 2,
        'content' => 'Купуйте зараз наші добавки.',
        'moderation_status' => 'pending_review',
        'created_at' => '2026-12-07 12:00:00',
    ],
];
