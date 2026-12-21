<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use app\models\Category;
use yii\helpers\Html;

$categories = Category::find()->orderBy(['id' => SORT_ASC])->limit(7)->all();
?>
<footer id="footer" class="he-footer">
    <div class="container">
        <div class="row g-4 py-5">
            <div class="col-lg-5">
                <div class="he-footer-brand">
                    <span aria-hidden="true">&#127823;</span> <?= Html::encode(Yii::$app->name) ?>
                </div>
                <p class="he-footer-text">
                    Прості, перевірені поради щодо збалансованого раціону, корисних перекусів
                    і рецептів. Їжте свіже, живіть енергійно.
                </p>
            </div>
            <div class="col-6 col-lg-4">
                <h2 class="he-footer-title">Категорії</h2>
                <ul class="he-footer-list">
                    <?php foreach ($categories as $category): ?>
                        <li><?= Html::a(Html::encode($category->name), ['/site/index', 'category' => $category->slug]) ?></li>
                    <?php endforeach ?>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h2 class="he-footer-title">Сайт</h2>
                <ul class="he-footer-list">
                    <li><?= Html::a('Головна', ['/site/index']) ?></li>
                </ul>
            </div>
        </div>
        <div class="he-footer-bottom">
            &copy; <?= date('Y') ?> <?= Html::encode(Yii::$app->name) ?>. Матеріали мають інформаційний характер
            і не замінюють консультацію лікаря.
        </div>
    </div>
</footer>
