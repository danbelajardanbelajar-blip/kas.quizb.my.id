<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
kepala('Kebijakan privasi', '', true);
?>
<article class="kartu"><h1>Kebijakan privasi</h1>
<h2>Data yang disimpan</h2><p>Saat mendaftar: nama, username, dan password dalam bentuk teracak (hash). Bila masuk dengan Google: nama, email, dan alamat foto profil. Dari pengurus: nama warga, nomor rumah, nomor WA, serta catatan iuran dan kas.</p>
<h2>Siapa yang bisa melihat</h2><ul><li>Data kas dan warga dilihat pemilik akun dan pengurus yang diberi akses.</li><li>Link transparansi menampilkan saldo dan arus kas, tanpa nama pembayar iuran. Keterangan kas yang ditulis pengurus ikut tampil.</li><li>Link pribadi menampilkan tagihan dan riwayat satu warga kepada siapa pun yang memegang link itu.</li></ul>
<h2>Pihak lain</h2><p>Login dengan Google diproses Google. Pembayaran langganan diproses Midtrans, yang menerima nama pemilik akun, serta emailnya bila ada. Pengingat WhatsApp dikirim dari WhatsApp pengurus sendiri.</p>
<h2>Menghapus data</h2><p>Pemilik akun bisa meminta seluruh datanya dihapus lewat kontak di halaman depan. Warga bisa meminta pengurusnya memperbaiki atau menghapus datanya.</p></article>
<?php kaki();
