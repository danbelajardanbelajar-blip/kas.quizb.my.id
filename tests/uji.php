<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
// Uji perhitungan. Jalankan: php tests/uji.php  (memakai SQLite sementara, tidak menyentuh data asli)
$f = tempnam(sys_get_temp_dir(), 'kwuji');
putenv('DB_DRIVER=sqlite');
putenv("DB_SQLITE=$f");
putenv('MIDTRANS_SERVER_KEY=kunci-uji');
putenv('APP_URL=https://contoh.test');
require __DIR__ . '/../vendor/autoload.php';
foreach (['app', 'akun', 'tagihan', 'midtrans', 'laporan', 'demo'] as $x) {
    require __DIR__ . "/../includes/$x.php";
}
$n = $gagal = 0;
function cek(string $apa, mixed $dapat, mixed $harap): void
{
    global $n, $gagal;
    $n++;
    if ($dapat !== $harap) {
        $gagal++;
        echo "GAGAL $apa: dapat " . json_encode($dapat) . ', seharusnya ' . json_encode($harap) . "\n";
    }
}
function ditolak(callable $f): bool { try { $f(); return false; } catch (DomainException) { return true; } }

$ini = date('Y-m-01');
$b = fn(int $x) => geserBulan($ini, $x);
$ym = fn(int $x) => substr($b($x), 0, 7);
$besok = date('Y-m-d H:i:s', time() + 86400);
foreach ([1, 2] as $u) {
    q('INSERT INTO users (google_id, email, nama, trial_sampai, dibuat) VALUES (?,?,?,?,?)', ["g$u", "u$u@contoh.test", "U$u", $besok, sekarang()]);
    q('INSERT INTO komunitas (pemilik_id, nama, saldo_awal, token, dibuat) VALUES (?,?,?,?,?)', [$u, "RT $u & Co", 100000, "t$u", sekarang()]);
}
$k = baris('SELECT * FROM komunitas WHERE id = 1');
$tambahWarga = function (int $kid, string $nama, ?string $mulai = null, ?string $selesai = null) {
    q('INSERT INTO warga (komunitas_id, nama, mulai_bulan, selesai_bulan, token, dibuat) VALUES (?,?,?,?,?,?)', [$kid, $nama, $mulai, $selesai, token(), sekarang()]);
    return (int) db()->lastInsertId();
};
$budi = $tambahWarga(1, 'Budi & <Ani>');
$baru = $tambahWarga(1, 'Baru', $b(-1));
$pindah = $tambahWarga(1, 'Pindah', null, $b(-2));
$bebas = $tambahWarga(1, 'Bebas');
$asing = $tambahWarga(2, 'Asing');
q('INSERT INTO iuran (komunitas_id, nama, mulai_bulan, dibuat) VALUES (1,?,?,?)', ['Keamanan', $b(-3), sekarang()]);
q('INSERT INTO iuran_tarif VALUES (1,?,20000)', [$b(-3)]);
q('INSERT INTO iuran_tarif VALUES (1,?,25000)', [$ini]);
q('INSERT INTO iuran_bebas VALUES (1,?)', [$bebas]);

$t = array_column(daftarTunggakan(1), 'total', 'nama');
cek('tarif naik tidak mengubah bulan lama', $t['Budi & <Ani>'], 85000);
cek('warga baru ditagih sejak masuk', $t['Baru'], 45000);
cek('warga pindah berhenti ditagih', $t['Pindah'], 40000);
cek('warga bebas tidak ditagih', isset($t['Bebas']), false);
cek('batas aktif tidak menghitung yang pindah', jumlahAktif(1), 3);

$ids = catatPembayaran($k, ["$budi:1:{$ym(-3)}", "$budi:1:{$ym(0)}", "$baru:1:{$ym(1)}"], date('Y-m-d'), 'Tunai', 'Uji');
cek('satu pembayaran per warga', count($ids), 2);
cek('saldo bertambah', saldo($k), 100000 + 45000 + 25000);
cek('bayar ganda ditolak', ditolak(fn() => catatPembayaran($k, ["$budi:1:{$ym(0)}"], date('Y-m-d'), 'Tunai', 'Uji')), true);
cek('warga komunitas lain ditolak', ditolak(fn() => catatPembayaran($k, ["$asing:1:{$ym(0)}"], date('Y-m-d'), 'Tunai', 'Uji')), true);
cek('bulan sebelum iuran ditolak', ditolak(fn() => catatPembayaran($k, ["$budi:1:{$ym(-4)}"], date('Y-m-d'), 'Tunai', 'Uji')), true);
cek('sebagian salah tidak menyimpan apa pun', ditolak(fn() => catatPembayaran($k, ["$budi:1:{$ym(-2)}", "$bebas:1:{$ym(0)}"], date('Y-m-d'), 'Tunai', 'Uji')) && saldo($k) === 170000, true);
$c = capaian(1, $ini);
cek('capaian bulan ini', [$c['lunas'], $c['wajib'], $c['terkumpul'], $c['target'], $c['persen']], [1, 2, 25000, 50000, 50]);
q('DELETE FROM pembayaran WHERE id = ?', [$ids[0]]);
cek('batal bayar mengeluarkan uang dari kas', saldo($k), 125000);
cek('batal bayar mengembalikan tunggakan', array_column(daftarTunggakan(1), 'total', 'nama')['Budi & <Ani>'], 85000);

q("INSERT INTO kas (komunitas_id, tanggal, jenis, kategori, keterangan, nominal, dicatat_oleh, dibuat) VALUES (1,?,'keluar','Perbaikan','Lampu & kabel <3>',30000,'Uji',?)", [$b(-1), sekarang()]);
$d = dataLaporan($k, $ini, $ini, true);
cek('laporan: awal, masuk, keluar, akhir', [$d['awal'], $d['total_masuk'], $d['total_keluar'], $d['akhir']], [70000, 25000, 0, 95000]);
$d = dataLaporan($k, $b(-1), $ini, true);
cek('PDF', substr(laporanPdf($d), 0, 5), '%PDF-');
file_put_contents("$f.docx", laporanWord($d));
$zip = new ZipArchive();
$zip->open("$f.docx");
$xml = new DOMDocument();
cek('Word berisi XML sah', @$xml->loadXML($zip->getFromName('word/document.xml')), true);
cek('Word memuat karakter khusus', str_contains($xml->textContent, 'Lampu & kabel <3>'), true);
$zip->close();
cek('HTML diamankan', str_contains(laporanHtml($d), '<Ani>'), false);

foreach (['081234567890' => '6281234567890', '81234567890' => '6281234567890', '+62 812-3456-7890' => '6281234567890', '123' => '', '' => ''] as $a => $z) {
    cek("nomor WA $a", rapikanWa($a), $z);
}
foreach (['25.000' => 25000, 'Rp 25000' => 25000, '-5' => 0, '1e9' => 0, '99999999999' => 0] as $a => $z) {
    cek("rupiah $a", bacaRupiah((string) $a), $z);
}
cek('tanggal mustahil', bacaTanggal('2026-02-30'), null);
$w = daftarTunggakan(1)[0];
$p = pesanTagihan($k, $w);
cek('pesan WA terisi penuh', preg_match('/\{\w+\}/', $p) === 0 && str_contains($p, 'Rp85.000') && str_contains($p, $w['token']), true);

q('INSERT INTO langganan_bayar (user_id, order_id, paket, hari, jumlah, dibuat) VALUES (1,?,?,365,150000,?)', ['KW-1', 'tahunan', sekarang()]);
$pesanan = baris("SELECT * FROM langganan_bayar WHERE order_id = 'KW-1'");
$lunas = ['order_id' => 'KW-1', 'status_code' => '200', 'gross_amount' => '150000.00', 'transaction_status' => 'settlement', 'payment_type' => 'qris'];
cek('nominal kurang tidak diterima', terapkanStatus($pesanan, ['gross_amount' => '1.00'] + $lunas), 'UNPAID');
cek('lunas', terapkanStatus($pesanan, $lunas), 'PAID');
$harap = date('Y-m-d H:i:s', strtotime("$besok +365 days"));
cek('Pro disambung setelah masa coba', nilai('SELECT pro_sampai FROM users WHERE id = 1'), $harap);
terapkanStatus($pesanan, $lunas); // notifikasi berulang dengan data lama
cek('notifikasi berulang tidak menambah masa', nilai('SELECT pro_sampai FROM users WHERE id = 1'), $harap);
cek('expire setelah lunas diabaikan', terapkanStatus($pesanan, ['transaction_status' => 'expire'] + $lunas), 'PAID');
cek('tanda tangan benar', tandaTanganSah($lunas + ['signature_key' => hash('sha512', 'KW-1200150000.00kunci-uji')]), true);
cek('tanda tangan palsu', tandaTanganSah($lunas + ['signature_key' => 'x']), false);

$id = daftarAkun('Pak Budi', ' Budi.RT3 ', 'rahasia-uji', 'rahasia-uji');
cek('masuk, huruf besar username diabaikan', periksaMasuk('BUDI.rt3', 'rahasia-uji'), $id);
cek('password tidak disimpan apa adanya', str_contains(nilai('SELECT password_hash FROM users WHERE id = ?', [$id]), 'rahasia'), false);
cek('username ganda ditolak', ditolak(fn() => daftarAkun('X', 'budi.rt3', 'rahasia-uji', 'rahasia-uji')), true);
cek('username berupa email ditolak', ditolak(fn() => daftarAkun('X', 'u1@contoh.test', 'rahasia-uji', 'rahasia-uji')), true);
cek('password pendek ditolak', ditolak(fn() => daftarAkun('X', 'pendek', '1234567', '1234567')), true);
cek('password beda ditolak', ditolak(fn() => daftarAkun('X', 'beda', 'rahasia-uji', 'rahasia-lain')), true);
cek('username tak dikenal ditolak', ditolak(fn() => periksaMasuk('tidakada', 'rahasia-uji')), true);
$akun = fn() => baris('SELECT * FROM users WHERE id = ?', [$id]);
cek('akun baru tidak melihat kas orang lain', count(daftarKomunitas($akun())), 0);
q('INSERT INTO pengurus (komunitas_id, email, dibuat) VALUES (1,?,?)', ['budi.rt3', sekarang()]);
cek('pengurus lewat username', array_column(daftarKomunitas($akun()), 'id'), [1]);
for ($i = 0; $i < BATAS_GAGAL_MASUK; $i++) {
    cek('password salah ditolak', ditolak(fn() => periksaMasuk('budi.rt3', 'salah')), true);
}
cek('terkunci setelah berkali-kali salah', ditolak(fn() => periksaMasuk('budi.rt3', 'rahasia-uji')), true);
q('UPDATE users SET kunci_sampai = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 1), $id]);
cek('bisa masuk setelah kunci habis', periksaMasuk('budi.rt3', 'rahasia-uji'), $id);

cek('ganti: password lama salah ditolak', ditolak(fn() => gantiPassword($akun(), 'salah', 'sandi-baru-1', 'sandi-baru-1')), true);
$sidik = sidikSandi($akun());
gantiPassword($akun(), 'rahasia-uji', 'sandi-baru-1', 'sandi-baru-1');
cek('ganti: password baru berlaku', periksaMasuk('budi.rt3', 'sandi-baru-1'), $id);
cek('ganti: password lama mati', ditolak(fn() => periksaMasuk('budi.rt3', 'rahasia-uji')), true);
cek('ganti: sesi lama tidak berlaku', sidikSandi($akun()) === $sidik, false);
q('UPDATE users SET kunci_sampai = ? WHERE id = ?', [$besok, $id]);
cek('reset: password sementara berlaku dan kunci dibuka', periksaMasuk('budi.rt3', resetPassword($id)), $id);
cek('reset: akun Google tidak diberi password', resetPassword(1), null);

$pengguna = (int) nilai('SELECT COUNT(*) FROM users');
$demo = buatAkunDemo();
$ud = baris('SELECT * FROM users WHERE id = ?', [$demo]);
$kd = daftarKomunitas($ud);
cek('demo: hanya melihat kas contohnya sendiri', array_column($kd, 'pemilik_id'), [$demo]);
cek('demo: ditandai demo, akun biasa tidak', [akunDemo($ud), akunDemo($akun())], [true, false]);
cek('demo: ada tunggakan contoh', count(daftarTunggakan((int) $kd[0]['id'])), 5);
cek('demo: saldo', saldo($kd[0]), 1500000 + 52 * 40000 - 750000);
$demo2 = buatAkunDemo();
cek('demo: tiap pengunjung terpisah', $demo2 === $demo, false);
q('UPDATE users SET dibuat = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - JAM_DEMO * 3600 - 60), $demo]);
hapusDemoLama();
cek('demo: yang lama terhapus beserta kasnya', [nilai('SELECT COUNT(*) FROM users WHERE id = ?', [$demo]), nilai('SELECT COUNT(*) FROM kas WHERE komunitas_id = ?', [$kd[0]['id']])], [0, 0]);
cek('demo: akun lain tidak ikut terhapus', (int) nilai('SELECT COUNT(*) FROM users'), $pengguna + 1);

@unlink("$f.docx");
echo $gagal ? "$gagal dari $n uji gagal\n" : "Semua $n uji lulus\n";
exit($gagal ? 1 : 0);
