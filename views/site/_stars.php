<?php

declare(strict_types=1);

/**
 * Оцінка зірочками (тільки показ).
 *
 * @var yii\web\View $this
 * @var int|float $rating
 */

use yii\helpers\Html;

$filled = (int) round($rating);
?>
<span class="he-stars-view" role="img" aria-label="Оцінка <?= Html::encode($rating) ?> з 5">
    <?= Html::encode(str_repeat('★', $filled) . str_repeat('☆', 5 - $filled)) ?>
</span>
