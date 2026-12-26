<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var app\models\PostSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array<int, string> $categories */

use app\models\Post;
use yii\bootstrap5\Html;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Керування статтями';
?>
<div class="admin-post-index">
    <?= $this->render('/admin/_nav') ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">
            <?= Html::encode($this->title) ?>
        </h1>
        <?= Html::a('Створити статтю', ['create'], ['class' => 'btn btn-success']) ?>
    </div>

    <?= GridView::widget([
        'options' => ['class' => 'grid-view table-responsive'],
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'emptyText' => 'У вас ще немає жодної статті.',
        'tableOptions' => ['class' => 'table table-striped table-bordered align-middle'],
        'columns' => [
            [
                'attribute' => 'id',
                'headerOptions' => ['style' => 'width: 72px;'],
            ],
            [
                'label' => 'Фото',
                'format' => 'raw',
                'contentOptions' => ['style' => 'width: 76px;'],
                'value' => static function (Post $model): string {
                        if ($model->getImageUrl() === null) {
                            return '<span class="text-body-secondary small">—</span>';
                        }
                        return Html::img($model->getImageUrl(), [
                            'alt' => $model->title,
                            'class' => 'rounded object-fit-cover',
                            'style' => 'width: 60px; height: 42px;',
                        ]);
                    },
            ],
            [
                'attribute' => 'title',
                'contentOptions' => ['style' => 'max-width: 320px;'],
            ],
            [
                'attribute' => 'category_id',
                'label' => 'Категорія',
                'filter' => $categories,
                'value' => static fn(Post $model): string => $model->category?->name ?? '—',
            ],
            [
                'label' => 'Мітки',
                'format' => 'raw',
                'value' => static function (Post $model): string {
                        if (empty($model->tags)) {
                            return '<span class="text-body-secondary">—</span>';
                        }
                        $badges = array_map(
                            static fn($tag) => Html::tag('span', '#' . Html::encode($tag->name), ['class' => 'badge text-bg-secondary me-1']),
                            $model->tags
                        );
                        return implode('', $badges);
                    },
            ],
            [
                'attribute' => 'published_at',
                'label' => 'Дата публікації',
            ],
            [
                'class' => ActionColumn::class,
                'headerOptions' => ['style' => 'width: 84px;'],
                'contentOptions' => ['class' => 'text-nowrap text-center'],
                'urlCreator' => static fn(string $action, Post $model): string => Url::toRoute([$action, 'id' => $model->id]),
                'buttons' => [
                    'delete' => static fn(string $url, Post $model): string => Html::button(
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
                                'title' => 'Видалити статтю?',
                                'before' => 'Статтю «',
                                'name' => $model->title,
                                'after' => '» буде видалено назавжди разом із її коментарями та відгуками.',
                            ],
                        ],
                    ),
                ],
            ],
        ],
    ]) ?>
</div>
<?= $this->render('/admin/_delete_modal') ?>