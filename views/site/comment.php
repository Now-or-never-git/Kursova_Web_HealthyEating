<?php

declare(strict_types=1);

/**
 * Вкладка «Відгуки» на сторінці статті: зведена оцінка, форма (або результат) та список відгуків.
 *
 * @var yii\web\View $this
 * @var app\models\Post $post
 * @var app\models\CommentForm $model
 * @var app\models\Review|null $result щойно надісланий відгук
 * @var float|null $average
 */

use yii\helpers\Html;

$reviews = $post->approvedReviews;
$count = count($reviews);
$pending = count($post->reviews) - $count;
?>
<section class="he-comments" id="reviews">
    <div class="he-panel he-rating-summary">
        <?php if ($average === null): ?>
            <p class="mb-0">Відгуків ще немає</p>
        <?php else: ?>
            <span class="he-rating-number"><?= Html::encode(number_format($average, 1, ',', '')) ?></span>
            <?= $this->render('_stars', ['rating' => $average]) ?>
            <span class="text-body-secondary">Відгуків: <?= $count ?></span>
        <?php endif ?>
    </div>

    <?php if ($result !== null): ?>
        <?= $this->render('comment-result', ['post' => $post, 'review' => $result, 'average' => $average, 'count' => $count]) ?>
    <?php else: ?>
        <div class="he-panel">
            <h2 class="he-comments-title">Залишити відгук</h2>
            <p class="he-comment-hint">Реєстрація не потрібна: оцініть статтю та напишіть кілька слів.</p>
            <?= $this->render('_review_form', ['post' => $post, 'model' => $model]) ?>
        </div>
    <?php endif ?>

    <?php if ($count > 0 || $pending > 0): ?>
        <div class="he-panel">
            <?php foreach ($reviews as $review): ?>
                <div class="he-comment he-comment--root">
                    <div class="he-comment-head">
                        <span class="he-avatar" aria-hidden="true">
                            <?= Html::encode(mb_strtoupper(mb_substr($review->author_name, 0, 1))) ?>
                        </span>
                        <div>
                            <strong><?= Html::encode($review->author_name) ?></strong>
                            <?= $this->render('_stars', ['rating' => (int) $review->rating]) ?>
                            <time class="he-card-date d-block" datetime="<?= Html::encode($review->created_at) ?>">
                                <?= Html::encode((new DateTime($review->created_at))->format('d.m.Y, H:i')) ?>
                            </time>
                        </div>
                    </div>
                    <div class="he-comment-body">
                        <div class="he-comment-text"><?= nl2br(Html::encode($review->content)) ?></div>
                    </div>
                </div>
            <?php endforeach ?>

            <?php if ($pending > 0): ?>
                <p class="he-comment-hint mt-3 mb-0">
                    Відгуків на додатковій перевірці: <?= $pending ?>. Їх буде враховано після схвалення автором.
                </p>
            <?php endif ?>
        </div>
    <?php endif ?>
</section>
