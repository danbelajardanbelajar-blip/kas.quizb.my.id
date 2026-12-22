<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/vendor/autoload.php';
$k = komunitas();
$kid = (int) $k['id'];

/** Memastikan penambahan $n warga tidak melewati batas paket gratis. */
function cekKuota(array $k, int $n): void
{
    if (!$k['pro'] && jumlahAktif((int) $k['id']) + $n > BATAS_GRATIS) {
        pesan('gagal', 'Paket gratis maksimal ' . BATAS_GRATIS . ' warga aktif. Aktifkan Pro untuk menambah lagi.');
        ke($k['milik_saya'] ? 'billing.php' : 'warga.php');
    }
}
function simpanWarga(int $kid, string $nama, string $rumah, string $wa, ?string $mulai): void
{
    q('INSERT INTO warga (komunitas_id, nama, nomor_rumah, no_wa, mulai_bulan, token, dibuat) VALUES (?,?,?,?,?,?,?)',
        [$kid, $nama, $rumah, $wa, $mulai, token(), sekarang()]);
}

if (isset($_GET['contoh'])) {
    Shuchkin\SimpleXLSXGen::fromArray([['Nama', 'Nomor Rumah', 'No WA'],
        ["\0Budi Santoso", "\0A-1", "\00081234567890"], ["\0Siti Aminah", "\0A-2", "\00081298765432"]])->downloadAs('contoh-data-warga.xlsx');
    exit;
}

if (dikirim()) {
    if (isset($_FILES['berkas'])) {
        $f = $_FILES['berkas'];
        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2_000_000) {
            pesan('gagal', 'Berkas gagal diunggah. Ukuran maksimal 2 MB.');
            ke('warga.php');
        }
        if (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) === 'csv') {
            $isi = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($f['tmp_name']));
            $pisah = substr_count(strtok($isi, "\n") ?: '', ';') ? ';' : ',';
            $rows = array_map(fn($b) => str_getcsv($b, $pisah, '"', ''), preg_split('/\r\n|\r|\n/', $isi));
        } else {
            $x = Shuchkin\SimpleXLSX::parse($f['tmp_name']);
            $rows = $x ? iterator_to_array($x->readRows(), false) : [];
        }
        $sudah = [];
        $kunci = fn($n, $r) => mb_strtolower($n . '|' . $r);
        foreach (semuaWarga($kid) as $w) {
            $sudah[$kunci($w['nama'], $w['nomor_rumah'])] = true;
        }
        $baru = [];
        $lewat = $tanpaWa = 0;
        foreach (array_slice($rows, 1, 2000) as $r) {
            $sel = fn($i) => trim((string) ($r[$i] ?? ''));
            $nama = mb_substr($sel(0), 0, 150);
            $rumah = mb_substr($sel(1), 0, 50);
            if ($nama === '') {
                continue;
            }
            if (isset($sudah[$kunci($nama, $rumah)])) {
                $lewat++;
                continue;
            }
            $sudah[$kunci($nama, $rumah)] = true;
            $wa = rapikanWa($sel(2));
            $tanpaWa += (int) ($wa === '');
            $baru[] = [$nama, $rumah, $wa];
        }
        if (!$baru) {
            pesan('gagal', $lewat ? 'Semua nama di berkas sudah ada.' : 'Tidak ada data yang terbaca. Pakai contoh Excel yang disediakan.');
            ke('warga.php');
        }
        cekKuota($k, count($baru));
        transaksi(function () use ($baru, $kid) {
            foreach ($baru as [$n, $r, $wa]) {
                simpanWarga($kid, $n, $r, $wa, null);
            }
        });
        pesan('sukses', count($baru) . ' warga ditambahkan.' . ($lewat ? " $lewat dilewati karena sudah ada." : '')
            . ($tanpaWa ? " $tanpaWa belum punya nomor WA yang sah." : ''));
        ke('warga.php');
    }
    $nama = teks('nama', 150);
    $waAsli = teks('no_wa', 30);
    $wa = rapikanWa($waAsli);
    if ($nama === '' || ($waAsli !== '' && $wa === '')) {
        pesan('gagal', $nama === '' ? 'Nama warga harus diisi.' : 'Nomor WA tidak sah. Contoh: 081234567890.');
        ke('warga.php');
    }
    cekKuota($k, 1);
    simpanWarga($kid, $nama, teks('nomor_rumah', 50), $wa, bacaBulan($_POST['mulai'] ?? ''));
    pesan('sukses', "$nama ditambahkan.");
    ke('warga.php');
}

$semua = semuaWarga($kid);
$tunggak = array_column(daftarTunggakan($kid), 'total', 'id');
$aktif = jumlahAktif($kid);
kepala('Warga', 'warga');
?>
<div class="judul"><h1>Warga <small class="redup"><?= $aktif ?> aktif<?= $k['pro'] ? '' : ' dari ' . BATAS_GRATIS . ' di paket gratis' ?></small></h1>
<div><button type="button" data-modal="impor"><?= ikon('unggah') ?>Impor Excel</button><button type="button" class="utama" data-modal="tambah"><?= ikon('tambah') ?>Tambah warga</button></div></div>
<?php modalBuka('tambah', 'Tambah warga') ?>
    <form method="post" class="isian satu"><?= csrf() ?>
        <label>Nama<input name="nama" required maxlength="150" autofocus></label>
        <label>Nomor rumah<input name="nomor_rumah" maxlength="50" placeholder="A-12"></label>
        <label>Nomor WA<input name="no_wa" inputmode="tel" maxlength="30" placeholder="081234567890"></label>
        <label>Mulai ditagih (boleh kosong)<input type="month" name="mulai" pattern="20\d\d-\d\d" placeholder="2026-01"><small>Isi untuk warga yang baru pindah. Kosong berarti mengikuti awal iuran.</small></label>
        <button class="utama">Tambah warga</button>
    </form>
<?php modalTutup(); modalBuka('impor', 'Impor dari Excel') ?>
    <p class="redup">Kolom: Nama, Nomor Rumah, No WA. Baris pertama dianggap judul.</p>
    <p><a class="tombol kecil" href="warga.php?contoh=1"><?= ikon('unduh') ?>Unduh contoh Excel</a></p>
    <form method="post" enctype="multipart/form-data" class="isian satu"><?= csrf() ?>
        <label>Berkas .xlsx atau .csv<input type="file" name="berkas" accept=".xlsx,.csv" required></label>
        <button class="utama">Impor data</button>
    </form>
<?php modalTutup() ?>
<section class="kartu">
<?php if (!$semua): ?><?php hampa('warga', 'Belum ada warga', 'Tambahkan satu per satu, atau impor dari Excel untuk banyak nama sekaligus.', '<button type="button" class="utama" data-modal="tambah">Tambah warga</button>') ?><?php else: ?>
    <label class="cari"><input type="search" data-cari="#daftar" placeholder="Cari nama atau nomor rumah" aria-label="Cari warga"></label>
    <table id="daftar"><thead><tr><th>Rumah</th><th>Nama</th><th class="kanan">Tunggakan</th></tr></thead><tbody>
    <?php foreach ($semua as $w): ?>
    <tr><td class="redup"><?= h($w['nomor_rumah']) ?></td><td><a class="nama-warga" href="warga_detail.php?id=<?= $w['id'] ?>"><?= h($w['nama']) ?></a>
        <?php if ($w['selesai_bulan']): ?><span class="lencana">Pindah sejak <?= namaBulan(geserBulan($w['selesai_bulan'], 1)) ?></span><?php endif ?>
        <?php if (!$w['no_wa']): ?><span class="lencana">Tanpa WA</span><?php endif ?></td>
        <td class="kanan"><?= isset($tunggak[$w['id']]) ? '<strong class="merah">' . rp($tunggak[$w['id']]) . '</strong>' : '<span class="lencana hijau">Lunas</span>' ?></td></tr>
    <?php endforeach ?></tbody></table>
<?php endif ?></section>
<?php kaki();
