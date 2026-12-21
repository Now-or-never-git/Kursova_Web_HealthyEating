<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use app\models\Category;
use yii\bootstrap5\Html;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Керування категоріями';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="admin-category-index">
    <?= $this->render('/admin/_nav') ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">
            <?= Html::encode($this->title) ?>
        </h1>
        <?= Html::a('Додати категорію', ['create'], ['class' => 'btn btn-success']) ?>
    </div>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'tableOptions' => ['class' => 'table table-striped table-bordered align-middle'],
        'columns' => [
            'id',
            'name',
            'slug',
            'description',
            [
                'label' => 'Статей',
                'value' => static fn(Category $model): int => (int) $model->getPosts()->count(),
            ],
            [
                'class' => ActionColumn::class,
                'template' => '{update} {delete}',
                'urlCreator' => static fn(string $action, Category $model): string => Url::toRoute([$action, 'id' => $model->id]),
            ],
        ],
    ]) ?>
</div>