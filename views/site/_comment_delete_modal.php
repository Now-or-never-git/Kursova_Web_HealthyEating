<?php

declare(strict_types=1);

/**
 * Модальне вікно підтвердження видалення коментаря.
 * Вікно одне на сторінку: адресу та нік воно бере з натиснутої кнопки «Видалити».
 *
 * @var yii\web\View $this
 */

use yii\bootstrap5\BootstrapPluginAsset;
use yii\bootstrap5\Html;

BootstrapPluginAsset::register($this);

$this->registerJs(<<<'JS'
document.getElementById('delete-comment-modal').addEventListener('show.bs.modal', (event) => {
    const button = event.relatedTarget;
    const modal = event.currentTarget;
    modal.querySelector('form').action = button.dataset.url;
    modal.querySelector('[data-comment-author]').textContent = button.dataset.author;
});
JS);
?>
<div class="modal fade" id="delete-comment-modal" tabindex="-1" aria-labelledby="delete-comment-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="delete-comment-title">Видалити коментар?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрити"></button>
            </div>
            <div class="modal-body">
                Коментар від <strong data-comment-author></strong> буде видалено разом з усіма відповідями на нього.
                Відновити їх не вдасться.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Скасувати</button>
                <?= Html::beginForm('', 'post') ?>
                    <?= Html::submitButton('Видалити', ['class' => 'btn btn-danger']) ?>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</div>
