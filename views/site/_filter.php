<?php

declare(strict_types=1);

/**
 * Панель пошуку й фільтрації над списком статей: пошук за назвою або міткою + категорії та мітки
 * у випадних списках із чекбоксами. Відправляє GET-форму на головну сторінку, яка сама застосовує фільтри.
 *
 * @var yii\web\View $this
 */

use app\models\Category;
use app\models\Tag;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

$request = Yii::$app->request;

/** Значення масивного GET-параметра (category[] / tag[]) як список рядків. */
$getList = static fn(string $name): array => array_values(array_filter((array) $request->get($name), 'is_string'));

// Поточні значення фільтрів беремо з адреси (?q=...&category[]=...&tag[]=...).
$q = (string) $request->get('q', '');
$currentCategories = $getList('category');
$currentTags = $getList('tag');

$categories = ArrayHelper::map(Category::find()->orderBy(['name' => SORT_ASC])->all(), 'slug', 'name');
$tags = ArrayHelper::map(Tag::find()->orderBy(['name' => SORT_ASC])->all(), 'slug', static fn(Tag $t): string => '#' . $t->name);

/**
 * Випадний список із чекбоксами.
 *
 * @param array<string,string> $items slug => підпис
 * @param string[] $selected
 */
$multiSelect = static function (string $name, string $label, string $emptyLabel, array $items, array $selected): string {
    $id = 'filter-' . $name;
    $list = Html::checkboxList($name . '[]', $selected, $items, [
        'unselect' => null,
        'class' => 'he-dd-list',
        'item' => static fn(int $i, string $text, string $inputName, bool $checked, string $value): string => Html::label(
            Html::checkbox($inputName, $checked, ['value' => $value, 'label' => null, 'class' => 'form-check-input'])
            . Html::tag('span', Html::encode($text)),
            null,
            ['class' => 'he-dd-item'],
        ),
    ]);

    return Html::tag('div', Html::label($label, $id, ['class' => 'form-label'])
        . Html::button(Html::tag('span', Html::encode($emptyLabel), ['class' => 'he-dd-text']), [
            'id' => $id,
            'type' => 'button',
            'class' => 'form-select he-dd-toggle',
            'data-bs-toggle' => 'dropdown',
            'data-bs-auto-close' => 'outside',
            'aria-expanded' => 'false',
            'data-empty' => $emptyLabel,
        ])
        . Html::tag('div', $list, ['class' => 'dropdown-menu he-dd-menu']), ['class' => 'he-filter-field he-dd']);
};
?>
<?= Html::beginForm(['/site/index'], 'get', ['class' => 'he-filter', 'role' => 'search']) ?>
    <div class="he-filter-field he-filter-field--wide">
        <?= Html::label('Пошук за назвою або міткою','filter-q', ['class' => 'form-label']) ?>
        <?= Html::textInput('q', $q, [
            'id' => 'filter-q',
            'class' => 'form-control',
            'maxlength' => 150,
            'placeholder' => 'Наприклад, «сніданок»',
        ]) ?>
    </div>

    <?= $multiSelect('category', 'Категорії', 'Усі категорії', $categories, $currentCategories) ?>
    <?= $multiSelect('tag', 'Мітки', 'Усі мітки', $tags, $currentTags) ?>

    <div class="he-filter-actions">
        <?= Html::a('Скинути', ['/site/index'], ['class' => 'btn he-btn-accent']) ?>
    </div>
<?= Html::endForm() ?>
<?php
// Підпис кнопки: «Усі …», назва єдиного вибраного пункту або «Обрано: N».
$this->registerJs(<<<'JS'
document.querySelectorAll('.he-dd').forEach(function (dd) {
    var text = dd.querySelector('.he-dd-text');
    var empty = dd.querySelector('.he-dd-toggle').dataset.empty;
    function refresh() {
        var checked = dd.querySelectorAll('input[type=checkbox]:checked');
        if (checked.length === 0) { text.textContent = empty; }
        else if (checked.length === 1) { text.textContent = checked[0].nextElementSibling.textContent; }
        else { text.textContent = 'Обрано: ' + checked.length; }
    }
    dd.addEventListener('change', refresh);
    refresh();
});

// Живий пошук: оновлюємо лише список статей (банер і заголовок лишаються), без перезавантаження сторінки.
// Текст — із затримкою 300 мс після останнього символу, чекбокси — одразу.
// Адреса оновлюється на /?q=...&category[]=...&tag[]=..., тож фільтри переживають оновлення сторінки.
// Без JS (або при помилці запиту) працює звичайна відправка форми.
(function () {
    var form = document.querySelector('form.he-filter');
    var list = document.getElementById('articles');
    if (!form || !list || !window.fetch || !window.URLSearchParams || !window.AbortController) { return; }
    list.setAttribute('aria-live', 'polite');

    var timer = null;
    var controller = null;

    function targetUrl() {
        var params = new URLSearchParams(new FormData(form));
        if (!params.get('q')) { params.delete('q'); }
        var query = params.toString();
        return form.getAttribute('action') + (query ? '?' + query : '');
    }

    function update() {
        var url = targetUrl();
        if (controller) { controller.abort(); }
        var current = controller = new AbortController();
        form.classList.add('is-loading');

        fetch(url, { signal: current.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.text();
            })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var newList = doc.getElementById('articles');
                if (!newList) { throw new Error('No results block'); }
                list.innerHTML = newList.innerHTML;
                history.replaceState(null, '', url);
            })
            .catch(function (error) {
                if (error.name !== 'AbortError') { form.submit(); }
            })
            .finally(function () {
                if (current === controller) { form.classList.remove('is-loading'); }
            });
    }

    form.querySelector('input[name=q]').addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(update, 300);
    });
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        clearTimeout(timer);
        update();
    });
    form.addEventListener('change', function (event) {
        if (event.target.type === 'checkbox') { update(); }
    });
})();
JS);
