  </div>
</div>
<div class="toast-stack" id="toastStack" aria-live="polite"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($useCharts)): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script><?php endif; ?>
<script src="<?= asset('js/app.js') ?>?v=1"></script>
<?= $pageScript ?? '' ?>
</body>
</html>
