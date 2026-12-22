<?php
// Perhitungan iuran: siapa wajib bayar, berapa, dan apa yang belum.
declare(strict_types=1);

function geserBulan(string $b, int $n): string { return date('Y-m-01', strtotime("$b $n months")); }

/** Iuran beserta riwayat tarif dan warga yang dibebaskan, berindeks id. */
function daftarIuran(int $kid): array
{
    $hasil = [];
    foreach (semua('SELECT * FROM iuran WHERE komunitas_id = ? ORDER BY nama, id', [$kid]) as $i) {
        $hasil[$i['id']] = $i + ['tarif' => [], 'bebas' => []];
    }
    foreach (semua('SELECT t.* FROM iuran_tarif t JOIN iuran i ON i.id = t.iuran_id WHERE i.komunitas_id = ? ORDER BY t.berlaku_dari', [$kid]) as $t) {
        $hasil[$t['iuran_id']]['tarif'][$t['berlaku_dari']] = (int) $t['nominal'];
    }
    foreach (semua('SELECT b.* FROM iuran_bebas b JOIN iuran i ON i.id = b.iuran_id WHERE i.komunitas_id = ?', [$kid]) as $b) {
        $hasil[$b['iuran_id']]['bebas'][$b['warga_id']] = true;
    }
    return $hasil;
}

function tarif(array $iuran, string $bulan): int
{
    $n = reset($iuran['tarif']) ?: 0;
    foreach ($iuran['tarif'] as $dari => $nominal) {
        if ($dari <= $bulan) {
            $n = $nominal;
        }
    }
    return $n;
}

function wajibBayar(array $iuran, array $w, string $bulan): bool
{
    return !isset($iuran['bebas'][$w['id']])
        && $bulan >= max($iuran['mulai_bulan'], $w['mulai_bulan'] ?? '')
        && (!$iuran['selesai_bulan'] || $bulan <= $iuran['selesai_bulan'])
        && (!$w['selesai_bulan'] || $bulan <= $w['selesai_bulan']);
}

/** "warga:iuran:YYYY-MM-01" => pembayaran_id */
function petaLunas(int $kid, ?int $wargaId = null): array
{
    $peta = [];
    $sql = 'SELECT i.warga_id, i.iuran_id, i.bulan, i.pembayaran_id FROM pembayaran_item i
        JOIN pembayaran p ON p.id = i.pembayaran_id WHERE p.komunitas_id = ?';
    foreach (semua($sql . ($wargaId ? ' AND i.warga_id = ?' : ''), $wargaId ? [$kid, $wargaId] : [$kid]) as $r) {
        $peta["{$r['warga_id']}:{$r['iuran_id']}:{$r['bulan']}"] = (int) $r['pembayaran_id'];
    }
    return $peta;
}

/** Bulan yang belum dibayar satu warga, sampai dengan $sampai. */
function belumBayar(array $w, array $iuran, array $lunas, string $sampai): array
{
    $hasil = [];
    foreach ($iuran as $i) {
        for ($b = max($i['mulai_bulan'], $w['mulai_bulan'] ?? ''); $b <= $sampai; $b = geserBulan($b, 1)) {
            if (wajibBayar($i, $w, $b) && !isset($lunas["{$w['id']}:{$i['id']}:$b"])) {
                $hasil[] = ['iuran_id' => $i['id'], 'nama' => $i['nama'], 'bulan' => $b, 'nominal' => tarif($i, $b)];
            }
        }
    }
    usort($hasil, fn($a, $b) => [$a['bulan'], $a['nama']] <=> [$b['bulan'], $b['nama']]);
    return $hasil;
}

function semuaWarga(int $kid): array
{
    $w = semua('SELECT * FROM warga WHERE komunitas_id = ?', [$kid]);
    usort($w, fn($a, $b) => strnatcasecmp($a['nomor_rumah'], $b['nomor_rumah']) ?: strcasecmp($a['nama'], $b['nama']));
    return $w;
}

/** Warga yang menunggak, dari yang terbesar. */
function daftarTunggakan(int $kid): array
{
    $iuran = daftarIuran($kid);
    $lunas = petaLunas($kid);
    $hasil = [];
    foreach (semuaWarga($kid) as $w) {
        if ($item = belumBayar($w, $iuran, $lunas, date('Y-m-01'))) {
            $hasil[] = $w + ['item' => $item, 'total' => array_sum(array_column($item, 'nominal'))];
        }
    }
    usort($hasil, fn($a, $b) => $b['total'] <=> $a['total']);
    return $hasil;
}

/** Capaian satu bulan: warga lunas / wajib, dan rupiah terkumpul / target. */
function capaian(int $kid, string $bulan): array
{
    $c = ['lunas' => 0, 'wajib' => 0, 'terkumpul' => 0, 'target' => 0];
    $iuran = daftarIuran($kid);
    $bayar = [];
    foreach (semua('SELECT i.* FROM pembayaran_item i JOIN pembayaran p ON p.id = i.pembayaran_id WHERE p.komunitas_id = ? AND i.bulan = ?', [$kid, $bulan]) as $r) {
        $bayar["{$r['warga_id']}:{$r['iuran_id']}"] = (int) $r['nominal'];
    }
    foreach (semua('SELECT * FROM warga WHERE komunitas_id = ?', [$kid]) as $w) {
        $ada = false;
        $beres = true;
        foreach ($iuran as $i) {
            if (!wajibBayar($i, $w, $bulan)) {
                continue;
            }
            $ada = true;
            $n = $bayar["{$w['id']}:{$i['id']}"] ?? null;
            $c['target'] += $n ?? tarif($i, $bulan);
            $c['terkumpul'] += $n ?? 0;
            $beres = $beres && $n !== null;
        }
        $c['wajib'] += (int) $ada;
        $c['lunas'] += (int) ($ada && $beres);
    }
    $c['persen'] = $c['wajib'] ? (int) floor($c['lunas'] * 100 / $c['wajib']) : 0;
    return $c;
}

/** "Keamanan (Jan 2026, Feb 2026)" */
function ringkasItem(array $item): string
{
    $per = [];
    foreach ($item as $i) {
        $per[$i['nama']][] = namaBulan($i['bulan'], true);
    }
    return implode('; ', array_map(fn($n, $b) => $n . ' (' . implode(', ', $b) . ')', array_keys($per), $per));
}

/**
 * Mencatat pembayaran. $pilihan berisi "warga:iuran:YYYY-MM". Satu warga menjadi satu
 * pembayaran dan satu baris kas. Nominal selalu dihitung server.
 */
function catatPembayaran(array $k, array $pilihan, string $tanggal, string $metode, string $oleh): array
{
    $kid = (int) $k['id'];
    $iuran = daftarIuran($kid);
    $lunas = petaLunas($kid);
    $warga = array_column(semua('SELECT * FROM warga WHERE komunitas_id = ?', [$kid]), null, 'id');
    $batas = geserBulan(date('Y-m-01'), 24);
    $per = [];
    foreach (array_unique($pilihan) as $p) {
        [$wid, $iid, $b] = array_pad(explode(':', (string) $p), 3, '');
        $b = bacaBulan($b);
        if (!$b || $b > $batas || !isset($warga[$wid], $iuran[$iid]) || !wajibBayar($iuran[$iid], $warga[$wid], $b)) {
            throw new DomainException('Ada pilihan iuran yang tidak berlaku. Muat ulang halaman lalu coba lagi.');
        }
        if (isset($lunas["$wid:$iid:$b"])) {
            throw new DomainException("{$warga[$wid]['nama']} sudah tercatat membayar {$iuran[$iid]['nama']} " . namaBulan($b) . '.');
        }
        $per[$wid][] = ['iuran_id' => (int) $iid, 'nama' => $iuran[$iid]['nama'], 'bulan' => $b, 'nominal' => tarif($iuran[$iid], $b)];
    }
    if (!$per) {
        throw new DomainException('Pilih minimal satu bulan iuran.');
    }
    try {
        return transaksi(function () use ($per, $kid, $warga, $tanggal, $metode, $oleh) {
            $ids = [];
            foreach ($per as $wid => $item) {
                usort($item, fn($a, $b) => [$a['nama'], $a['bulan']] <=> [$b['nama'], $b['bulan']]);
                $total = array_sum(array_column($item, 'nominal'));
                q('INSERT INTO pembayaran (komunitas_id, warga_id, tanggal, total, metode, dicatat_oleh, dibuat) VALUES (?,?,?,?,?,?,?)',
                    [$kid, $wid, $tanggal, $total, $metode, $oleh, sekarang()]);
                $ids[] = $pid = (int) db()->lastInsertId();
                foreach ($item as $i) {
                    q('INSERT INTO pembayaran_item (pembayaran_id, iuran_id, warga_id, bulan, nominal) VALUES (?,?,?,?,?)',
                        [$pid, $i['iuran_id'], $wid, $i['bulan'], $i['nominal']]);
                }
                q("INSERT INTO kas (komunitas_id, pembayaran_id, tanggal, jenis, kategori, keterangan, nominal, dicatat_oleh, dibuat) VALUES (?,?,?,'masuk','Iuran warga',?,?,?,?)",
                    [$kid, $pid, $tanggal, mb_strimwidth($warga[$wid]['nama'] . ': ' . ringkasItem($item), 0, 250, '…'), $total, $oleh, sekarang()]);
            }
            return $ids;
        });
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // dua bendahara mencatat bulan yang sama bersamaan
            throw new DomainException('Pembayaran ini baru saja dicatat pengurus lain.');
        }
        throw $e;
    }
}

function saldo(array $k, ?string $sebelum = null): int
{
    $sql = "SELECT COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE -nominal END), 0) FROM kas WHERE komunitas_id = ?";
    return (int) $k['saldo_awal'] + (int) ($sebelum
        ? nilai($sql . ' AND tanggal < ?', [$k['id'], $sebelum])
        : nilai($sql, [$k['id']]));
}

function pesanTagihan(array $k, array $w): string
{
    $rincian = implode("\n", array_map(fn($i) => "- {$i['nama']} " . namaBulan($i['bulan']) . ': ' . rp($i['nominal']), array_slice($w['item'], 0, 12)));
    if (count($w['item']) > 12) {
        $rincian .= "\n- dan " . (count($w['item']) - 12) . ' tagihan lain';
    }
    $isi = strtr($k['pesan_wa'] ?: PESAN_WA_BAWAAN, [
        '{nama}' => $w['nama'], '{komunitas}' => $k['nama'], '{rincian}' => $rincian, '{total}' => rp($w['total']),
        '{info_bayar}' => $k['info_bayar'] ? 'Pembayaran: ' . $k['info_bayar'] : '', '{link}' => url('saya.php?t=' . $w['token']),
    ]);
    return trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', $isi)));
}

/** Data laporan untuk halaman, PDF, dan Word. */
function dataLaporan(array $k, string $dari, string $sampai, bool $denganTunggakan): array
{
    $akhir = date('Y-m-t', strtotime($sampai));
    $rows = semua('SELECT * FROM kas WHERE komunitas_id = ? AND tanggal BETWEEN ? AND ? ORDER BY tanggal, id', [$k['id'], $dari, $akhir]);
    $d = ['k' => $k, 'dari' => $dari, 'sampai' => $sampai, 'awal' => saldo($k, $dari), 'rows' => $rows,
        'masuk' => [], 'keluar' => [], 'tunggakan' => $denganTunggakan ? daftarTunggakan((int) $k['id']) : null];
    foreach ($rows as $r) {
        $d[$r['jenis']][$r['kategori']] = ($d[$r['jenis']][$r['kategori']] ?? 0) + (int) $r['nominal'];
    }
    $d['total_masuk'] = array_sum($d['masuk']);
    $d['total_keluar'] = array_sum($d['keluar']);
    $d['akhir'] = $d['awal'] + $d['total_masuk'] - $d['total_keluar'];
    $d['periode'] = $dari === $sampai ? namaBulan($dari) : namaBulan($dari) . ' – ' . namaBulan($sampai);
    return $d;
}
