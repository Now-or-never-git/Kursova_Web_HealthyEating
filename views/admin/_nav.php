<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use yii\bootstrap5\Html;

$controllerId = Yii::$app->controller->id;
?>
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <?= Html::a('Статті', ['/admin-post/index'], [
            'class' => 'nav-link' . ($controllerId === 'admin-post' ? ' active' : ''),
        ]) ?>
    </li>
    <li class="nav-item">
        <?= Html::a('Категорії', ['/admin-category/index'], [
            'class' => 'nav-link' . ($controllerId === 'admin-category' ? ' active' : ''),
        ]) ?>
    </li>
    <li class="nav-item">
        <?= Html::a('Мітки', ['/admin-tag/index'], [
            'class' => 'nav-link' . ($controllerId === 'admin-tag' ? ' active' : ''),
        ]) ?>
    </li>
    <li class="nav-item">
        <?= Html::a('Відгуки', ['/admin-review/index'], [
            'class' => 'nav-link' . ($controllerId === 'admin-review' ? ' active' : ''),
        ]) ?>
    </li>
</ul>