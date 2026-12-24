<?php

declare(strict_types=1);

/**
 * Сітка карток статей з пагінацією (спільна для головної та сторінки категорії).
 *
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var string $emptyText
 */

use yii\widgets\LinkPager;

/** @var app\models\Post[] $posts */
$posts = $dataProvider->getModels();
?>
<?php if ($posts === []): ?>
    <p class="he-empty"><?= \yii\helpers\Html::encode($emptyText) ?></p>
<?php endif ?>

<div class="he-grid">
    <?php foreach ($posts as $post): ?>
        <?= $this->render('_post_card', [
            'model' => $post,
            'url' => ['/site/view', 'id' => $post->id],
        ]) ?>
    <?php endforeach ?>
</div>

<?= LinkPager::widget([
    'pagination' => $dataProvider->getPagination(),
    'options' => ['class' => 'pagination he-pager justify-content-center'],
    'linkContainerOptions' => ['class' => 'page-item'],
    'linkOptions' => ['class' => 'page-link'],
    'disabledListItemSubTagOptions' => ['class' => 'page-link'],
]) ?>
