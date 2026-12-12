<?php $message = flash(); ?>
</main>
<footer class="footer">
    <div class="container">© <?= date('Y') ?> <?= e(config('site_name')) ?></div>
</footer>
<?php if ($message): ?>
    <div class="toast animate__animated animate__fadeInUp" role="status" data-toast><?= e($message) ?></div>
<?php endif ?>
<!-- dialog: затемнение и закрытие по Esc делает браузер -->
<dialog class="modal" data-confirm-dialog>
    <form class="modal__box animate__animated animate__fadeIn" method="dialog">
        <p class="modal__text" data-confirm-text>Вы уверены?</p>
        <div class="modal__actions">
            <button class="btn btn--ghost" value="cancel">Отмена</button>
            <button class="btn" value="ok">Подтвердить</button>
        </div>
    </form>
</dialog>
<script src="js/main.js"></script>
</body>
</html>
