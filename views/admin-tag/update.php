<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var app\models\Tag $model */

use yii\bootstrap5\Html;

$this->title = 'Редагування мітки: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Керування мітками', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Редагування';
?>
<?= $this->render('/admin/_nav') ?>
<h1 class="h3 mb-3">
    <?= Html::encode($this->title) ?>
</h1>
<?= $this->render('_form', ['model' => $model]) ?>