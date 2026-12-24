<?php

declare(strict_types=1);

/**
 * Форма коментаря під статтею. Доступна без реєстрації.
 *
 * @var yii\web\View $this
 * @var app\models\Post $post
 * @var app\models\Comment $comment
 */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$success = Yii::$app->session->getFlash('commentSuccess');
?>
<section class="he-comments" id="comments">
    <h2>Залишити коментар</h2>
    <p class="text-body-secondary small">Реєстрація не потрібна: вкажіть нік і напишіть свою думку.</p>

    <?php if ($success !== null): ?>
        <div class="alert alert-success" role="alert"><?= Html::encode($success) ?></div>
    <?php endif ?>

    <?php $form = ActiveForm::begin([
        'id' => 'comment-form',
        'action' => ['site/view', 'id' => $post->id, '#' => 'comments'],
    ]); ?>

    <?= $form->field($comment, 'author_name')->textInput(['maxlength' => 50]) ?>

    <?= $form->field($comment, 'content')->textarea(['rows' => 4, 'maxlength' => 2000]) ?>

    <?= Html::submitButton('Надіслати', ['class' => 'btn btn-primary']) ?>

    <?php ActiveForm::end(); ?>
</section>
