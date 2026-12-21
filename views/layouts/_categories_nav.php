<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use app\models\Category;
use yii\helpers\Html;

$categories = Category::find()->orderBy(['id' => SORT_ASC])->all();
if ($categories === []) {
    return;
}

$route = Yii::$app->controller?->route;
$current = $route === 'site/index' ? (string) Yii::$app->request->get('category', '') : null;
?>
<nav class="he-catnav" aria-label="Категорії статей">
    <div class="container">
        <ul class="he-catnav-list">
            <li>
                <?= Html::a('Усі статті', ['/site/index'], [
                    'class' => 'he-chip' . ($route === 'site/index' && $current === '' ? ' is-active' : ''),
                ]) ?>
            </li>
            <?php foreach ($categories as $category): ?>
                <li>
                    <?= Html::a(Html::encode($category->name), ['/site/index', 'category' => $category->slug], [
                        'class' => 'he-chip' . ($current === $category->slug ? ' is-active' : ''),
                        'title' => $category->description,
                    ]) ?>
                </li>
            <?php endforeach ?>
        </ul>
    </div>
</nav>
