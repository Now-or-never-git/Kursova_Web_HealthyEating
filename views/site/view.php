<?php

declare(strict_types=1);

/**
 * Сторінка окремої статті.
 *
 * @var yii\web\View $this
 * @var app\models\Post $model
 */

use yii\helpers\Html;

$this->title = $model->title . ' — ' . Yii::$app->name;
$paragraphs = $model->getContentParagraphs();
$this->params['meta_description'] = mb_strimwidth($paragraphs[0] ?? '', 0, 160, '…', 'UTF-8');
?>
<article class="site-view">
    <header class="he-post-head">
        <div class="he-post-meta">
            <?php if ($model->category !== null): ?>
                <?= Html::a(Html::encode($model->category->name), ['/site/category', 'slug' => $model->category->slug], [
                    'class' => 'he-badge',
                ]) ?>
            <?php endif ?>
            <time class="he-card-date" datetime="<?= Html::encode($model->published_at) ?>">
                <?= Html::encode(Yii::$app->formatter->asDate($model->published_at, 'long')) ?>
            </time>
        </div>
        <h1><?= Html::encode($model->title) ?></h1>
    </header>

    <?php if ($model->getImageUrl() !== null): ?>
        <figure class="he-post-cover">
            <?= Html::img($model->getImageUrl(), ['alt' => $model->title]) ?>
        </figure>
    <?php endif ?>

    <div class="he-article">
        <?php foreach ($paragraphs as $paragraph): ?>
            <p><?= nl2br(Html::encode($paragraph)) ?></p>
        <?php endforeach ?>
    </div>

    <?php if ($model->tags): ?>
        <footer class="he-post-tags">
            <ul class="he-tags">
                <?php foreach ($model->tags as $tag): ?>
                    <li>#<?= Html::encode($tag->name) ?></li>
                <?php endforeach ?>
            </ul>
        </footer>
    <?php endif ?>
</article>
