<?php

declare(strict_types=1);

/**
 * Спільне модальне вікно підтвердження видалення для адмін-панелі.
 *
 * @var yii\web\View $this
 */

use yii\bootstrap5\BootstrapPluginAsset;
use yii\bootstrap5\Html;

BootstrapPluginAsset::register($this);

$this->registerJs(<<<'JS'
const adminDeleteModal = document.getElementById('admin-delete-modal');
if (adminDeleteModal) {
    adminDeleteModal.addEventListener('show.bs.modal', (event) => {
        const button = event.relatedTarget;
        if (!button) return;

        adminDeleteModal.querySelector('form').action = button.dataset.url || '';
        adminDeleteModal.querySelector('[data-delete-title]').textContent = button.dataset.title || 'Видалити запис?';
        adminDeleteModal.querySelector('[data-delete-before]').textContent = button.dataset.before || '';
        adminDeleteModal.querySelector('[data-delete-name]').textContent = button.dataset.name || '';
        adminDeleteModal.querySelector('[data-delete-after]').textContent = button.dataset.after || '';
    });
}
JS);
?>
<div class="modal fade" id="admin-delete-modal" tabindex="-1" aria-labelledby="admin-delete-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="admin-delete-title" data-delete-title>Видалити запис?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрити"></button>
            </div>
            <div class="modal-body">
                <span data-delete-before></span><strong class="text-break" data-delete-name></strong><span
                    data-delete-after></span>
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