<?php

declare(strict_types=1);

/**
 * Сторінка окремої статті.
 *
 * @var yii\web\View $this
 * @var app\models\Post $model
 * @var app\models\Comment $comment
 * @var app\models\CommentForm $reviewForm
 * @var app\models\Review|null $result
 */

use app\models\Review;
use yii\bootstrap5\BootstrapPluginAsset;
use yii\helpers\Html;

$this->title = $model->title . ' — ' . Yii::$app->name;
$paragraphs = $model->getContentParagraphs();
$this->params['meta_description'] = mb_strimwidth($paragraphs[0] ?? '', 0, 160, '…', 'UTF-8');

$average = Review::averageForPost($model->id);
$reviewCount = count($model->approvedReviews);

$reviewWord = match (true) {
    $reviewCount % 10 === 1 && $reviewCount % 100 !== 11 => 'відгук',
    in_array($reviewCount % 10, [2, 3, 4], true) && !in_array($reviewCount % 100, [12, 13, 14], true) => 'відгуки',
    default => 'відгуків',
};

$session = Yii::$app->session;
$commentsActive = Yii::$app->request->get('reply') !== null
    || Yii::$app->request->post('Comment') !== null
    || $session->hasFlash('commentSuccess')
    || $session->hasFlash('commentDeleted');

BootstrapPluginAsset::register($this);

$this->registerJs(<<<'JS'
if (location.hash.startsWith('#comment')) {
    bootstrap.Tab.getOrCreateInstance(document.getElementById('comments-tab')).show();
    document.querySelector(location.hash)?.scrollIntoView();
}
JS);
?>
<article class="site-view">
    <header class="he-post-head">
        <div class="he-post-meta">
            <?php if ($model->category !== null): ?>
                <?= Html::a(Html::encode($model->category->name), ['/site/category', 'slug' => $model->category->slug], [
                    'class' => 'he-badge',
                ]) ?>
            <?php endif ?>
        </div>
        <h1><?= Html::encode($model->title) ?></h1>
        <div class="he-post-meta he-post-summary">
            <?php if ($average === null): ?>
                <span class="he-card-date">Відгуків ще немає</span>
            <?php else: ?>
                <span>
                    <?= $this->render('_stars', ['rating' => $average]) ?>
                    <strong><?= Html::encode(number_format($average, 1, ',', '')) ?></strong>
                    <span class="he-card-date">(<?= $reviewCount ?> <?= $reviewWord ?>)</span>
                </span>
            <?php endif ?>
            <time class="he-card-date" datetime="<?= Html::encode($model->published_at) ?>">
                <?= Html::encode(Yii::$app->formatter->asDate($model->published_at, 'long')) ?>
            </time>
            <?php if ($model->tags): ?>
                <?= $this->render('_tags', ['tags' => $model->tags]) ?>
            <?php endif ?>
        </div>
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

    <?= $this->render('_share', ['model' => $model]) ?>
</article>

<div class="he-tabs">
    <ul class="nav nav-tabs" role="tablist">
        <?php foreach ([
            'reviews' => ['Відгуки', $reviewCount, !$commentsActive],
            'comments' => ['Коментарі', count($model->comments), $commentsActive],
        ] as $key => [$label, $count, $active]): ?>
            <li class="nav-item" role="presentation">
                <button type="button" class="nav-link<?= $active ? ' active' : '' ?>" id="<?= $key ?>-tab"
                        data-bs-toggle="tab" data-bs-target="#<?= $key ?>-pane" role="tab"
                        aria-controls="<?= $key ?>-pane" aria-selected="<?= $active ? 'true' : 'false' ?>">
                    <?= $label ?> (<?= $count ?>)
                </button>
            </li>
        <?php endforeach ?>
    </ul>

    <div class="tab-content">
        <div class="tab-pane<?= $commentsActive ? '' : ' show active' ?>" id="reviews-pane" role="tabpanel" aria-labelledby="reviews-tab">
            <?= $this->render('comment', [
                'post' => $model,
                'model' => $reviewForm,
                'result' => $result,
                'average' => $average,
            ]) ?>
        </div>
        <div class="tab-pane<?= $commentsActive ? ' show active' : '' ?>" id="comments-pane" role="tabpanel" aria-labelledby="comments-tab">
            <?= $this->render('_comments', ['post' => $model, 'comment' => $comment]) ?>
        </div>
    </div>
</div>
