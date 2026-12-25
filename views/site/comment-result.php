<?php

declare(strict_types=1);

/**
 * Результат надсилання відгуку (у вкладці «Відгуки» замість форми).
 *
 * @var yii\web\View $this
 * @var app\models\Post $post
 * @var app\models\Review $review
 * @var float|null $average
 * @var int $count
 */

use app\models\CommentForm;
use yii\helpers\Html;

$passed = $review->moderation_status === $review::STATUS_PASSED;
?>
<div class="he-panel">
    <div class="alert alert-success" role="alert">Дякуємо! Ваш відгук успішно збережено.</div>

    <h2 class="he-comments-title">Ваш відгук</h2>
    <p class="mb-1"><strong><?= Html::encode($review->author_name) ?></strong></p>
    <p><?= nl2br(Html::encode($review->content)) ?></p>

    <dl class="row">
        <dt class="col-sm-5">Оцінка</dt>
        <dd class="col-sm-7">
            <?= $this->render('_stars', ['rating' => (int) $review->rating]) ?>
            <?= Html::encode($review->rating) ?> з 5
        </dd>

        <dt class="col-sm-5">Категорія оцінки</dt>
        <dd class="col-sm-7"><?= Html::encode(CommentForm::categorize((int) $review->rating)) ?></dd>

        <dt class="col-sm-5">Середня оцінка статті</dt>
        <dd class="col-sm-7">
            <?php if ($average === null): ?>
                ще немає перевірених відгуків
            <?php else: ?>
                <?= Html::encode(number_format($average, 1, ',', '')) ?> з 5 (відгуків: <?= Html::encode($count) ?>)
            <?php endif ?>
        </dd>

        <dt class="col-sm-5">Дата й час</dt>
        <dd class="col-sm-7"><?= Html::encode((new DateTime($review->created_at))->format('d.m.Y, H:i')) ?></dd>
    </dl>

    <div class="alert <?= $passed ? 'alert-info' : 'alert-warning' ?>" role="alert">
        <?= Html::encode(CommentForm::moderationMessage($review->moderation_status)) ?>
    </div>

    <?= Html::a('Написати ще один відгук', ['site/view', 'id' => $post->id, '#' => 'reviews']) ?>
</div>
