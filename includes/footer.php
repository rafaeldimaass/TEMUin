<?php
if (!isset($base)) {
    $__jobsheetRoot = dirname(__DIR__); 
    $__scriptDir = dirname($_SERVER['SCRIPT_FILENAME']);
    $__rel = ltrim(str_replace('\\', '/', substr($__scriptDir, strlen($__jobsheetRoot))), '/');
    $base = $__rel === '' ? '' : str_repeat('../', substr_count($__rel, '/') + 1);
}
?>

<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <!-- KHUSUS ADMIN: Footer di dalam <main> agar tidak menyamping -->
    <footer>
        <p>&copy; <?= date('Y') ?> TEMUin - KejarDetlen. All Rights Reserved.</p>
    </footer>
</main> <!-- Penutup diletakkan SETELAH footer -->
<?php else: ?>
    <!-- KHUSUS MAHASISWA/DOSEN: Footer di luar <main> -->
</main>
    <footer>
        <p>&copy; <?= date('Y') ?> TEMUin - KejarDetlen. All Rights Reserved.</p>
    </footer>
    <?php endif; ?>
    <script src="<?php echo $base; ?>assets/js/script.js"></script>
     <script>
    (function () {
        let frame = null;
        window.downloadRekap = function (url) {
            if (!frame) {
                frame = document.createElement('iframe');
                frame.id = 'rekapDownloadFrame';
                frame.title = 'Proses unduhan rekapitulasi';
                frame.setAttribute('aria-hidden', 'true');
                frame.style.cssText = 'position:fixed;width:1px;height:1px;opacity:0;pointer-events:none;left:-10px;top:-10px;';
                document.body.appendChild(frame);
            }
            const separator = url.includes('?') ? '&' : '?';
            frame.src = url + separator + '_download=' + Date.now();
        };

        window.addEventListener('message', function (event) {
            if (!frame || event.source !== frame.contentWindow || !event.data) return;
            if (event.data.type === 'temuin-pdf-error') {
                alert('PDF gagal dibuat: ' + (event.data.message || 'Terjadi kesalahan. Periksa koneksi internet lalu coba lagi.'));
                return;
            }
            if (event.data.type !== 'temuin-pdf-ready') return;
            try {
                const blob = new Blob([event.data.buffer], { type: 'application/pdf' });
                const objectUrl = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = objectUrl;
                link.download = event.data.filename || 'Rekap_TEMUin.pdf';
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function () { URL.revokeObjectURL(objectUrl); }, 30000);
            } catch (error) {
                alert('PDF berhasil dibuat, tetapi unduhan gagal dimulai. Silakan coba lagi.');
            }
        });
    })();
    </script>

</body>
</html>