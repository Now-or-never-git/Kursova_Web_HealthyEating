<?php

declare(strict_types=1);

/**
 * @var yii\web\View $this
 * @var app\models\Category $category
 * @var yii\data\ActiveDataProvider $dataProvider
 */

use yii\helpers\Html;

$this->title = $category->name . ' — ' . Yii::$app->name;
$this->params['meta_description'] = $category->description
    ?: 'Статті категорії «' . $category->name . '» про здорове харчування.';
?>
<div class="site-category">
    <header class="he-page-head">
        <h1><?= Html::encode($category->name) ?></h1>
        <?php if ($category->description): ?>
            <p><?= Html::encode($category->description) ?></p>
        <?php endif ?>
    </header>

    <section id="articles">
        <?= $this->render('_posts_list', [
            'dataProvider' => $dataProvider,
            'emptyText' => 'У цій категорії ще немає статей.',
        ]) ?>
    </section>
</div>
