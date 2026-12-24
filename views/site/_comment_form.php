<?php

declare(strict_types=1);

/**
 * Форма коментаря або відповіді. Доступна без реєстрації.
 *
 * @var yii\web\View $this
 * @var app\models\Post $post
 * @var app\models\Comment $comment
 * @var app\models\Comment|null $replyTo коментар, на який відповідають
 */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

?>
<div class="he-comment-box">
<?php if ($replyTo === null): ?>
    <h3 class="he-comments-title">Залишити коментар</h3>
    <p class="he-comment-hint">Реєстрація не потрібна: вкажіть нік і напишіть свою думку.</p>
<?php else: ?>
    <h3 class="he-comments-title">Відповідь для <?= Html::encode($replyTo->author_name) ?></h3>
    <p class="he-comment-hint">
        <?= Html::a('Скасувати', ['site/view', 'id' => $post->id, '#' => 'comment-' . $replyTo->id]) ?>
    </p>
<?php endif ?>

<?php if ($comment->hasErrors('parent_id')): ?>
    <div class="alert alert-danger" role="alert"><?= Html::encode($comment->getFirstError('parent_id')) ?></div>
<?php endif ?>

<?php $form = ActiveForm::begin([
    'id' => 'comment-form',
    'action' => ['site/view', 'id' => $post->id, '#' => 'comment-form'],
]); ?>

<?php if ($replyTo !== null): ?>
    <?= Html::activeHiddenInput($comment, 'parent_id', ['value' => $replyTo->id]) ?>
<?php endif ?>

<?php
$withIcon = static fn(string $icon): string => "{label}\n<div class=\"he-input-icon\">"
    . "<i class=\"bi {$icon}\" aria-hidden=\"true\"></i>{input}{error}</div>";
?>

<?= $form->field($comment, 'author_name', [
    'options' => ['class' => 'mb-3 he-comment-nick'],
    'template' => $withIcon('bi-person'),
])->textInput(['maxlength' => 50, 'placeholder' => 'Введіть ваш нікнейм…']) ?>

<?= $form->field($comment, 'content', ['template' => $withIcon('bi-chat')])->textarea([
    'rows' => 1,
    'maxlength' => 2000,
    'placeholder' => 'Поділіться своїми враженнями чи запитанням…',
]) ?>

<?= Html::submitButton(
    '<i class="bi bi-send" aria-hidden="true"></i> ' . ($replyTo === null ? 'Надіслати коментар' : 'Відповісти'),
    ['class' => 'btn btn-primary'],
) ?>

<?php ActiveForm::end(); ?>
</div>
