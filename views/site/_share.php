<?php

declare(strict_types=1);

/**
 * Кнопки поширення статті в соцмережах (Facebook, X, Telegram).
 *
 * @var yii\web\View $this
 * @var app\models\Post $model
 */

use yii\helpers\Html;
use yii\helpers\Url;

$url = Url::to(['/site/view', 'id' => $model->id], true);
// назва => [посилання поширення, клас іконки Bootstrap Icons, модифікатор кольору]
$networks = [
    'Facebook' => [
        'https://www.facebook.com/sharer/sharer.php?' . http_build_query(['u' => $url]),
        'bi-facebook',
        'facebook',
    ],
    'X' => [
        'https://x.com/intent/post?' . http_build_query(['url' => $url, 'text' => $model->title]),
        'bi-twitter-x',
        'x',
    ],
    'Telegram' => [
        'https://t.me/share/url?' . http_build_query(['url' => $url, 'text' => $model->title]),
        'bi-telegram',
        'telegram',
    ],
];

// Іконки соцмереж (шрифт Bootstrap Icons) підвантажуються лише на сторінці статті.
$this->registerCssFile('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');
?>
<section class="he-share" aria-label="Поділитися статтею">
    <span class="he-share-label">Поділитися:</span>
    <?php foreach ($networks as $name => [$shareUrl, $icon, $modifier]): ?>
        <?= Html::a(
            Html::tag('i', '', ['class' => 'bi ' . $icon, 'aria-hidden' => 'true'])
            . Html::tag('span', Html::encode($name), ['class' => 'visually-hidden']),
            $shareUrl,
            [
                'class' => 'he-share-btn he-share-btn--' . $modifier,
                'target' => '_blank',
                'rel' => 'noopener noreferrer',
                'title' => 'Поділитися у ' . $name,
            ],
        ) ?>
    <?php endforeach ?>
</section>
