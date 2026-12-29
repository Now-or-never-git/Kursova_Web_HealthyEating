<?php

declare(strict_types=1);

/**
 * Статистика відгуків.
 *
 * @var yii\web\View $this
 * @var app\models\Post[] $posts опубліковані статті, ключ — ID
 * @var array<int, array{count: int, average: float, min: int, max: int}> $stats
 * @var array<int, array<int, int>> $distribution
 * @var array<int, array{count: int, average: float, min: int, max: int}> $ranking
 */

use yii\helpers\Html;

$this->title = 'Статистика відгуків — ' . Yii::$app->name;

$postLink = static fn(int $id): string => Html::a(Html::encode($posts[$id]->title), ['site/view', 'id' => $id]);
$format = static fn(float $average): string => number_format($average, 1, ',', '');
?>
<div class="he-stats">
    <h1 class="mb-2">Статистика відгуків</h1>
    <p class="text-body-secondary mb-4">Враховуються відгуки, які пройшли перевірку або схвалені автором.</p>

    <?php if ($posts === []): ?>
        <p>Опублікованих статей ще немає.</p>
    <?php else: ?>
        <section class="he-panel">
            <h2>Оцінки статей</h2>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Стаття</th>
                            <th scope="col" class="text-center">Відгуків</th>
                            <th scope="col" class="text-center">Середня</th>
                            <th scope="col" class="text-center">Мінімальна</th>
                            <th scope="col" class="text-center">Максимальна</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $id => $post): ?>
                            <tr>
                                <td class="he-stats-title"><?= $postLink($id) ?></td>
                                <?php if (isset($stats[$id])): ?>
                                    <td class="text-center"><?= $stats[$id]['count'] ?></td>
                                    <td class="text-center"><?= $format($stats[$id]['average']) ?></td>
                                    <td class="text-center"><?= $stats[$id]['min'] ?></td>
                                    <td class="text-center"><?= $stats[$id]['max'] ?></td>
                                <?php else: ?>
                                    <td colspan="4" class="text-center text-body-secondary">Відгуків ще немає</td>
                                <?php endif ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="he-panel">
            <h2>Розподіл оцінок</h2>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Стаття</th>
                            <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                                <th scope="col" class="text-center text-nowrap"><?= $rating ?> ★</th>
                            <?php endfor ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $id => $post): ?>
                            <tr>
                                <td class="he-stats-title"><?= $postLink($id) ?></td>
                                <?php if (isset($distribution[$id])): ?>
                                    <?php foreach ($distribution[$id] as $count): ?>
                                        <td class="text-center"><?= $count ?></td>
                                    <?php endforeach ?>
                                <?php else: ?>
                                    <td colspan="5" class="text-center text-body-secondary">Відгуків ще немає</td>
                                <?php endif ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="he-panel">
            <h2>Рейтинг статей</h2>
            <?php if ($ranking === []): ?>
                <p class="mb-0">Відгуків ще немає</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Місце</th>
                                <th scope="col">Стаття</th>
                                <th scope="col">Середня оцінка</th>
                                <th scope="col" class="text-center">Відгуків</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $place = 0 ?>
                            <?php foreach ($ranking as $id => $row): ?>
                                <tr>
                                    <td><?= ++$place ?></td>
                                    <td class="he-stats-title"><?= $postLink($id) ?></td>
                                    <td class="text-nowrap">
                                        <?= $this->render('_stars', ['rating' => $row['average']]) ?>
                                        <?= $format($row['average']) ?>
                                    </td>
                                    <td class="text-center"><?= $row['count'] ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </section>
    <?php endif ?>
</div>
