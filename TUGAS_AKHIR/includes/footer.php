  </div>
</main>
<footer class="footer">
  <div class="container footer-inner">
    <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &mdash; SMK &middot; Proyek Basis Data (PHP + MySQL)</p>
    <p class="muted">Dibuat dengan PHP <?= PHP_VERSION ?>, MySQL/MariaDB, HTML, CSS &amp; JavaScript</p>
  </div>
</footer>
<button type="button" class="to-top" id="to-top" aria-label="Kembali ke atas">&#8679;</button>
<script src="<?= url('assets/js/main.js') ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>
