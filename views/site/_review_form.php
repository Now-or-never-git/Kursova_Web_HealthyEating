<?php

declare(strict_types=1);

/**
 * @var yii\web\View $this
 * @var app\models\Post $post
 * @var app\models\CommentForm $model
 */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$withIcon = static fn(string $icon): string => "{label}\n<div class=\"he-input-icon\">"
    . "<i class=\"bi {$icon}\" aria-hidden=\"true\"></i>{input}{error}</div>";

$this->registerCssFile('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');
?>
<div class="he-comment-box">
<?php $form = ActiveForm::begin([
    'id' => 'review-form',
    'action' => ['site/comment', 'id' => $post->id, '#' => 'reviews'],
]); ?>

<?= $form->field($model, 'name', [
    'options' => ['class' => 'mb-3 he-comment-nick'],
    'template' => $withIcon('bi-person'),
])->textInput(['maxlength' => 50, 'placeholder' => 'Введіть ваше ім’я…']) ?>

<?php // Зірки йдуть від 5 до 1: CSS зафарбовує вибрану та всі, що стоять після неї ?>
<?= $form->field($model, 'rating', [
    'template' => "{label}\n{input}\n{error}",
    'errorOptions' => ['class' => 'invalid-feedback d-block'],
])->radioList([5 => 5, 4 => 4, 3 => 3, 2 => 2, 1 => 1], [
    'class' => 'he-stars',
    'item' => static function (int $index, $label, string $name, bool $checked, $value): string {
        $id = 'rating-' . (int) $value;

        return Html::radio($name, $checked, ['value' => $value, 'id' => $id])
            . Html::tag('label', '★', ['for' => $id, 'title' => $value . ' з 5', 'aria-label' => $value . ' з 5']);
    },
]) ?>

<?= $form->field($model, 'text', ['template' => $withIcon('bi-chat')])->textarea([
    'rows' => 3,
    'maxlength' => 1000,
    'placeholder' => 'Що вам сподобалося чи чого бракує? (від 10 символів)',
]) ?>

<?= Html::submitButton('<i class="bi bi-send" aria-hidden="true"></i> Надіслати відгук', ['class' => 'btn btn-primary']) ?>

<?php ActiveForm::end(); ?>
</div>
