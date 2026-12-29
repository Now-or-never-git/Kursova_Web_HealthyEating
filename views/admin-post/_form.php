<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var app\models\Post $model */
/** @var array<int, string> $categories */
/** @var array<int, string> $tags */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\web\View;

$this->registerJs(<<<'JS'
document.querySelectorAll('select[data-tag-select]').forEach((select) => {
    const wrapper = document.createElement('div');
    wrapper.className = 'tag-picker position-relative';

    const chips = document.createElement('div');
    chips.className = 'd-flex flex-wrap gap-1 mb-2';

    const input = document.createElement('input');
    input.type = 'search';
    input.className = 'form-control';
    input.placeholder = 'Почніть вводити назву мітки або натисніть для вибору...';
    input.autocomplete = 'off';

    const menu = document.createElement('div');
    menu.className = 'dropdown-menu w-100 shadow-sm overflow-auto';
    menu.style.maxHeight = '220px';

    wrapper.append(chips, input, menu);
    select.insertAdjacentElement('afterend', wrapper);

    const renderChips = () => {
        chips.innerHTML = '';
        const selected = Array.from(select.options).filter((opt) => opt.selected);

        if (selected.length === 0) {
            const empty = document.createElement('span');
            empty.className = 'text-body-secondary small';
            empty.textContent = 'Мітки не вибрані';
            chips.append(empty);
            return;
        }

        selected.forEach((opt) => {
            const badge = document.createElement('span');
            badge.className = 'badge text-bg-secondary d-inline-flex align-items-center gap-1 fw-normal py-2 px-2';

            const text = document.createElement('span');
            text.textContent = '#' + opt.text;

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn-close btn-close-white';
            removeBtn.style.fontSize = '0.6em';
            removeBtn.setAttribute('aria-label', 'Прибрати мітку ' + opt.text);
            removeBtn.addEventListener('click', () => {
                opt.selected = false;
                renderAll();
            });

            badge.append(text, removeBtn);
            chips.append(badge);
        });
    };

    const renderMenu = () => {
        menu.innerHTML = '';
        const query = input.value.trim().toLowerCase();
        const available = Array.from(select.options).filter(
            (opt) => !opt.selected && opt.text.toLowerCase().includes(query)
        );

        if (available.length === 0) {
            const empty = document.createElement('span');
            empty.className = 'dropdown-item-text text-body-secondary small';
            empty.textContent = query ? 'Нічого не знайдено' : 'Усі доступні мітки вже вибрані';
            menu.append(empty);
            return;
        }

        available.forEach((opt) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'dropdown-item';
            item.textContent = '#' + opt.text;
            item.addEventListener('mousedown', (e) => {
                e.preventDefault();
                opt.selected = true;
                input.value = '';
                renderAll();
                input.focus();
            });
            menu.append(item);
        });
    };

    const renderAll = () => {
        renderChips();
        renderMenu();
    };

    input.addEventListener('focus', () => {
        renderMenu();
        menu.classList.add('show');
    });

    input.addEventListener('input', () => {
        renderMenu();
        menu.classList.add('show');
    });

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            const firstItem = menu.querySelector('.dropdown-item');
            if (firstItem) {
                firstItem.dispatchEvent(new MouseEvent('mousedown', { bubbles: true, cancelable: true }));
            }
        } else if (e.key === 'Escape') {
            menu.classList.remove('show');
        }
    });

    document.addEventListener('click', (e) => {
        if (!wrapper.contains(e.target)) {
            menu.classList.remove('show');
        }
    });

    renderAll();
});
JS, View::POS_READY, 'post-tag-picker');
?>
<div class="post-form">
    <?php $form = ActiveForm::begin([
        'id' => 'post-form',
        'options' => ['enctype' => 'multipart/form-data'],
    ]); ?>

    <?= $form->field($model, 'title')->textInput(['maxlength' => 150, 'placeholder' => 'Від 5 до 150 символів']) ?>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'category_id')->dropDownList($categories, ['prompt' => 'Оберіть категорію...']) ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'published_at')->input('date') ?>
        </div>
    </div>

    <?= $form->field($model, 'tagIds')->listBox($tags, [
        'multiple' => true,
        'class' => 'form-select d-none',
        'data-tag-select' => '1',
    ]) ?>
    <?= $form->field($model, 'imageFile', [
        'template' => "{label}\n<div class=\"input-group has-validation\">{input}<button type=\"button\" class=\"btn btn-outline-secondary\" id=\"clear-image-file\" title=\"Очистити вибраний файл\" aria-label=\"Очистити вибраний файл\" disabled>×</button>{error}</div>\n{hint}",
    ])->fileInput([
                'accept' => '.jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp',
            ])->hint('Формати: JPG, JPEG, PNG, WEBP. Максимальний розмір: 5 МБ.') ?>

    <?php if ($model->getImageUrl() !== null): ?>
        <div class="mb-3">
            <div class="form-text mb-1">Поточне зображення (залиште поле порожнім, щоб зберегти його):</div>
            <?= Html::img($model->getImageUrl(), [
                'alt' => $model->title,
                'class' => 'img-thumbnail',
                'style' => 'max-height: 180px;',
            ]) ?>
        </div>
    <?php endif; ?>
    <?= $form->field($model, 'content')->textarea([
        'rows' => 8,
        'placeholder' => 'Введіть текст статті (щонайменше 10 слів)...',
    ])->hint('Мінімальний обсяг тексту: 10 слів. Абзаци та переноси рядків зберігаються.') ?>

    <div class="mt-4 d-flex gap-2">
        <?= Html::submitButton($model->isNewRecord ? 'Опублікувати' : 'Зберегти зміни', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Скасувати', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>
    <?php
    $this->registerJs(<<<'JS'
(() => {
    const fileInput = document.getElementById('post-imagefile');
    const clearBtn = document.getElementById('clear-image-file');
    if (!fileInput || !clearBtn) return;

    const syncClearBtn = () => {
        clearBtn.disabled = fileInput.files.length === 0;
    };

    fileInput.addEventListener('change', syncClearBtn);

    clearBtn.addEventListener('click', () => {
        fileInput.value = '';
        syncClearBtn();

        if (window.jQuery) {
            const $form = window.jQuery(fileInput).closest('form');
            if ($form.data('yiiActiveForm')) {
                $form.yiiActiveForm('validateAttribute', fileInput.id);
            }
        }
    });

    syncClearBtn();
})();
JS);
    ?>
</div>