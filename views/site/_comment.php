<?php

declare(strict_types=1);

/**
 * Один коментар разом з усіма відповідями (шаблон викликає сам себе).
 *
 * @var yii\web\View $this
 * @var app\models\Comment $item коментар, який виводимо
 * @var array<int, app\models\Comment[]> $children відповіді, згруповані за parent_id
 * @var int $depth рівень вкладеності
 * @var app\models\Post $post
 * @var app\models\Comment $comment модель форми
 * @var int|null $replyId
 * @var int $newId щойно доданий коментар
 * @var bool $canDelete чи може поточний користувач видаляти коментарі
 */

use yii\helpers\Html;
use yii\helpers\Url;

// Відступ росте лише до 4-го рівня, щоб на телефоні текст не стискався
$nested = $depth > 0 && $depth <= 4;
?>
<div class="he-comment<?= $depth === 0 ? ' he-comment--root' : '' ?><?= $nested ? ' he-comment--nested' : '' ?>" id="comment-<?= (int) $item->id ?>">
    <div class="he-comment-head">
        <span class="he-avatar" aria-hidden="true">
            <?= Html::encode(mb_strtoupper(mb_substr($item->author_name, 0, 1))) ?>
        </span>
        <div>
            <strong><?= Html::encode($item->author_name) ?></strong>
            <?php if ($item->is_author): ?>
                <span class="he-badge">Автор статті</span>
            <?php endif ?>
            <time class="he-card-date d-block" datetime="<?= Html::encode($item->created_at) ?>">
                <?= Html::encode((new DateTime($item->created_at))->format('d.m.Y, H:i')) ?>
            </time>
        </div>
    </div>

    <div class="he-comment-body">
    <div class="he-comment-text"><?= nl2br(Html::encode($item->content)) ?></div>

    <?php if ($newId === (int) $item->id): ?>
        <div class="alert alert-success" role="alert">Дякуємо! Ваш коментар додано.</div>
    <?php endif ?>

    <?php if ($replyId === (int) $item->id): ?>
        <?= $this->render('_comment_form', ['post' => $post, 'comment' => $comment, 'replyTo' => $item]) ?>
    <?php endif ?>

    <div class="he-comment-actions">
    <?php if ($replyId !== (int) $item->id): ?>
        <?= Html::a('<i class="bi bi-reply" aria-hidden="true"></i> Відповісти', ['site/view', 'id' => $post->id, 'reply' => $item->id, '#' => 'comment-form'], [
            'class' => 'he-comment-reply',
            'rel' => 'nofollow',
        ]) ?>
    <?php endif ?>

    <?php if ($canDelete): ?>
        <?= Html::button('<i class="bi bi-trash" aria-hidden="true"></i> Видалити', [
            'class' => 'he-comment-delete',
            'data' => [
                'bs-toggle' => 'modal',
                'bs-target' => '#delete-comment-modal',
                'url' => Url::to(['site/delete-comment', 'id' => $item->id]),
                'author' => $item->author_name,
            ],
        ]) ?>
    <?php endif ?>
    </div>
    </div>

    <?php foreach ($children[(int) $item->id] ?? [] as $child): ?>
        <?= $this->render('_comment', [
            'item' => $child,
            'children' => $children,
            'depth' => $depth + 1,
            'post' => $post,
            'comment' => $comment,
            'replyId' => $replyId,
            'newId' => $newId,
            'canDelete' => $canDelete,
        ]) ?>
    <?php endforeach ?>
</div>
