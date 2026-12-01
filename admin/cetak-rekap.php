<?php
/** Cetak rekapitulasi per halaman admin dengan filter yang sama seperti tabel. */
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php'); exit;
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
            .brand{font-size:21pt;font-weight:700;letter-spacing:-.6px;color:#14213d;margin-bottom:4mm}
            .brand span{color:#2563eb}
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
        $where = []; $params = [];
        if ($search !== '') {
            $where[] = '(u.nama ILIKE :s1 OR u.email ILIKE :s2 OR u.no_wa ILIKE :s3)';
            $term = '%' . $search . '%';
            $params = ['s1'=>$term, 's2'=>$term, 's3'=>$term];
            $filterLabels[] = 'Pencarian: ' . $search;
        }
        if (in_array($role, ['mahasiswa','dosen'], true)) {
            $where[] = 'u.role = :role'; $params['role'] = $role;
            $filterLabels[] = 'Peran: ' . ucfirst($role);
        }
        $sql = "SELECT u.id, u.nama, u.email, u.role, u.no_wa FROM users u" . ($where ? ' WHERE '.implode(' AND ', $where) : '') . ' ORDER BY u.nama';
        $st=$pdo->prepare($sql); $st->execute($params);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[] = [$r['id'],$r['nama'],$r['email'],$r['role'],$r['no_wa']];
        $title='REKAPITULASI DATA PENGGUNA'; $headers=['ID','Nama','Email','Peran','No. WhatsApp']; $widths=[8,25,30,15,22];
    } elseif ($jenis === 'mahasiswa') {
        $search=trim($_GET['search'] ?? ''); $jurusan=trim($_GET['jurusan'] ?? '');
        $sql='SELECT pm.id, u.nama, pm.nim, pm.jurusan, pm.prodi AS program_studi, u.email, u.no_wa FROM profil_mahasiswa pm JOIN users u ON pm.user_id=u.id WHERE 1=1'; $params=[];
        if ($search!=='') { $sql.=' AND (u.nama ILIKE ? OR pm.nim ILIKE ?)'; $params[]='%'.$search.'%'; $params[]='%'.$search.'%'; $filterLabels[]='Pencarian: '.$search; }
        if ($jurusan!=='') { $sql.=' AND pm.jurusan = ?'; $params[]=$jurusan; $filterLabels[]='Jurusan: '.$jurusan; }
        $sql.=' ORDER BY pm.id DESC'; $st=$pdo->prepare($sql); $st->execute($params);
        foreach($st->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[]=[$r['id'],$r['nama'],$r['nim'],$r['jurusan'],$r['program_studi'],$r['email'],$r['no_wa']];
        $title='REKAPITULASI DATA MAHASISWA'; $headers=['ID','Nama Mahasiswa','NIM','Jurusan','Program Studi','Email','No. WhatsApp']; $widths=[6,22,14,17,18,23,20];
    } elseif ($jenis === 'dosen') {
        $search=trim($_GET['search'] ?? ''); $jurusan=trim($_GET['jurusan'] ?? '');
        $sql='SELECT pd.id,u.nama,pd.nip,pd.bidang_kepakaran,pd.pengalaman,pd.jurusan,u.email,u.no_wa FROM profil_dosen pd JOIN users u ON pd.user_id=u.id WHERE 1=1'; $params=[];
        if($search!==''){ $sql.=' AND (u.nama ILIKE ? OR pd.nip ILIKE ?)'; $params[]='%'.$search.'%'; $params[]='%'.$search.'%'; $filterLabels[]='Pencarian: '.$search; }
        if($jurusan!==''){ $sql.=' AND pd.jurusan = ?'; $params[]=$jurusan; $filterLabels[]='Jurusan: '.$jurusan; }
        $sql.=' ORDER BY pd.id DESC'; $st=$pdo->prepare($sql); $st->execute($params);
        foreach($st->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[]=[$r['id'],$r['nama'],$r['nip'],$r['bidang_kepakaran'],$r['pengalaman'],$r['jurusan'],$r['email'],$r['no_wa']];
        $title='REKAPITULASI DATA DOSEN'; $headers=['ID','Nama Dosen','NIP','Bidang Kepakaran','Pengalaman','Jurusan','Email','No. WhatsApp']; $widths=[4,15,15,19,17,12,10,8];
    } elseif ($jenis === 'lomba') {
        $q=trim($_GET['q'] ?? '');
        $sql='SELECT id,judul,kategori,deskripsi,link_detail,tanggal_penutupan FROM info_lomba'; $params=[];
        if($q!==''){ $sql.=' WHERE judul ILIKE :q'; $params['q']='%'.$q.'%'; $filterLabels[]='Pencarian: '.$q; }
        $sql.=' ORDER BY id DESC'; $st=$pdo->prepare($sql); $st->execute($params);
        foreach($st->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[]=[$r['id'],$r['judul'],$r['kategori'],$r['deskripsi'],$r['link_detail'],$r['tanggal_penutupan'] ? date('d-m-Y',strtotime($r['tanggal_penutupan'])) : '-'];
        $title='REKAPITULASI DATA KOMPETISI'; $headers=['ID','Nama Kompetisi','Kategori','Deskripsi','Link Pendaftaran','Penutupan']; $widths=[5,20,14,32,20,12];
    } elseif ($jenis === 'tim') {
        $sql="SELECT t.id, COALESCE(NULLIF(t.nama_tim,''),NULLIF(t.judul,''),'-') nama_tim, COALESCE(NULLIF(t.nama_lomba,''),NULLIF(t.judul,''),'-') nama_lomba, COALESCE(t.kategori,'-') kategori, COALESCE(t.status_tim,'-') status_tim, COALESCE(u.nama,'-') ketua, 1+(SELECT COUNT(DISTINCT a.user_id) FROM anggota_tim a WHERE a.tim_id=t.id AND a.user_id<>t.ketua_id) peserta, t.created_at FROM tim_lomba t LEFT JOIN users u ON u.id=t.ketua_id ORDER BY t.created_at DESC NULLS LAST,t.id DESC";
        foreach($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[]=[$r['id'],$r['nama_tim'],$r['nama_lomba'],$r['ketua'],$r['kategori'],$r['status_tim'],$r['peserta'],$r['created_at'] ? date('d-m-Y',strtotime($r['created_at'])) : '-'];
        $title='REKAPITULASI DATA TIM'; $headers=['ID','Nama Tim','Nama Lomba','Ketua','Kategori','Status','Peserta','Dibuat']; $widths=[5,18,19,16,12,12,7,11];
    } else { http_response_code(400); exit('Jenis rekapitulasi tidak valid.'); }

    if ($filterLabels) $subtitle .= ' | Filter: ' . implode('; ', $filterLabels);
    $pdf->title($title, $subtitle);
    $pdf->section('DAFTAR DATA (' . count($rows) . ' RECORD)');
    if (!$rows) $rows[] = array_fill(0, count($headers), '-');
    $pdf->table($headers, $rows, $widths, 11);
    $pdf->paragraph('Data pada laporan ini mengikuti pencarian dan filter yang sedang diterapkan pada halaman TEMUin.');
    $pdf->output('Rekap_' . ucfirst($jenis) . '_' . date('Ymd_His') . '.pdf');
} catch (Throwable $e) {
    error_log('Gagal membuat rekapitulasi: '.$e->getMessage());
    http_response_code(500); echo 'Gagal membuat rekapitulasi. Periksa log error server.'; exit;
}
