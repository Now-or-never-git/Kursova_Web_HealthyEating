<?php

declare(strict_types=1);

/**
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var app\models\Category|null $activeCategory
 */

use yii\helpers\Html;
use yii\widgets\LinkPager;

$this->title = $activeCategory !== null
    ? $activeCategory->name . ' — ' . Yii::$app->name
    : Yii::$app->name . ' — поради щодо збалансованого харчування';
$this->params['meta_description'] = $activeCategory?->description
    ?: 'Поради щодо здорового харчування, збалансованого раціону та простих рецептів.';

/** @var app\models\Post[] $posts */
$posts = $dataProvider->getModels();
$isFirstPage = $dataProvider->getPagination()->getPage() === 0;
?>
<div class="site-index">

    <?php if ($activeCategory === null && $isFirstPage): ?>
        <section class="he-hero">
            <div class="he-hero-inner">
                <span class="he-hero-kicker">Харчуйтесь свідомо</span>
                <h1 class="he-hero-title">Свіжі ідеї для здорового раціону щодня</h1>
                <p class="he-hero-lead">
                    Прості поради, баланс білків, жирів і вуглеводів та рецепти, які легко повторити вдома.
                </p>
                <?= Html::a('Читати статті', '#articles', ['class' => 'btn he-btn-accent btn-lg']) ?>
            </div>
            <div class="he-hero-art" aria-hidden="true">&#129361; &#127822; &#129367; &#127813;</div>
        </section>
    <?php else: ?>
        <header class="he-page-head">
            <h1><?= Html::encode($activeCategory?->name ?? 'Статті') ?></h1>
            <?php if ($activeCategory?->description): ?>
                <p><?= Html::encode($activeCategory->description) ?></p>
            <?php endif ?>
        </header>
    <?php endif ?>

    <section id="articles">
        <?php if ($posts === []): ?>
            <p class="he-empty">У цій категорії ще немає статей.</p>
        <?php endif ?>

        <div class="he-grid">
            <?php foreach ($posts as $post): ?>
                <?= $this->render('_post_card', ['model' => $post]) ?>
            <?php endforeach ?>
        </div>

        <?= LinkPager::widget([
            'pagination' => $dataProvider->getPagination(),
            'options' => ['class' => 'pagination he-pager justify-content-center'],
            'linkContainerOptions' => ['class' => 'page-item'],
            'linkOptions' => ['class' => 'page-link'],
            'disabledListItemSubTagOptions' => ['class' => 'page-link'],
        ]) ?>
    </section>
</div>
