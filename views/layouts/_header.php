<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
use yii\helpers\Html;

$username = Html::encode(Yii::$app->user->identity?->username ?? '');

$items = [
    ['label' => 'Головна', 'url' => ['/site/index']],
    ['label' => 'Статистика', 'url' => ['/site/statistics']],
    [
        'label' => 'Адмін-панель',
        'url' => ['/admin-post/index'],
        'visible' => !Yii::$app->user->isGuest,
    ],
    [
        'label' => 'Реєстрація',
        'url' => ['/site/signup'],
        'visible' => Yii::$app->user->isGuest,
    ],
    [
        'label' => 'Вхід',
        'url' => ['/site/login'],
        'linkOptions' => ['class' => 'nav-link he-nav-cta'],
        'visible' => Yii::$app->user->isGuest,
    ],
    [
        'label' => 'Вихід (' . $username . ')',
        'url' => ['/site/logout'],
        'linkOptions' => ['data-method' => 'post', 'class' => 'nav-link logout'],
        'visible' => !Yii::$app->user->isGuest,
    ],
];

?>
<header id="header" class="he-header sticky-top">
    <?php NavBar::begin([
        'brandLabel' => '<span class="he-brand-mark" aria-hidden="true">&#127823;</span>'
            . '<span class="he-brand-text">' . Html::encode(Yii::$app->name) . '</span>',
        'brandUrl' => Yii::$app->homeUrl,
        'options' => ['class' => 'navbar-expand-lg he-navbar'],
        'innerContainerOptions' => ['class' => 'container'],
    ]) ?>
    <?= Nav::widget([
        'options' => ['class' => 'navbar-nav ms-auto align-items-lg-center'],
        'items' => $items,
    ]) ?>
    <?= Html::button('&#127769;', [
        'id' => 'theme-toggle',
        'class' => 'btn he-theme-toggle ms-lg-2',
        'aria-label' => 'Увімкнути темну тему',
    ]) ?>
    <?php NavBar::end() ?>
</header>
