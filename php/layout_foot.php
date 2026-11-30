<?php $year = COPYRIGHT_YEAR; $owner = e(STUDENT_NAME); ?>
<footer class="site-footer">
    &copy; <?= e($year) ?> <?= $owner ?>. All rights reserved.
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('js/app.js')) ?>?v=<?= filemtime(__DIR__ . '/../js/app.js') ?>"></script>
<script src="<?= e(url('js/validate.js')) ?>?v=<?= filemtime(__DIR__ . '/../js/validate.js') ?>"></script>
<?php if (!empty($pageScripts)): foreach ($pageScripts as $script): ?>
    <script src="<?= e(url($script)) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
