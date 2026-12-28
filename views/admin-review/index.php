<?php

declare(strict_types=1);

/**
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var int $pendingCount
 * @var array{db: int, file: int, match: bool} $jsonStatus
 */

use app\models\Review;
use yii\bootstrap5\BootstrapPluginAsset;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Відгуки';

BootstrapPluginAsset::register($this);
$this->registerJs(<<<'JS'
document.getElementById('delete-review-modal').addEventListener('show.bs.modal', (event) => {
    const button = event.relatedTarget;
    const modal = event.currentTarget;
    modal.querySelector('form').action = button.dataset.url;
    modal.querySelector('[data-review-author]').textContent = button.dataset.author;
});
JS);
?>
<div class="admin-review-index">
    <?= $this->render('/admin/_nav') ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0"><?= Html::encode($this->title) ?></h1>
        <span class="badge <?= $pendingCount > 0 ? 'text-bg-warning' : 'text-bg-secondary' ?>">
            Чекають перевірки: <?= $pendingCount ?>
        </span>
    </div>

    <div class="alert <?= $jsonStatus['match'] ? 'alert-success' : 'alert-warning' ?> d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>
            Усі відгуки сайту: у базі даних — <strong><?= $jsonStatus['db'] ?></strong>,
            у файлі comments.json — <strong><?= $jsonStatus['file'] ?></strong>.
            <?= $jsonStatus['match'] ? 'ID збігаються.' : 'ID не збігаються.' ?>
        </span>
        <?php if (!$jsonStatus['match']): ?>
            <?= Html::beginForm(['sync'], 'post') ?>
            <?= Html::submitButton('Синхронізувати', ['class' => 'btn btn-warning btn-sm']) ?>
            <?= Html::endForm() ?>
        <?php endif ?>
    </div>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'emptyText' => 'На ваші статті ще немає відгуків.',
        'tableOptions' => ['class' => 'table table-bordered align-middle'],
        'options' => ['class' => 'grid-view table-responsive'],
        'rowOptions' => static fn(Review $model): array => $model->moderation_status === Review::STATUS_PENDING
            ? ['class' => 'table-warning']
            : [],
        'columns' => [
            [
                'label' => 'Стаття',
                'format' => 'raw',
                'value' => static fn(Review $model): string => Html::a(
                    Html::encode($model->post->title),
                    ['/site/view', 'id' => $model->post_id],
                ),
            ],
            'author_name',
            'rating',
            'content:ntext',
            [
                'attribute' => 'created_at',
                'value' => static fn(Review $model): string => (new DateTime($model->created_at))->format('d.m.Y, H:i'),
            ],
            [
                'attribute' => 'moderation_status',
                'value' => static fn(Review $model): string => Review::statusLabels()[$model->moderation_status]
                    ?? $model->moderation_status,
            ],
            [
                'label' => 'Дії',
                'format' => 'raw',
                'contentOptions' => ['class' => 'text-nowrap'],
                'value' => static function (Review $model): string {
                        if ($model->moderation_status !== Review::STATUS_PENDING) {
                            return '—';
                        }

                        return Html::beginForm(['approve', 'id' => $model->id], 'post', ['class' => 'd-inline'])
                            . Html::submitButton('Схвалити', ['class' => 'btn btn-success btn-sm me-1'])
                            . Html::endForm()
                            . Html::button('Видалити', [
                                'class' => 'btn btn-outline-danger btn-sm',
                                'data' => [
                                    'bs-toggle' => 'modal',
                                    'bs-target' => '#delete-review-modal',
                                    'url' => Url::to(['delete', 'id' => $model->id]),
                                    'author' => $model->author_name,
                                ],
                            ]);
                    },
            ],
        ],
    ]) ?>
</div>

<div class="modal fade" id="delete-review-modal" tabindex="-1" aria-labelledby="delete-review-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="delete-review-title">Видалити відгук?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрити"></button>
            </div>
            <div class="modal-body">
                Відгук від <strong data-review-author></strong> буде видалено назавжди.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Скасувати</button>
                <?= Html::beginForm('', 'post') ?>
                <?= Html::submitButton('Видалити', ['class' => 'btn btn-danger']) ?>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</div>