<?php

declare(strict_types=1);

/**
 * Стандартна картка статті (для сітки 2–3 колонки).
 *
 * @var yii\web\View $this
 * @var app\models\Post $model
 * @var array|string|null $url Посилання на повну статтю (необов'язково)
 * @var array{count: int, average: float, min: int, max: int}|null $reviewStat
 * @var int|null $commentCount
 */

use app\components\DateHelper;
use yii\helpers\Html;
use yii\helpers\StringHelper;

$url ??= null;
$reviewStat ??= null;
$commentCount = (int) ($commentCount ?? 0);
$reviewCount = (int) ($reviewStat['count'] ?? 0);
$average = $reviewStat !== null ? (float) $reviewStat['average'] : null;

$plural = static function (int $n, string $one, string $few, string $many): string {
    $mod10 = $n % 10;
    $mod100 = $n % 100;

    return match (true) {
        $mod10 === 1 && $mod100 !== 11 => $one,
        in_array($mod10, [2, 3, 4], true) && !in_array($mod100, [12, 13, 14], true) => $few,
        default => $many,
    };
};

$excerpt = StringHelper::truncateWords($model->getPlainText(), 28, '…');
$title = Html::encode($model->title);
?>
<article class="he-card">
    <div class="he-card-media">
        <?php if ($model->getImageUrl() !== null): ?>
            <?= Html::img($model->getImageUrl(), ['alt' => $model->title, 'loading' => 'lazy']) ?>
        <?php else: ?>
            <span class="he-card-placeholder" aria-hidden="true">🥗</span>
        <?php endif ?>
        <?php if ($model->category !== null): ?>
            <?= Html::a(Html::encode($model->category->name), ['/site/category', 'slug' => $model->category->slug], [
                'class' => 'he-badge',
            ]) ?>
        <?php endif ?>
    </div>
    <div class="he-card-body">
        <time class="he-card-date" datetime="<?= Html::encode($model->published_at) ?>">
            <?= DateHelper::long($model->published_at) ?>
        </time>
        <h3 class="he-card-title"><?= $url !== null ? Html::a($title, $url, ['class' => 'stretched-link']) : $title ?>
        </h3>
        <p class="he-card-excerpt"><?= Html::encode($excerpt) ?></p>
        <?php if ($model->tags): ?>
            <?= $this->render('_tags', ['tags' => $model->tags]) ?>
        <?php endif ?>
        <div class="he-card-stats">
            <span class="he-card-stat" title="Середня оцінка та кількість відгуків">
                <?php if ($average !== null && $reviewCount > 0): ?>
                    <span class="he-card-star" aria-hidden="true">★</span>
                    <strong class="he-card-rating"><?= Html::encode(number_format($average, 1, ',', '')) ?></strong>
                    <span>(<?= $reviewCount ?>         <?= $plural($reviewCount, 'відгук', 'відгуки', 'відгуків') ?>)</span>
                <?php else: ?>
                    <span class="he-card-star is-empty" aria-hidden="true">☆</span>
                    <span>0 відгуків</span>
                <?php endif ?>
            </span>
            <span class="he-card-stat" title="Кількість коментарів">
                <svg class="he-card-icon" aria-hidden="true" width="15" height="15" viewBox="0 0 16 16" fill="none"
                    stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path
                        d="M2.5 3.5h11a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H6.5L3 14v-2.5h-.5a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1Z" />
                </svg>
                <span><?= $commentCount ?> <?= $plural($commentCount, 'коментар', 'коментарі', 'коментарів') ?></span>
            </span>
        </div>
    </div>
</article>