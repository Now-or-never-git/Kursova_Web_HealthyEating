<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var app\models\Post $model */
/** @var array<int, string> $categories */
/** @var array<int, string> $tags */

use yii\bootstrap5\Html;

$this->title = 'Редагування: ' . $model->title;
$this->params['breadcrumbs'][] = ['label' => 'Керування статтями', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->title, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Редагування';
?>
<div class="admin-post-update">
    <?= $this->render('/admin/_nav') ?>
    <h1 class="h3 mb-3">
        <?= Html::encode($this->title) ?>
    </h1>
    <?= $this->render('_form', compact('model', 'categories', 'tags')) ?>
</div>