<?php

declare(strict_types=1);

/**
 * Список міток статті (лише відображення, без переходу).
 *
 * @var yii\web\View $this
 * @var app\models\Tag[] $tags
 */

use yii\helpers\Html;
?>
<ul class="he-tags">
    <?php foreach ($tags as $tag): ?>
        <li>#<?= Html::encode($tag->name) ?></li>
    <?php endforeach ?>
</ul>
