<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var app\models\Category $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
?>
<?php $form = ActiveForm::begin(['id' => 'category-form']); ?>

<?= $form->field($model, 'name')->textInput(['maxlength' => 100]) ?>
<?= $form->field($model, 'slug')->textInput(['maxlength' => 100, 'placeholder' => 'Залиште порожнім для автогенерації']) ?>
<?= $form->field($model, 'description')->textarea(['rows' => 3, 'maxlength' => 255]) ?>

<div class="mt-3 d-flex gap-2">
    <?= Html::submitButton($model->isNewRecord ? 'Створити' : 'Зберегти', ['class' => 'btn btn-success']) ?>
    <?= Html::a('Скасувати', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
</div>

<?php ActiveForm::end(); ?>