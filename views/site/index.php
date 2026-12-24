<?php

declare(strict_types=1);

/**
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var bool $hasFilters
 */

use yii\helpers\Html;

$this->title = Yii::$app->name . ' — поради щодо збалансованого харчування';
$this->params['meta_description'] = 'Поради щодо здорового харчування, збалансованого раціону та простих рецептів.';

$isFirstPage = $dataProvider->getPagination()->getPage() === 0;
?>
<div class="site-index">

    <?php if ($isFirstPage): ?>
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
            <h1>Статті</h1>
        </header>
    <?php endif ?>

    <?= $this->render('_filter') ?>

    <section id="articles">
        <?= $this->render('_posts_list', [
            'dataProvider' => $dataProvider,
            'emptyText' => $hasFilters
                ? 'За вашим запитом нічого не знайдено. Спробуйте змінити або скинути фільтри.'
                : 'Статей ще немає. Зазирніть пізніше!',
        ]) ?>
    </section>
</div>
