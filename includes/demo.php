<?php
// Akun demo: setiap pengunjung mendapat kas contoh sendiri, yang dihapus setelah JAM_DEMO.
declare(strict_types=1);

const MAKS_DEMO = 200;

function hapusDemoLama(): void
{
    q("DELETE FROM users WHERE google_id LIKE 'demo-%' AND dibuat < ?", [date('Y-m-d H:i:s', time() - JAM_DEMO * 3600)]);
}

/** Membuat akun demo beserta isinya dan mengembalikan id-nya; DomainException bila demo sedang penuh. */
function buatAkunDemo(): int
{
    hapusDemoLama();
    if ((int) nilai("SELECT COUNT(*) FROM users WHERE google_id LIKE 'demo-%'") >= MAKS_DEMO) {
        throw new DomainException('Demo sedang ramai. Coba lagi nanti, atau daftar akun gratis.');
    }
    $ini = date('Y-m-01');
    $awal = geserBulan($ini, -5);
    [$uid, $kid, $warga, $iuran] = transaksi(function () use ($awal) {
        // Tanpa username dan password, jadi akun ini hanya bisa dibuka dari sesi yang membuatnya.
        q('INSERT INTO users (google_id, email, nama, trial_sampai, dibuat) VALUES (?,?,?,?,?)',
            ['demo-' . token(), '', 'Bendahara Demo', date('Y-m-d H:i:s', time() + (JAM_DEMO + 1) * 3600), sekarang()]);
        $uid = (int) db()->lastInsertId();
        q('INSERT INTO komunitas (pemilik_id, nama, alamat, bendahara, info_bayar, saldo_awal, token, dibuat) VALUES (?,?,?,?,?,?,?,?)',
            [$uid, 'RT 03 Contoh', 'Data contoh, bukan warga sungguhan', 'Bendahara Demo', 'Tunai ke rumah bendahara', 1500000, token(), sekarang()]);
        $kid = (int) db()->lastInsertId();
        $warga = $iuran = [];
        // Nomor WA sengaja kosong: nomor karangan bisa saja milik orang sungguhan.
        foreach (['Budi', 'Siti', 'Joko', 'Rina', 'Agus', 'Dewi', 'Hendra', 'Wati', 'Yanto', 'Maya'] as $i => $nama) {
            q('INSERT INTO warga (komunitas_id, nama, nomor_rumah, token, dibuat) VALUES (?,?,?,?,?)', [$kid, $nama, 'A-' . ($i + 1), token(), sekarang()]);
            $warga[] = (int) db()->lastInsertId();
        }
        foreach (['Keamanan' => 25000, 'Kebersihan' => 15000] as $nama => $nominal) {
            q('INSERT INTO iuran (komunitas_id, nama, mulai_bulan, dibuat) VALUES (?,?,?,?)', [$kid, $nama, $awal, sekarang()]);
            $iuran[] = $id = (int) db()->lastInsertId();
            q('INSERT INTO iuran_tarif (iuran_id, berlaku_dari, nominal) VALUES (?,?,?)', [$id, $awal, $nominal]);
        }
        return [$uid, $kid, $warga, $iuran];
    });
    $k = ['id' => $kid];
    $lunas = [6, 5, 3, 6, 6, 5, 6, 4, 5, 6]; // jumlah bulan yang sudah dibayar tiap warga
    for ($n = 0; $n < 6; $n++) {
        $bulan = geserBulan($awal, $n);
        $pilihan = [];
        foreach ($warga as $i => $w) {
            foreach ($n < $lunas[$i] ? $iuran : [] as $id) {
                $pilihan[] = "$w:$id:" . substr($bulan, 0, 7);
            }
        }
        catatPembayaran($k, $pilihan, min(substr($bulan, 0, 8) . '05', date('Y-m-d')), METODE[$n % count(METODE)], 'Bendahara Demo');
    }
    foreach ([[-4, 'Keamanan', 'Honor petugas ronda', 200000], [-3, 'Perbaikan', 'Ganti lampu jalan', 175000],
        [-2, 'Kebersihan', 'Angkut sampah', 150000], [-1, 'Kegiatan', 'Konsumsi kerja bakti', 225000]] as [$geser, $kategori, $ket, $nominal]) {
        q("INSERT INTO kas (komunitas_id, tanggal, jenis, kategori, keterangan, nominal, dicatat_oleh, dibuat) VALUES (?,?,'keluar',?,?,?,?,?)",
            [$kid, substr(geserBulan($ini, $geser), 0, 8) . '12', $kategori, $ket, $nominal, 'Bendahara Demo', sekarang()]);
    }
    return $uid;
}
