        </main>
        
        <!-- FOOTER COPYRIGHT -->
        <footer class="p-3 text-center border-top bg-white text-muted small mt-auto">
            &copy; <?= date('Y') ?> <strong class="text-dark">SISTOK</strong> &bull; Sistem Informasi Stok Toko Elektronik
        </footer>
    </div>
</div>

<!-- Bootstrap Bundle JS & Custom Script -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $base ?>assets/script.js"></script>

<?php if (isset($_SESSION['flash_success'])): ?>
<script>
    Swal.fire({
        icon: 'success',
        title: 'Berhasil',
        text: <?= json_encode($_SESSION['flash_success']) ?>,
        timer: 2200,
        showConfirmButton: false,
        timerProgressBar: true
    });
</script>
<?php unset($_SESSION['flash_success']); endif; ?>

<?php if (isset($_SESSION['flash_error'])): ?>
<script>
    Swal.fire({
        icon: 'error',
        title: 'Perhatian',
        text: <?= json_encode($_SESSION['flash_error']) ?>,
        confirmButtonColor: '#4f46e5'
    });
</script>
<?php unset($_SESSION['flash_error']); endif; ?>

</body>
</html>
