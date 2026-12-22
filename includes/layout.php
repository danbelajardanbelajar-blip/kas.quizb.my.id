<?php
declare(strict_types=1);

function kepala(string $judul, string $menu = '', bool $publik = false): void
{
    $u = $publik ? null : pengguna();
    $k = $u && $menu !== 'baru' ? komunitas() : null;
    $nav = ['dashboard' => 'Beranda', 'checklist' => 'Checklist', 'tagihan' => 'Tunggakan', 'kas' => 'Kas',
        'warga' => 'Warga', 'iuran' => 'Iuran', 'laporan' => 'Laporan'];
    ?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if ($publik === true): ?><meta name="robots" content="noindex"><?php endif ?>
<title><?= h($judul) ?> · <?= APP_NAMA ?></title>
<link rel="icon" href="assets/ikon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/../assets/app.css') ?>">
<script src="assets/app.js?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>" defer></script>
</head>
<body>
<?php if ($k): ?>
<header class="atas">
    <a class="merek" href="dashboard.php"><img src="assets/ikon.svg" alt="" width="30" height="30"><span><?= h($k['nama']) ?></span></a>
    <details class="akun">
        <summary><span class="inisial" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($u['nama'], 0, 1))) ?></span><span class="nama"><?= h($u['nama']) ?></span><?= ikon('bawah') ?></summary>
        <div>
            <?php $lain = daftarKomunitas($u); if (count($lain) > 1): foreach ($lain as $x): ?>
                <form method="post" action="pilih.php"><?= csrf() ?><button name="kid" value="<?= $x['id'] ?>"><?= $x['id'] == $k['id'] ? '✓ ' : '' ?><?= h($x['nama']) ?></button></form>
            <?php endforeach; endif ?>
            <?php if ($k['milik_saya']): ?>
                <a href="pengaturan.php">Pengaturan</a><a href="pengurus.php">Pengurus</a><a href="billing.php">Langganan</a>
            <?php elseif (!array_filter($lain, fn($x) => $x['pemilik_id'] == $u['id'])): ?>
                <a href="pengaturan.php?baru=1">Buat kas sendiri</a>
            <?php endif ?>
            <?php if ($u['is_admin']): ?><a href="admin.php">Panel admin</a><?php endif ?>
            <form method="post" action="logout.php"><?= csrf() ?><button>Keluar</button></form>
        </div>
    </details>
</header>
<nav class="menu" aria-label="Menu utama"><?php foreach ($nav as $f => $n): ?><a href="<?= $f ?>.php"<?= $f === $menu ? ' aria-current="page"' : '' ?>><?= $n ?></a><?php endforeach ?></nav>
<?php elseif ($menu !== 'masuk'): ?>
<header class="atas garis"><a class="merek" href="index.php"><img src="assets/ikon.svg" alt="" width="30" height="30"><span><?= APP_NAMA ?></span></a>
<?php if ($u): ?><form method="post" action="logout.php"><?= csrf() ?><button class="kecil">Keluar</button></form><?php endif ?></header>
<?php endif ?>
<main<?= $menu === 'masuk' ? ' class="gerbang"' : ($publik || $menu === 'baru' ? ' class="sempit"' : '') ?>>
<?php
    if ($u && akunDemo($u)): ?>
        <form method="post" action="logout.php" class="pesan info"><?= csrf() ?><span>Ini akun demo berisi data contoh, dan dihapus otomatis setelah <?= JAM_DEMO ?> jam.</span><button class="kecil" name="masuk" value="1">Pakai akun sendiri</button></form>
    <?php endif;
    if ($k && terkunci($k)): ?>
        <div class="pesan awas"><span>Warga aktif melebihi batas gratis (<?= BATAS_GRATIS ?>), jadi pencatatan baru berhenti sementara. Semua data tetap bisa dilihat.</span>
        <?php if ($k['milik_saya']): ?><a class="tombol kecil" href="billing.php">Aktifkan Pro</a><?php endif ?></div>
    <?php endif;
    foreach ($_SESSION['pesan'] ?? [] as [$j, $isi]) {
        echo '<p class="pesan ' . h($j) . '" role="status">' . h($isi) . '</p>';
    }
    unset($_SESSION['pesan']);
}

function kaki(): void
{
    echo '</main></body></html>';
}

/** Membuka modal; tombolnya memakai data-modal="id". $kembali terisi berarti langsung terbuka, dan menutupnya kembali ke alamat itu. */
function modalBuka(string $id, string $judul, string $kembali = ''): void
{
    ?><dialog class="modal" id="<?= h($id) ?>" aria-labelledby="<?= h($id) ?>-judul"<?= $kembali !== '' ? ' data-kembali="' . h($kembali) . '"' : '' ?>>
<div class="modal-atas"><h2 id="<?= h($id) ?>-judul"><?= h($judul) ?></h2><button type="button" class="tutup" data-tutup aria-label="Tutup"><?= ikon('tutup') ?></button></div>
<?php
}
/** Tempat kosong: ikon, judul, penjelasan, lalu tombol (HTML) bila ada. */
function hampa(string $ikon, string $judul, string $isi, string $tombol = ''): void
{
    echo '<div class="hampa">' . ikon($ikon) . '<strong>' . h($judul) . '</strong><p>' . h($isi) . "</p>$tombol</div>";
}
function modalTutup(): void { echo '</dialog>'; }

/** Formulir pencatatan: tanggal, metode, tombol. Dipakai checklist dan halaman warga. */
function bilahCatat(): void
{
    ?><div class="bilah" data-bilah hidden>
        <strong data-total>Rp0</strong><span data-jumlah></span>
        <label>Tanggal <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></label>
        <label>Cara bayar <select name="metode"><?php foreach (METODE as $m): ?><option><?= $m ?></option><?php endforeach ?></select></label>
        <button class="utama">Catat pembayaran</button>
    </div><?php
}
