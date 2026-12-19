</main>
<?php if (is_login()): ?>
    <footer class="app-footer">&copy; <?= date('Y') ?> Lobbyin &mdash; Sistem Informasi Peminjaman Ruang Kelas.</footer>
    </div>
    </div>
<?php else: ?>
<footer class="footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> Lobbyin &mdash; Sistem Peminjaman Ruang Kelas. Project UAS Pemrograman Web Dasar.</p>
    </div>
</footer>
<?php endif; ?>
<script src="<?= e(url('assets/js/app.js')) ?>?v=4" defer></script>
</body>
</html>
