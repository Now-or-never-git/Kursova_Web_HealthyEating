<?php

declare(strict_types=1);

/**
 * Стандартна картка статті (для сітки 2–3 колонки).
 *
 * @var yii\web\View $this
 * @var app\models\Post $model
 * @var array|string|null $url Посилання на повну статтю (необов'язково)
 */

use yii\helpers\Html;
use yii\helpers\StringHelper;

$url ??= null;
$excerpt = StringHelper::truncateWords(trim(strip_tags($model->content)), 28, '…');
$title = Html::encode($model->title);
?>
<article class="he-card">
    <div class="he-card-media">
        <?php if ($model->getImageUrl() !== null): ?>
            <?= Html::img($model->getImageUrl(), ['alt' => $model->title, 'loading' => 'lazy']) ?>
        <?php else: ?>
            <span class="he-card-placeholder" aria-hidden="true">&#129367;</span>
        <?php endif ?>
        <?php if ($model->category !== null): ?>
            <?= Html::a(Html::encode($model->category->name), ['/site/index', 'category' => $model->category->slug], [
                'class' => 'he-badge',
            ]) ?>
        <?php endif ?>
    </div>
    <div class="he-card-body">
        <time class="he-card-date" datetime="<?= Html::encode($model->published_at) ?>">
            <?= Yii::$app->formatter->asDate($model->published_at, 'long') ?>
        </time>
        <h3 class="he-card-title"><?= $url !== null ? Html::a($title, $url, ['class' => 'stretched-link']) : $title ?></h3>
        <p class="he-card-excerpt"><?= Html::encode($excerpt) ?></p>
        <?php if ($model->tags): ?>
            <ul class="he-tags">
                <?php foreach ($model->tags as $tag): ?>
                    <li>#<?= Html::encode($tag->name) ?></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </div>
</article>
