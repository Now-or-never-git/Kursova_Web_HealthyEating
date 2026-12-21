<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var app\models\Post $model */

use yii\bootstrap5\Html;
use yii\widgets\DetailView;

$this->title = $model->title;
$this->params['breadcrumbs'][] = ['label' => 'Керування статтями', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="admin-post-view">
    <?= $this->render('/admin/_nav') ?>

    <h1 class="h3 mb-3">
        <?= Html::encode($this->title) ?>
    </h1>

    <div class="d-flex gap-2 mb-3">
        <?= Html::a('Редагувати', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::beginForm(['delete', 'id' => $model->id], 'post', ['class' => 'd-inline']) ?>
        <?= Html::submitButton('Видалити', [
            'class' => 'btn btn-danger',
            'data-confirm' => 'Ви впевнені, що хочете видалити цю статтю?',
        ]) ?>
        <?= Html::endForm() ?>
        <?= Html::a('До списку', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
</div>
 
       <?= DetailView::widget([
           'model' => $model,
           'attributes' => [
               'id',
               'title',
               [
                   'label' => 'Категорія',
                   'value' => $model->category?->name ?? '—',
               ],
               [
                   'label' => 'Автор',
                   'value' => $model->author?->username ?? '—',
               ],
               [
                   'label' => 'Мітки',
                   'format' => 'raw',
                   'value' => static function () use ($model): string {
                      if (empty($model->tags)) {
                          return '—';
                      }
                      return implode(' ', array_map(
                          static fn($tag) => Html::tag('span', '#' . Html::encode($tag->name), ['class' => 'badge text-bg-secondary']),
                          $model->tags
                      ));
                  },
               ],
               'published_at',
               [
                   'attribute' => 'content',
                   'format' => 'raw',
                   'value' => nl2br(Html::encode($model->content)),
               ],
               [
                   'attribute' => 'image',
                   'format' => 'raw',
                   'value' => static function () use ($model): string {
                      if ($model->getImageUrl() === null) {
                          return '<span class="text-body-secondary">Зображення не завантажено</span>';
                      }
                      return Html::img($model->getImageUrl(), [
                          'alt' => $model->title,
                          'class' => 'img-fluid rounded border',
                          'style' => 'max-height: 300px;',
                      ]);
                  },
               ],
               'created_at',
               'updated_at',
           ],
       ]) ?>
</div>