<?php
declare(strict_types=1);

/** Isi laporan dalam HTML, dipakai halaman laporan dan PDF. */
function laporanHtml(array $d): string
{
    $baris = fn(string $a, int $n, string $tag = 'td') => "<tr><$tag>" . h($a) . "</$tag><$tag class=\"kanan\">" . rp($n) . "</$tag></tr>";
    $o = '<h1>Laporan Kas ' . h($d['k']['nama']) . '</h1><p>Periode ' . h($d['periode']) . ($d['k']['alamat'] ? '<br>' . h($d['k']['alamat']) : '') . '</p>';
    $o .= '<h2>Ringkasan</h2><table>' . $baris('Saldo awal', $d['awal'], 'th');
    foreach (['masuk' => 'Pemasukan', 'keluar' => 'Pengeluaran'] as $j => $nama) {
        foreach ($d[$j] as $kat => $n) {
            $o .= $baris("$nama: $kat", $n);
        }
        $o .= $baris("Total $nama", $d["total_$j"], 'th');
    }
    $o .= $baris('Saldo akhir', $d['akhir'], 'th') . '</table>';
    $o .= '<h2>Rincian kas</h2><table><thead><tr><th>Tanggal</th><th>Keterangan</th><th class="kanan">Masuk</th><th class="kanan">Keluar</th></tr></thead><tbody>';
    foreach ($d['rows'] as $r) {
        $m = $r['jenis'] === 'masuk';
        $o .= '<tr><td>' . date('d/m/Y', strtotime($r['tanggal'])) . '</td><td>' . h($r['keterangan']) . '</td><td class="kanan">' . ($m ? rp($r['nominal']) : '') . '</td><td class="kanan">' . ($m ? '' : rp($r['nominal'])) . '</td></tr>';
    }
    $o .= ($d['rows'] ? '' : '<tr><td colspan="4">Tidak ada catatan pada periode ini.</td></tr>') . '</tbody></table>';
    if ($d['tunggakan'] !== null) {
        $o .= '<h2>Tunggakan per ' . tgl(date('Y-m-d')) . '</h2><table><thead><tr><th>Rumah</th><th>Nama</th><th>Rincian</th><th class="kanan">Jumlah</th></tr></thead><tbody>';
        foreach ($d['tunggakan'] as $w) {
            $o .= '<tr><td>' . h($w['nomor_rumah']) . '</td><td>' . h($w['nama']) . '</td><td>' . h(ringkasItem($w['item'])) . '</td><td class="kanan">' . rp($w['total']) . '</td></tr>';
        }
        $o .= ($d['tunggakan'] ? '' : '<tr><td colspan="4">Tidak ada tunggakan.</td></tr>') . '</tbody></table>';
    }
    return $o . '<p class="ttd">' . tgl(date('Y-m-d')) . '<br>Bendahara<br><br><br><br>' . h($d['k']['bendahara'] ?: '........................') . '</p>';
}

function laporanPdf(array $d): string
{
    $pdf = new Dompdf\Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
    $pdf->loadHtml('<meta charset="utf-8"><style>@page{margin:18mm}body{font-size:10px}h1{font-size:17px;margin:0}h2{font-size:12px;margin:16px 0 5px}table{width:100%;border-collapse:collapse}td,th{border-bottom:1px solid #bbb;padding:4px;text-align:left;vertical-align:top}.kanan{text-align:right;white-space:nowrap}.ttd{margin:28px 0 0 65%;page-break-inside:avoid}</style>' . laporanHtml($d), 'UTF-8');
    $pdf->setPaper('A4');
    $pdf->render();
    return $pdf->output();
}

function laporanWord(array $d): string
{
    PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true); // tanpa ini, nama berisi "&" merusak berkas
    $word = new PhpOffice\PhpWord\PhpWord();
    $word->setDefaultFontName('Calibri');
    $s = $word->addSection();
    $tebal = ['bold' => true];
    $kanan = ['alignment' => 'right'];
    $tabel = function (array $lebar, array $rows, array $barisTebal = [0]) use ($s, $tebal, $kanan) {
        $t = $s->addTable(['borderSize' => 4, 'borderColor' => 'AAAAAA', 'cellMargin' => 70]);
        foreach ($rows as $n => $r) {
            $t->addRow(null, ['cantSplit' => true]);
            foreach ($r as $i => $isi) {
                $t->addCell(abs($lebar[$i]))->addText((string) $isi, in_array($n, $barisTebal, true) ? $tebal : null, ($lebar[$i] < 0 ? $kanan : []) + ['spaceAfter' => 0]);
            }
        }
    };
    $judul = fn($x) => $s->addText($x, ['bold' => true, 'size' => 13], ['spaceBefore' => 240, 'spaceAfter' => 80, 'keepNext' => true]);
    $s->addText('Laporan Kas ' . $d['k']['nama'], ['bold' => true, 'size' => 17], ['spaceAfter' => 0]);
    $s->addText('Periode ' . $d['periode']);
    if ($d['k']['alamat']) {
        $s->addText($d['k']['alamat']);
    }
    $judul('Ringkasan');
    $rows = [['Saldo awal', rp($d['awal'])]];
    $b = [0];
    foreach (['masuk' => 'Pemasukan', 'keluar' => 'Pengeluaran'] as $j => $nama) {
        foreach ($d[$j] as $kat => $n) {
            $rows[] = ["$nama: $kat", rp($n)];
        }
        $b[] = count($rows);
        $rows[] = ["Total $nama", rp($d["total_$j"])];
    }
    $b[] = count($rows);
    $rows[] = ['Saldo akhir', rp($d['akhir'])];
    $tabel([6400, -2600], $rows, $b);
    $judul('Rincian kas');
    $rows = [['Tanggal', 'Keterangan', 'Masuk', 'Keluar']];
    foreach ($d['rows'] as $r) {
        $m = $r['jenis'] === 'masuk';
        $rows[] = [date('d/m/Y', strtotime($r['tanggal'])), $r['keterangan'], $m ? rp($r['nominal']) : '', $m ? '' : rp($r['nominal'])];
    }
    $tabel([1400, 4400, -1600, -1600], $rows);
    if ($d['tunggakan'] !== null) {
        $judul('Tunggakan per ' . tgl(date('Y-m-d')));
        $rows = [['Rumah', 'Nama', 'Rincian', 'Jumlah']];
        foreach ($d['tunggakan'] as $w) {
            $rows[] = [$w['nomor_rumah'], $w['nama'], ringkasItem($w['item']), rp($w['total'])];
        }
        $tabel([1100, 2400, 3900, -1600], $rows);
    }
    foreach ([tgl(date('Y-m-d')), 'Bendahara', '', '', $d['k']['bendahara'] ?: '........................'] as $n => $x) {
        $s->addText($x, null, ['indentation' => ['left' => 6000], 'spaceAfter' => 0, 'spaceBefore' => $n ? 0 : 400, 'keepNext' => $n < 4]);
    }
    $f = tempnam(sys_get_temp_dir(), 'kw');
    PhpOffice\PhpWord\IOFactory::createWriter($word, 'Word2007')->save($f);
    $isi = file_get_contents($f);
    unlink($f);
    return $isi;
}
