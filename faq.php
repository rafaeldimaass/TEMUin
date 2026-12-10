<?php
require_once __DIR__ . '/includes/header.php';
$page_title = "FAQ | TEMUin";
?>
<link rel="stylesheet" href="./assets/css/pages/faq.css">
<link rel="stylesheet" href="./assets/css/global.css">

<section class="intro" aria-labelledby="page-title">
    <span class="eyebrow">Pusat Bantuan</span>
    <h1 id="page-title">Pertanyaan yang Sering Ditanyakan</h1>
    <p>Temukan jawaban seputar penggunaan TEMUin untuk mencari tim, mengikuti lomba, dan mendapatkan bimbingan.</p>
</section>
<section class="faq-list" aria-label="Daftar pertanyaan">
    <details class="faq-item" open>
        <summary>Bagaimana cara menggunakan sistem TEMUin?</summary>
        <div class="answer">
            <ol class="faq-steps">
                <li><strong>Register / Login Akun:</strong> Lakukan <em>Register</em> jika belum memiliki akun, atau langsung <em>Login</em> jika sudah terdaftar.</li>
                <li><strong>Lengkapi Profil &amp; Skills:</strong> Isi data profil serta daftar skills yang kamu kuasai agar sistem dapat mencocokkan rekomendasi tim secara akurat.</li>
                <li><strong>Dapatkan Info Lomba:</strong> Jelajahi daftar kompetisi yang tersedia pada menu <strong>Lomba</strong>.</li>
                <li><strong>Bentuk atau Gabung Tim:</strong> Bergabung dengan tim yang sedang membuka rekrutmen sesuai <em>skills</em> kamu, atau buat tim baru sendiri.</li>
                <li><strong>Cari Dosen Pembimbing:</strong> Ajukan dosen pembimbing yang sesuai dengan topik lomba untuk mendampingi persiapan timmu.</li>
            </ol>
        </div>
    </details>
    <details class="faq-item">
        <summary>Bagaimana alur mencari tim dan ikut lomba di TEMUin?</summary>
        <div class="answer">
            <p>Jelajahi info lomba yang tersedia, cari atau bentuk tim dengan anggota yang <em>skill</em>-nya saling melengkapi, lalu ajukan bimbingan ke dosen yang sesuai.</p>
        </div>
    </details>
    <details class="faq-item">
        <summary>Bagaimana cara mencari dosen pembimbing?</summary>
        <div class="answer">
            <p>Pilih dosen pembimbing yang relevan dengan kategori lomba atau topik proyek timmu melalui fitur yang tersedia di sistem.</p>
        </div>
    </details>
    <details class="faq-item">
        <summary>Siapa saja yang bisa menggunakan TEMUin?</summary>
        <div class="answer">
            <p>Sistem ini dirancang untuk mendukung civitas akademika JTI Polinema, seperti mahasiswa dan dosen.</p>
        </div>
    </details>
    <details class="faq-item">
        <summary>Apa yang harus dilakukan jika lupa kata sandi atau kesulitan akses akun?</summary>
        <div class="answer">
            <p>Gunakan fitur pemulihan kata sandi di halaman login atau hubungi admin/tim pengelola sistem jika kendala masih berlanjut.</p>
        </div>
    </details>
</section>
<aside class="help">
    <div>
        <h2>Belum menemukan jawaban?</h2>
        <p>Hubungi Admin TEMUin melalui JTI Polinema atau kirim pesan ke <a href="mailto:temuin@polinema.ac.id">temuin@polinema.ac.id</a>.</p>
    </div>
    <a href="https://wa.me/6285334808508?text=Halo%20Admin%20TEMUin%2C%20saya%20memerlukan%20bantuan." target="_blank" rel="noopener noreferrer">
        Hubungi Admin via WhatsApp&nbsp; →
    </a>
</aside>
</main>
<script>
    const faqItems = document.querySelectorAll('.faq-item');

    faqItems.forEach((item) => {
        item.querySelector('summary').addEventListener('click', () => {
            faqItems.forEach((otherItem) => {
                if (otherItem !== item) {
                    otherItem.removeAttribute('open');
                }
            });
        });
    });

    document.querySelectorAll('.faq-item').forEach((item) => {
        item.addEventListener('toggle', () => {
            const answer = item.querySelector('.answer');

            if (item.open) {
                answer.animate(
                    [{
                            opacity: 0,
                            transform: 'translateY(-6px)'
                        },
                        {
                            opacity: 1,
                            transform: 'translateY(0)'
                        }
                    ], {
                        duration: 220,
                        easing: 'ease-out'
                    }
                );
            }
        });
    });
</script>
<?php
require_once __DIR__ . '/includes/footer.php';
?>