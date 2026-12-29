<?php

declare(strict_types=1);

/**
 * Компактна картка для списків (бічна колонка, «Читайте також»).
 *
 * @var yii\web\View $this
 * @var app\models\Post $model
 * @var array|string|null $url Посилання на повну статтю (необов'язково)
 */

use app\components\DateHelper;
use yii\helpers\Html;

$url ??= null;
$title = Html::encode($model->title);
?>
<article class="he-compact">
    <div class="he-compact-thumb">
        <?php if ($model->getImageUrl() !== null): ?>
            <?= Html::img($model->getImageUrl(), ['alt' => '', 'loading' => 'lazy']) ?>
        <?php else: ?>
            <span aria-hidden="true">&#129373;</span>
        <?php endif ?>
    </div>
    <div>
        <h3 class="he-compact-title"><?= $url !== null ? Html::a($title, $url, ['class' => 'stretched-link']) : $title ?></h3>
        <time class="he-card-date" datetime="<?= Html::encode($model->published_at) ?>">
            <?= DateHelper::long($model->published_at) ?>
        </time>
    </div>
</article>
