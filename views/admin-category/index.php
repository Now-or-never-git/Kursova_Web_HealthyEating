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
        'options' => ['class' => 'grid-view table-responsive'],
        'dataProvider' => $dataProvider,
        'tableOptions' => ['class' => 'table table-striped table-bordered align-middle'],
        'columns' => [
            [
                'attribute' => 'id',
                'headerOptions' => ['style' => 'width: 72px;'],
            ],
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
                'headerOptions' => ['style' => 'width: 84px;'],
                'contentOptions' => ['class' => 'text-nowrap text-center'],
                'urlCreator' => static fn(string $action, Category $model): string => Url::toRoute([$action, 'id' => $model->id]),
                'buttons' => [
                    'delete' => static fn(string $url, Category $model): string => Html::button(
                        '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.125em"><path d="M2 4h12M5.5 4V2.5h5V4M6.5 7v5M9.5 7v5M3.5 4l.8 9.5a1 1 0 0 0 1 .9h5.4a1 1 0 0 0 1-.9L12.5 4"/></svg>',
                        [
                            'type' => 'button',
                            'class' => 'btn btn-link p-0 border-0 align-baseline',
                            'title' => 'Видалити',
                            'aria-label' => 'Видалити',
                            'data' => [
                                'bs-toggle' => 'modal',
                                'bs-target' => '#admin-delete-modal',
                                'url' => $url,
                                'title' => 'Видалити категорію?',
                                'before' => 'Категорію «',
                                'name' => $model->name,
                                'after' => '» буде видалено назавжди.',
                            ],
                        ],
                    ),
                ],
            ],
        ],
    ]) ?>
</div>
<?= $this->render('/admin/_delete_modal') ?>