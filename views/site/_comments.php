<?php

declare(strict_types=1);

/**
 * Блок коментарів під статтею: дерево коментарів і форма.
 *
 * @var yii\web\View $this
 * @var app\models\Post $post
 * @var app\models\Comment $comment модель форми
 */

use yii\helpers\Html;

// Один запит на всі коментарі статті, далі групуємо їх за батьком (0 — кореневі)
$children = [];
$ids = [];
foreach ($post->comments as $item) {
    $children[(int) $item->parent_id][] = $item;
    $ids[$item->id] = true;
}

// ID коментаря, на який відповідають; null — звичайний коментар
$replyId = is_scalar($comment->parent_id) ? (int) $comment->parent_id : 0;
$replyId = isset($ids[$replyId]) ? $replyId : null;

$newId = (int) Yii::$app->session->getFlash('commentSuccess');

// Кнопку «Видалити» бачить лише автор статті
$canDelete = $post->isOwnedBy(Yii::$app->user->id);
$deleted = Yii::$app->session->getFlash('commentDeleted');

$this->registerCssFile('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');
?>
<section class="he-comments" id="comments">
    <?php if ($replyId === null): ?>
        <div class="he-panel">
            <?= $this->render('_comment_form', ['post' => $post, 'comment' => $comment, 'replyTo' => null]) ?>
        </div>
    <?php endif ?>

    <div class="he-panel">
    <h2>Коментарі <span class="he-count"><?= count($post->comments) ?></span></h2>

    <?php if ($deleted !== null): ?>
        <div class="alert alert-success mt-3 mb-0" role="alert"><?= Html::encode($deleted) ?></div>
    <?php endif ?>

    <?php if (empty($children[0])): ?>
        <p class="text-body-secondary mb-0">Коментарів ще немає. Будьте першими!</p>
    <?php endif ?>

    <?php foreach ($children[0] ?? [] as $item): ?>
        <?= $this->render('_comment', [
            'item' => $item,
            'children' => $children,
            'depth' => 0,
            'post' => $post,
            'comment' => $comment,
            'replyId' => $replyId,
            'newId' => $newId,
            'canDelete' => $canDelete,
        ]) ?>
    <?php endforeach ?>
    </div>

    <?php if ($canDelete): ?>
        <?= $this->render('_comment_delete_modal') ?>
    <?php endif ?>
</section>
