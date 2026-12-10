<?php

/** Cetak rekapitulasi per halaman admin dengan filter yang sama seperti tabel. */
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../includes/koneksi.php';

/** Pembuat laporan HTML yang langsung diunduh sebagai PDF dari browser. */
class TemuinPdfReport
{
    private string $content = '';

    public function __construct()
    {
        $this->content = '<div id="rekap-document" class="report">';
    }

    public function title(string $title, string $subtitle = ''): void
    {
        $this->content .= '<header class="report-header">'
            . '<div class="brand">TEMU<span>in</span></div>'
            . '<p class="brand-tagline">Sistem Pencarian Info Lomba, Dospem, dan Teman Lomba</p>'
            . '<h1>' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h1>'
            . '<p>' . htmlspecialchars($subtitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>'
            . '</header>';
    }

    public function section(string $heading): void
    {
        $this->content .= '<h2 class="section-heading">' . htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h2>';
    }

    public function paragraph(string $text): void
    {
        $this->content .= '<p class="report-note">' . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
    }

    public function table(array $headers, array $rows, array $widths = [], int $fontSize = 10): void
    {
        $this->content .= '<div class="table-wrap"><table class="report-table"><colgroup>';
        $count = max(1, count($headers));
        $weights = count($widths) === $count ? array_map(static fn($v) => max(1, (float)$v), $widths) : array_fill(0, $count, 1);
        $totalWeight = array_sum($weights) ?: $count;
        foreach ($weights as $weight) {
            $this->content .= '<col style="width:' . number_format(($weight / $totalWeight) * 100, 3, '.', '') . '%">';
        }
        $this->content .= '</colgroup><thead><tr>';
        foreach ($headers as $header) {
            $this->content .= '<th>' . htmlspecialchars((string)$header, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</th>';
        }
        $this->content .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $this->content .= '<tr>';
            foreach ($row as $cell) {
                $safeCell = htmlspecialchars((string)($cell ?? '-'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $this->content .= '<td><div class="cell-content">' . nl2br($safeCell) . '</div></td>';
            }
            $this->content .= '</tr>';
        }
        $this->content .= '</tbody></table></div>';
    }

    public function output(string $filename): never
    {
        $this->content .= '</div>';
        $safeFilename = htmlspecialchars($filename, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<title>' . $safeFilename . '</title>';
        echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
        echo '<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">';
        echo '<style>
            *{box-sizing:border-box}
            html,body{margin:0;padding:0;background:#fff;color:#172033;font-family:Poppins,Arial,sans-serif}
            body{padding:0}
            .report{width:100%;padding:12mm 10mm;background:#fff}
            .report-header{padding-bottom:7mm;margin-bottom:7mm;border-bottom:2px solid #1e293b}
            .brand{font-size:21pt;font-weight:700;letter-spacing:-.6px;color:#14213d;margin:0}
            .brand span{color:#f97316}
            .brand-tagline{font-size:8pt;font-weight:400;color:#64748b;margin:0 0 4mm;line-height:1.4}
            h1{font-size:17pt;line-height:1.25;font-weight:700;margin:0 0 3mm;color:#14213d}
            .report-header p{font-size:9.5pt;color:#64748b;margin:0;line-height:1.5}
            .section-heading{font-size:12pt;font-weight:600;color:#14213d;margin:0 0 4mm}
            .table-wrap{width:100%;max-width:100%;overflow:visible}
            .report-table{width:100%;max-width:100%;border-collapse:collapse;table-layout:fixed;font-size:9pt;line-height:1.35;border:1px solid #cbd5e1}
            .report-table thead{display:table-header-group}
            .report-table th{background:#1e3a5f;color:#fff;font-weight:600;text-align:left;padding:2.2mm 1.4mm;border:1px solid #1e3a5f;vertical-align:top;white-space:normal;overflow-wrap:anywhere;word-break:break-word}
            .report-table td{padding:2.1mm 1.4mm;border:1px solid #cbd5e1;vertical-align:top;white-space:normal;overflow-wrap:anywhere;word-break:break-all;hyphens:none;color:#263449;min-width:0;height:auto}
            .report-table td .cell-content{display:block;width:100%;max-width:100%;white-space:normal;overflow-wrap:anywhere;word-break:break-all;line-height:1.35}
            .report-table td br{display:block;content:"";margin-top:1mm}
            .report-table tbody tr:nth-child(even){background:#f1f5f9}
            .report-table tbody tr{break-inside:avoid;page-break-inside:avoid;height:auto}
            @media print{.report{padding:0}.report-table{font-size:9pt}}
            .report-note{font-size:9pt;color:#64748b;margin-top:6mm;line-height:1.5}
            @page{size:A4 landscape;margin:10mm}
        </style></head><body>';
        echo $this->content;
        echo '<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>';
        echo '<script>
        (async function(){
            const report=document.getElementById("rekap-document");
            const filename=' . json_encode($filename, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) . ';
            try {
                if(document.fonts && document.fonts.ready) await document.fonts.ready;
                if(typeof html2pdf === "undefined") throw new Error("Library PDF tidak berhasil dimuat. Periksa koneksi internet.");
                const worker = html2pdf().set({
                    margin:[10,10,10,10],
                    image:{type:"jpeg",quality:0.98},
                    html2canvas:{scale:2,useCORS:true,backgroundColor:"#ffffff",scrollY:0},
                    jsPDF:{unit:"mm",format:"a4",orientation:"landscape"},
                    pagebreak:{mode:["css","legacy"],avoid:["tr","td"]}
                }).from(report);
                const blob = await worker.outputPdf("blob");
                const buffer = await blob.arrayBuffer();
                if (window.parent && window.parent !== window) {
                    window.parent.postMessage({type:"temuin-pdf-ready",filename:filename,buffer:buffer}, "*", [buffer]);
                } else {
                    const url=URL.createObjectURL(blob);
                    const a=document.createElement("a"); a.href=url; a.download=filename; a.click();
                    setTimeout(()=>URL.revokeObjectURL(url),30000);
                }
            } catch(error) {
                if (window.parent && window.parent !== window) {
                    window.parent.postMessage({type:"temuin-pdf-error",message:String(error.message||error)}, "*");
                }
                document.body.innerHTML="<p style=\\"font:16px Poppins,Arial;padding:24px;color:#991b1b\\">PDF gagal dibuat: "+String(error.message||error)+". Periksa koneksi internet lalu coba lagi.</p>";
            }
        })();
        </script></body></html>';
        exit;
    }
}

try {
    $jenis = $_GET['jenis'] ?? '';
    $pdf = new TemuinPdfReport();
    $filterLabels = [];
    $rows = [];
    $headers = [];
    $widths = [];
    $title = '';
    $subtitle = 'Tanggal cetak: ' . date('d-m-Y H:i') . ' | Dicetak oleh: ' . ($_SESSION['nama'] ?? 'Admin');

    if ($jenis === 'pengguna') {
        $search = trim($_GET['search'] ?? '');
        $role = trim($_GET['role'] ?? '');
        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = '(u.nama ILIKE :s1 OR u.email ILIKE :s2 OR u.no_wa ILIKE :s3)';
            $term = '%' . $search . '%';
            $params = ['s1' => $term, 's2' => $term, 's3' => $term];
            $filterLabels[] = 'Pencarian: ' . $search;
        }
        if (in_array($role, ['mahasiswa', 'dosen'], true)) {
            $where[] = 'u.role = :role';
            $params['role'] = $role;
            $filterLabels[] = 'Peran: ' . ucfirst($role);
        }
        $sql = "SELECT u.id, u.nama, u.email, u.role, u.no_wa FROM users u" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY u.nama';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[] = [$r['id'], $r['nama'], $r['email'], $r['role'], $r['no_wa']];
        $title = 'REKAPITULASI DATA PENGGUNA';
        $headers = ['ID', 'Nama', 'Email', 'Peran', 'No. WhatsApp'];
        $widths = [8, 25, 30, 15, 22];
    } elseif ($jenis === 'mahasiswa') {
        $search = trim($_GET['search'] ?? '');
        $jurusan = trim($_GET['jurusan'] ?? '');
        $sql = 'SELECT pm.id, u.nama, pm.nim, pm.jurusan, pm.prodi AS program_studi, u.email, u.no_wa FROM profil_mahasiswa pm JOIN users u ON pm.user_id=u.id WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (u.nama ILIKE ? OR pm.nim ILIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
            $filterLabels[] = 'Pencarian: ' . $search;
        }
        if ($jurusan !== '') {
            $sql .= ' AND pm.jurusan = ?';
            $params[] = $jurusan;
            $filterLabels[] = 'Jurusan: ' . $jurusan;
        }
        $sql .= ' ORDER BY pm.id DESC';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[] = [$r['id'], $r['nama'], $r['nim'], $r['jurusan'], $r['program_studi'], $r['email'], $r['no_wa']];
        $title = 'REKAPITULASI DATA MAHASISWA';
        $headers = ['ID', 'Nama Mahasiswa', 'NIM', 'Jurusan', 'Program Studi', 'Email', 'No. WhatsApp'];
        $widths = [6, 22, 14, 17, 18, 23, 20];
    } elseif ($jenis === 'dosen') {
        $search = trim($_GET['search'] ?? '');
        $jurusan = trim($_GET['jurusan'] ?? '');
        $sql = 'SELECT pd.id,u.nama,pd.nip,pd.bidang_kepakaran,pd.pengalaman,pd.jurusan,u.email,u.no_wa FROM profil_dosen pd JOIN users u ON pd.user_id=u.id WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (u.nama ILIKE ? OR pd.nip ILIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
            $filterLabels[] = 'Pencarian: ' . $search;
        }
        if ($jurusan !== '') {
            $sql .= ' AND pd.jurusan = ?';
            $params[] = $jurusan;
            $filterLabels[] = 'Jurusan: ' . $jurusan;
        }
        $sql .= ' ORDER BY pd.id DESC';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[] = [$r['id'], $r['nama'], $r['nip'], $r['bidang_kepakaran'], $r['pengalaman'], $r['jurusan'], $r['email'], $r['no_wa']];
        $title = 'REKAPITULASI DATA DOSEN';
        $headers = ['ID', 'Nama Dosen', 'NIP', 'Bidang Kepakaran', 'Pengalaman', 'Jurusan', 'Email', 'No. WhatsApp'];
        $widths = [4, 15, 15, 19, 17, 12, 10, 8];
    } elseif ($jenis === 'lomba') {
        $q = trim($_GET['q'] ?? '');
        $sql = 'SELECT id,judul,kategori,deskripsi,link_detail,tanggal_penutupan FROM info_lomba';
        $params = [];
        if ($q !== '') {
            $sql .= ' WHERE judul ILIKE :q';
            $params['q'] = '%' . $q . '%';
            $filterLabels[] = 'Pencarian: ' . $q;
        }
        $sql .= ' ORDER BY id DESC';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[] = [$r['id'], $r['judul'], $r['kategori'], $r['deskripsi'], $r['link_detail'], $r['tanggal_penutupan'] ? date('d-m-Y', strtotime($r['tanggal_penutupan'])) : '-'];
        $title = 'REKAPITULASI DATA KOMPETISI';
        $headers = ['ID', 'Nama Kompetisi', 'Kategori', 'Deskripsi', 'Link Pendaftaran', 'Penutupan'];
        $widths = [5, 20, 14, 32, 20, 12];
    } elseif ($jenis === 'tim') {
        $sql = "
        SELECT
            t.id,
            COALESCE(NULLIF(t.nama_tim,''), '-') AS nama_tim,
            COALESCE(NULLIF(t.nama_lomba,''), '-') AS nama_lomba,
            COALESCE(t.kategori,'-') AS kategori,
            COALESCE(t.status_tim,'-') AS status_tim,
            COALESCE(u.nama,'-') AS ketua,

            COALESCE(ag.nama_anggota, '-') AS anggota,

            1 + (
                SELECT COUNT(DISTINCT a.user_id)
                FROM anggota_tim a
                WHERE a.tim_id = t.id
                AND a.user_id <> t.ketua_id
            ) AS peserta,

            t.created_at

        FROM tim_lomba t

        LEFT JOIN users u
            ON u.id = t.ketua_id

        LEFT JOIN LATERAL (
            SELECT STRING_AGG(
                anggota.nama,
                E'\\n'
                ORDER BY anggota.nama
            ) AS nama_anggota

            FROM (
                SELECT u2.nama
                FROM users u2
                WHERE u2.id = t.ketua_id

                UNION

                SELECT u3.nama
                FROM anggota_tim a
                JOIN users u3 ON u3.id = a.user_id
                WHERE a.tim_id = t.id
            ) anggota
        ) ag ON TRUE

        WHERE LOWER(COALESCE(t.status_tim, '')) = 'closed'
        
        ORDER BY t.created_at DESC NULLS LAST, t.id DESC
    ";

        foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[] = [
                $r['id'],
                $r['nama_tim'],
                $r['nama_lomba'],
                $r['ketua'],
                $r['anggota'],
                $r['kategori'],
                $r['status_tim'],
                $r['peserta'],
                $r['created_at']
                    ? date('d-m-Y', strtotime($r['created_at']))
                    : '-'
            ];
        }

        $title = 'REKAPITULASI DATA TIM';

        $headers = [
            'ID',
            'Nama Tim',
            'Nama Lomba',
            'Ketua',
            'Anggota Tim',
            'Kategori',
            'Status',
            'Jumlah Peserta',
            'Dibuat'
        ];

        $widths = [4, 13, 14, 12, 20, 10, 9, 9, 9];
    } else {
        http_response_code(400);
        exit('Jenis rekapitulasi tidak valid.');
    }

    if ($filterLabels) $subtitle .= ' | Filter: ' . implode('; ', $filterLabels);
    $pdf->title($title, $subtitle);
    $pdf->section('DAFTAR DATA (' . count($rows) . ' RECORD)');
    if (!$rows) $rows[] = array_fill(0, count($headers), '-');
    $pdf->table($headers, $rows, $widths, 11);
    $pdf->paragraph('Data pada laporan ini mengikuti pencarian dan filter yang sedang diterapkan pada halaman TEMUin.');
    $pdf->output('Rekap_' . ucfirst($jenis) . '_' . date('Ymd_His') . '.pdf');
} catch (Throwable $e) {
    error_log('Gagal membuat rekapitulasi: ' . $e->getMessage());

    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');

    echo 'Gagal membuat rekapitulasi. Silakan coba lagi atau hubungi administrator.';

    exit;
}

//Just in case mau yang di dashboard ada tombolnya, pakai ini, (belum bisa didownload)
// <?php
// /**
//  * Laporan rekapitulasi TEMUin untuk admin.
//  * Menghasilkan PDF langsung tanpa library eksternal.
//  */
// session_start();

// if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
//     header('Location: ../auth/login.php');
//     exit;
// }

// require_once __DIR__ . '/../includes/koneksi.php';

// /** Escape teks PDF ke encoding WinAnsi yang didukung font standar PDF. */
// function pdfText(string $value): string
// {
//     $value = trim(preg_replace('/\s+/u', ' ', $value));
//     $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
//     if ($converted === false) {
//         $converted = $value;
//     }
//     return str_replace(["\\", '(', ')', "\r", "\n"], ["\\\\", '\\(', '\\)', '', ''], $converted);
// }

// /** Minimal PDF writer dengan font Courier standar; tidak memerlukan Composer. */
// class TemuinPdfReport
// {
//     private array $pages = [];
//     private array $current = [];
//     private float $y = 0;
//     private const PAGE_WIDTH = 841.89;
//     private const PAGE_HEIGHT = 595.28;
//     private const LEFT = 38;
//     private const RIGHT = 804;
//     private const BOTTOM = 38;

//     public function __construct() { $this->newPage(); }

//     private function newPage(): void
//     {
//         if ($this->current) $this->pages[] = $this->current;
//         $this->current = [];
//         $this->y = 555;
//     }

//     private function rawText(string $text, float $x, float $y, int $size = 9, bool $bold = false): void
//     {
//         $this->current[] = ['type' => 'text', 'text' => $text, 'x' => $x, 'y' => $y, 'size' => $size, 'bold' => $bold];
//     }

//     private function rule(float $y): void
//     {
//         $this->current[] = ['type' => 'rule', 'y' => $y];
//     }

//     private function ensureSpace(float $height = 14): void
//     {
//         if ($this->y - $height < self::BOTTOM) $this->newPage();
//     }

//     public function title(string $title, string $subtitle = ''): void
//     {
//         $this->rawText('TEMUin', self::LEFT, $this->y, 19, true);
//         $this->y -= 27;
//         $this->rawText($title, self::LEFT, $this->y, 13, true);
//         $this->y -= 17;
//         if ($subtitle !== '') {
//             $this->rawText($subtitle, self::LEFT, $this->y, 8);
//             $this->y -= 18;
//         }
//         $this->rule($this->y);
//         $this->y -= 15;
//     }

//     public function section(string $heading): void
//     {
//         $this->ensureSpace(30);
//         $this->y -= 3;
//         $this->rawText($heading, self::LEFT, $this->y, 11, true);
//         $this->y -= 16;
//     }

//     public function paragraph(string $text, int $maxChars = 145): void
//     {
//         $words = preg_split('/\\s+/', trim($text));
//         $line = '';
//         foreach ($words as $word) {
//             if ($line !== '' && strlen($line . ' ' . $word) > $maxChars) {
//                 $this->ensureSpace(13);
//                 $this->rawText($line, self::LEFT, $this->y, 8);
//                 $this->y -= 12;
//                 $line = $word;
//             } else $line .= ($line === '' ? '' : ' ') . $word;
//         }
//         if ($line !== '') {
//             $this->ensureSpace(13);
//             $this->rawText($line, self::LEFT, $this->y, 8);
//             $this->y -= 12;
//         }
//     }

//     public function table(array $headers, array $rows, array $widths, int $fontSize = 8): void
//     {
//         $totalWeight = max(1, array_sum($widths));
//         $available = self::RIGHT - self::LEFT;
//         $columnWidths = [];
//         foreach ($widths as $weight) $columnWidths[] = $available * ($weight / $totalWeight);
//         $this->drawTableRow($headers, $columnWidths, $fontSize, true);
//         $this->rule($this->y + 3);
//         $this->y -= 5;

//         foreach ($rows as $row) {
//             $wrapped = [];
//             foreach ($row as $i => $value) {
//                 $colWidth = $columnWidths[$i] ?? 60;
//                 $maxChars = max(5, (int) floor(($colWidth - 8) / ($fontSize * 0.60)));
//                 $wrapped[] = $this->wrapCell((string) $value, $maxChars);
//             }
//             $lineCount = max(array_map('count', $wrapped));
//             $rowHeight = max(13, $lineCount * ($fontSize + 3) + 5);
//             $this->ensureSpace($rowHeight + 3);
//             for ($line = 0; $line < $lineCount; $line++) {
//                 $x = self::LEFT;
//                 foreach ($wrapped as $i => $cellLines) {
//                     $this->rawText($cellLines[$line] ?? '', $x + 3, $this->y, $fontSize);
//                     $x += $columnWidths[$i] ?? 60;
//                 }
//                 $this->y -= ($fontSize + 3);
//             }
//             $this->y -= 3;
//         }
//         $this->y -= 7;
//     }

//     private function drawTableRow(array $cells, array $columnWidths, int $fontSize, bool $bold): void
//     {
//         $wrapped = [];
//         foreach ($cells as $i => $cell) {
//             $maxChars = max(5, (int) floor((($columnWidths[$i] ?? 60) - 8) / ($fontSize * 0.60)));
//             $wrapped[] = $this->wrapCell((string) $cell, $maxChars);
//         }
//         $lineCount = max(array_map('count', $wrapped));
//         $height = max(14, $lineCount * ($fontSize + 3) + 4);
//         $this->ensureSpace($height + 5);
//         for ($line = 0; $line < $lineCount; $line++) {
//             $x = self::LEFT;
//             foreach ($wrapped as $i => $cellLines) {
//                 $this->rawText($cellLines[$line] ?? '', $x + 3, $this->y, $fontSize, $bold);
//                 $x += $columnWidths[$i] ?? 60;
//             }
//             $this->y -= ($fontSize + 3);
//         }
//         $this->y -= 2;
//     }

//     private function wrapCell(string $value, int $width): array
//     {
//         $value = trim(preg_replace('/\\s+/u', ' ', $value));
//         if ($value === '') return ['-'];
//         $words = preg_split('/\\s+/', $value);
//         $lines = [];
//         $line = '';
//         foreach ($words as $word) {
//             while (strlen($word) > $width) {
//                 if ($line !== '') { $lines[] = $line; $line = ''; }
//                 $lines[] = substr($word, 0, $width);
//                 $word = substr($word, $width);
//             }
//             if ($line !== '' && strlen($line . ' ' . $word) > $width) {
//                 $lines[] = $line; $line = $word;
//             } else $line .= ($line === '' ? '' : ' ') . $word;
//         }
//         if ($line !== '') $lines[] = $line;
//         return $lines ?: ['-'];
//     }

//     public function output(string $filename): never
//     {
//         if ($this->current) $this->pages[] = $this->current;
//         header('Content-Type: text/html; charset=UTF-8');
//         header('Cache-Control: no-store, no-cache, must-revalidate');
//         echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
//         echo '<title>' . htmlspecialchars($filename, ENT_QUOTES, 'UTF-8') . '</title>';
//         echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
//         echo '<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">';
//         echo '<style>@page{size:A4 landscape;margin:0}*{box-sizing:border-box}body{margin:0;background:#fff;color:#172033;font-family:Poppins,Arial,sans-serif}.pdf-report{width:297mm}.page{position:relative;width:297mm;height:210mm;background:#fff;overflow:hidden;page-break-after:always;break-after:page}.page:last-child{page-break-after:auto;break-after:auto}.item{position:absolute;white-space:pre-wrap;line-height:1.35;overflow-wrap:anywhere;color:#172033}.rule{position:absolute;height:0;border-top:0.45mm solid #687386}</style></head><body>';
//         echo '<div id="pdf-report" class="pdf-report">';
//         foreach ($this->pages as $page) {
//             echo '<main class="page">';
//             foreach ($page as $item) {
//                 if ($item['type'] === 'rule') {
//                     $top = (self::PAGE_HEIGHT - $item['y']) / 2.834645669;
//                     echo '<div class="rule" style="left:13.4mm;top:' . $top . 'mm;width:270mm"></div>';
//                 } else {
//                     $left = $item['x'] / 2.834645669;
//                     $top = (self::PAGE_HEIGHT - $item['y'] - $item['size'] * 1.15) / 2.834645669;
//                     $weight = $item['bold'] ? 600 : 400;
//                     echo '<div class="item" style="left:' . $left . 'mm;top:' . $top . 'mm;font-size:' . $item['size'] . 'pt;font-weight:' . $weight . '">' . htmlspecialchars((string)$item['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>';
//                 }
//             }
//             echo '</main>';
//         }
//         echo '</div><script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>';
//         echo '<script>(async function(){const report=document.getElementById("pdf-report");const filename=' . json_encode($filename, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) . ';try{if(document.fonts&&document.fonts.ready)await document.fonts.ready;if(typeof html2pdf==="undefined")throw new Error("Library PDF gagal dimuat. Periksa koneksi internet.");const blob=await html2pdf().set({margin:0,filename:filename,image:{type:"jpeg",quality:.98},html2canvas:{scale:2,useCORS:true,backgroundColor:"#fff",scrollY:0},jsPDF:{unit:"mm",format:"a4",orientation:"landscape"},pagebreak:{mode:["css","legacy"],avoid:[".item"]}}).from(report).outputPdf("blob");const buffer=await blob.arrayBuffer();if(window.parent&&window.parent!==window){window.parent.postMessage({type:"temuin-pdf-ready",filename:filename,buffer:buffer},"*",[buffer]);}else{const url=URL.createObjectURL(blob);const a=document.createElement("a");a.href=url;a.download=filename;a.click();setTimeout(()=>URL.revokeObjectURL(url),30000);}}catch(e){if(window.parent&&window.parent!==window)window.parent.postMessage({type:"temuin-pdf-error",message:String(e.message||e)},"*");document.body.innerHTML="<p style=\"font:16px Arial;padding:24px;color:#991b1b\">PDF gagal dibuat: "+String(e.message||e)+"</p>";}})();</script></body></html>';
//         exit;
//     }
// }

// try {
//     $allowed = ['total_tim', 'tim_close', 'tim_open', 'data_tim', 'data_mahasiswa', 'data_lomba', 'data_pengguna'];
//     $selected = $_GET['bagian'] ?? [];
//     if (!is_array($selected)) $selected = explode(',', (string)$selected);
//     $selected = array_values(array_unique(array_intersect($allowed, array_map('strval', $selected))));
//     if (!$selected) { http_response_code(400); exit('Pilih minimal satu bagian laporan.'); }

//     $tanggalCetak = date('d-m-Y H:i');
//     $pdf = new TemuinPdfReport();
//     $pdf->title('LAPORAN REKAPITULASI TEMUin', 'Tanggal cetak: ' . $tanggalCetak . ' | Dicetak oleh: ' . ($_SESSION['nama'] ?? 'Administrator'));

//     $totalAllTeams = null; $totalClosedTeams = null; $totalOpenTeams = null;
//     if (array_intersect($selected, ['total_tim', 'tim_close', 'tim_open'])) {
//         $totalAllTeams = (int)$pdo->query('SELECT COUNT(*) FROM tim_lomba')->fetchColumn();
//         $totalClosedTeams = (int)$pdo->query("SELECT COUNT(*) FROM tim_lomba WHERE LOWER(COALESCE(status_tim,'')) = 'closed'")->fetchColumn();
//         $totalOpenTeams = (int)$pdo->query("SELECT COUNT(*) FROM tim_lomba WHERE LOWER(COALESCE(status_tim,'')) = 'open'")->fetchColumn();
//         $summaryRows = [];
//         if (in_array('total_tim', $selected, true)) $summaryRows[] = ['Total tim terbuat (semua status)', number_format($totalAllTeams, 0, ',', '.')];
//         if (in_array('tim_close', $selected, true)) $summaryRows[] = ['Total tim terbentuk (status closed)', number_format($totalClosedTeams, 0, ',', '.')];
//         if (in_array('tim_open', $selected, true)) $summaryRows[] = ['Tim sedang rekrut (status open)', number_format($totalOpenTeams, 0, ',', '.')];
//         $pdf->section('RINGKASAN JUMLAH TIM');
//         $pdf->table(['Indikator', 'Jumlah'], $summaryRows, [72, 28], 9);
//     }

//     if (in_array('data_tim', $selected, true)) {
//         $teams = $pdo->query(
//             "SELECT t.id, COALESCE(NULLIF(t.nama_tim,''), NULLIF(t.judul,''), '-') AS nama_tim,
//                     COALESCE(NULLIF(t.nama_lomba,''), NULLIF(t.judul,''), '-') AS nama_lomba,
//                     COALESCE(t.kategori, '-') AS kategori, COALESCE(u.nama, '-') AS ketua,
//                     COALESCE((SELECT string_agg(DISTINCT um.nama, ', ' ORDER BY um.nama)
//                               FROM anggota_tim a JOIN users um ON um.id = a.user_id
//                               WHERE a.tim_id = t.id AND a.user_id <> t.ketua_id), '-') AS anggota,
//                     t.created_at
//              FROM tim_lomba t LEFT JOIN users u ON u.id = t.ketua_id
//              WHERE LOWER(COALESCE(t.status_tim,'')) = 'closed'
//              ORDER BY t.created_at DESC NULLS LAST, t.id DESC"
//         )->fetchAll(PDO::FETCH_ASSOC);
//         $pdf->section('DATA TIM (HANYA STATUS CLOSED)');
//         $rows = [];
//         foreach ($teams as $team) {
//             $created = $team['created_at'] ? date('d-m-Y', strtotime($team['created_at'])) : '-';
//             $rows[] = [$team['id'], $team['nama_tim'], $team['nama_lomba'], $team['ketua'], $team['anggota'], $team['kategori'], $created];
//         }
//         if (!$rows) $rows[] = ['-', 'Belum ada tim berstatus closed', '-', '-', '-', '-', '-'];
//         $pdf->table(['ID', 'Nama Tim', 'Nama Lomba', 'Ketua Tim', 'Anggota Tim', 'Kategori', 'Dibuat'], $rows, [5, 17, 17, 16, 25, 10, 10], 7);
//         $pdf->paragraph('Daftar tim pada bagian ini hanya menampilkan tim dengan status closed. Kolom anggota memuat anggota yang tercatat pada tabel anggota_tim; ketua ditampilkan terpisah.');
//     }

//     if (in_array('data_mahasiswa', $selected, true)) {
//         $rows = [];
//         $stmt = $pdo->query("SELECT pm.id, u.nama, pm.nim, pm.jurusan, pm.prodi, u.email, u.no_wa
//                              FROM profil_mahasiswa pm JOIN users u ON u.id = pm.user_id ORDER BY u.nama");
//         foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[] = [$r['id'], $r['nama'], $r['nim'], $r['jurusan'], $r['prodi'], $r['email'], $r['no_wa'] ?? '-'];
//         $pdf->section('DATA MAHASISWA');
//         if (!$rows) $rows[] = ['-', 'Belum ada data mahasiswa', '-', '-', '-', '-', '-'];
//         $pdf->table(['ID', 'Nama Mahasiswa', 'NIM', 'Jurusan', 'Program Studi', 'Email', 'No. WhatsApp'], $rows, [5, 20, 13, 16, 18, 18, 10], 7);
//     }

//     if (in_array('data_lomba', $selected, true)) {
//         $rows = [];
//         $stmt = $pdo->query('SELECT id, judul, kategori, deskripsi, link_detail, tanggal_penutupan FROM info_lomba ORDER BY id DESC');
//         foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[] = [$r['id'], $r['judul'], $r['kategori'], $r['deskripsi'], $r['link_detail'], $r['tanggal_penutupan'] ? date('d-m-Y', strtotime($r['tanggal_penutupan'])) : '-'];
//         $pdf->section('DATA LOMBA');
//         if (!$rows) $rows[] = ['-', 'Belum ada data lomba', '-', '-', '-', '-'];
//         $pdf->table(['ID', 'Nama Lomba', 'Kategori', 'Deskripsi', 'Link Detail', 'Penutupan'], $rows, [5, 20, 13, 32, 20, 10], 7);
//     }

//     if (in_array('data_pengguna', $selected, true)) {
//         $rows = [];
//         $stmt = $pdo->query('SELECT id, nama, email, role, no_wa FROM users ORDER BY nama');
//         foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[] = [$r['id'], $r['nama'], $r['email'], $r['role'], $r['no_wa'] ?? '-'];
//         $pdf->section('DATA PENGGUNA');
//         if (!$rows) $rows[] = ['-', 'Belum ada data pengguna', '-', '-', '-'];
//         $pdf->table(['ID', 'Nama', 'Email', 'Peran', 'No. WhatsApp'], $rows, [7, 25, 32, 14, 22], 8);
//     }

//     $pdf->paragraph('Laporan dibuat otomatis berdasarkan bagian yang dipilih admin pada Dashboard TEMUin.');
//     $pdf->output('Rekapitulasi_TEMUin_' . date('Ymd_His') . '.pdf');
// } catch (Throwable $e) {
//     error_log('Gagal membuat laporan TEMUin: ' . $e->getMessage());
//     http_response_code(500);
//     echo 'Laporan gagal dibuat. Periksa log error server untuk detailnya.';
//     exit;
// }
