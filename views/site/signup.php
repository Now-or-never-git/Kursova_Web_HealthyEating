<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var app\models\SignupForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\web\View;

$this->title = 'Реєстрація автора';
$this->params['hide_catnav'] = true;
$this->params['hide_breadcrumbs'] = true;

$eyeIcons = <<<'HTML'
<svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
    <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
    <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
</svg>
<svg class="icon-eye-slash d-none" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
    <path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7 7 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.248-.517.486z"/>
    <path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829"/>
    <path d="M3.35 5.47q-.27.24-.518.487A13 13 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7 7 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12z"/>
</svg>
HTML;

$passwordTemplate = "{label}\n<div class=\"input-group has-validation\">{input}"
    . "<button class=\"btn btn-outline-secondary\" type=\"button\" data-password-toggle aria-label=\"Показати пароль\" title=\"Показати пароль\">"
    . $eyeIcons
    . "</button>{error}</div>\n{hint}";

$this->registerJs(<<<'JS'
document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const input = btn.closest('.input-group')?.querySelector('input');
        if (!input) {
            return;
        }
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.querySelector('.icon-eye')?.classList.toggle('d-none', show);
        btn.querySelector('.icon-eye-slash')?.classList.toggle('d-none', !show);
        const label = show ? 'Приховати пароль' : 'Показати пароль';
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);
    });
});
JS, View::POS_READY, 'password-toggle');
?>
<div class="site-signup py-4">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h3 mb-2"><?= Html::encode($this->title) ?></h1>
                    <p class="text-body-secondary small mb-4">
                        Створіть обліковий запис автора, щоб публікувати статті та керувати ними.
                        Читачам для перегляду статей і коментування реєстрація не потрібна.
                    </p>

                    <?php $form = ActiveForm::begin(['id' => 'signup-form']); ?>

                    <?= $form->field($model, 'username')->textInput([
                        'autofocus' => true,
                        'maxlength' => 50,
                        'autocomplete' => 'username',
                        'placeholder' => 'Від 3 до 50 символів (латиниця, цифри, _)',
                    ]) ?>

                    <?= $form->field($model, 'email')->input('email', [
                        'maxlength' => 100,
                        'autocomplete' => 'email',
                        'placeholder' => 'name@example.com',
                    ]) ?>

                    <?= $form->field($model, 'password', ['template' => $passwordTemplate])->passwordInput([
                        'maxlength' => 64,
                        'autocomplete' => 'new-password',
                        'placeholder' => 'Мінімум 8 символів',
                    ]) ?>

                    <?= $form->field($model, 'password_confirm', ['template' => $passwordTemplate])->passwordInput([
                        'maxlength' => 64,
                        'autocomplete' => 'new-password',
                        'placeholder' => 'Повторіть пароль',
                    ]) ?>

                    <div class="d-grid mt-4">
                        <?= Html::submitButton('Зареєструватися', [
                            'class' => 'btn btn-primary',
                            'name' => 'signup-button',
                        ]) ?>
                    </div>

                    <?php ActiveForm::end(); ?>

                    <div class="text-center mt-3 small">
                        Уже маєте обліковий запис?
                        <?= Html::a('Увійти', ['site/login']) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>