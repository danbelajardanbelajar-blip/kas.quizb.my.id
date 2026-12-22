<?php
// Akun dengan username dan password. Login Google ada di login.php.
declare(strict_types=1);

const BATAS_GAGAL_MASUK = 5;
const MENIT_KUNCI_MASUK = 5;

function rapikanUsername(string $s): string { return strtolower(trim($s)); }

function hashPasswordBaru(string $password, string $ulang): string
{
    // bcrypt hanya membaca 72 byte pertama.
    if (mb_strlen($password) < 8 || strlen($password) > 72) {
        throw new DomainException('Password harus 8 sampai 72 karakter.');
    }
    if ($password !== $ulang) {
        throw new DomainException('Kedua password tidak sama.');
    }
    return password_hash($password, PASSWORD_BCRYPT);
}

/** Membuat akun dan mengembalikan id-nya; DomainException bila isian tidak sah. */
function daftarAkun(string $nama, string $username, string $password, string $ulang): int
{
    $username = rapikanUsername($username);
    if ($nama === '') {
        throw new DomainException('Nama harus diisi.');
    }
    // Tanpa "@", jadi username tidak pernah bisa menyamar sebagai email pengurus.
    if (!preg_match('/^[a-z0-9][a-z0-9._]{2,29}$/D', $username)) {
        throw new DomainException('Username harus 3 sampai 30 karakter: huruf, angka, titik, atau garis bawah.');
    }
    $hash = hashPasswordBaru($password, $ulang);
    try {
        q('INSERT INTO users (username, password_hash, email, nama, trial_sampai, dibuat) VALUES (?,?,?,?,?,?)',
            [$username, $hash, '', $nama, date('Y-m-d H:i:s', strtotime('+' . HARI_TRIAL . ' days')), sekarang()]);
    } catch (PDOException $e) {
        if ((string) $e->getCode() === '23000') {
            throw new DomainException('Username itu sudah dipakai. Pilih yang lain.');
        }
        throw $e;
    }
    return (int) db()->lastInsertId();
}

/** Mengembalikan id pengguna; DomainException bila gagal atau terkunci sementara. */
function periksaMasuk(string $username, string $password): int
{
    $salah = 'Username atau password salah.';
    $u = baris('SELECT * FROM users WHERE username = ?', [rapikanUsername($username)]);
    if (!$u || $u['password_hash'] === null) {
        password_hash($password, PASSWORD_BCRYPT); // samakan waktu jawab dengan username yang ada
        throw new DomainException($salah);
    }
    if (($u['kunci_sampai'] ?? '') > sekarang()) {
        throw new DomainException('Terlalu banyak percobaan. Coba lagi dalam ' . MENIT_KUNCI_MASUK . ' menit.');
    }
    if (!password_verify($password, $u['password_hash'])) {
        q('UPDATE users SET gagal_masuk = gagal_masuk + 1 WHERE id = ?', [$u['id']]);
        if ((int) nilai('SELECT gagal_masuk FROM users WHERE id = ?', [$u['id']]) >= BATAS_GAGAL_MASUK) {
            q('UPDATE users SET gagal_masuk = 0, kunci_sampai = ? WHERE id = ?',
                [date('Y-m-d H:i:s', time() + MENIT_KUNCI_MASUK * 60), $u['id']]);
        }
        throw new DomainException($salah);
    }
    q('UPDATE users SET gagal_masuk = 0, kunci_sampai = NULL WHERE id = ?', [$u['id']]);
    if (env('ADMIN_USERNAME') !== '' && $u['username'] === rapikanUsername(env('ADMIN_USERNAME'))) {
        q('UPDATE users SET is_admin = 1 WHERE id = ?', [$u['id']]);
    }
    return (int) $u['id'];
}

function gantiPassword(array $u, string $lama, string $baru, string $ulang): void
{
    $hash = hashPasswordBaru($baru, $ulang);
    try {
        periksaMasuk($u['username'], $lama); // ikut aturan kunci sementara
    } catch (DomainException $e) {
        throw new DomainException(str_starts_with($e->getMessage(), 'Username') ? 'Password sekarang salah.' : $e->getMessage());
    }
    q('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $u['id']]);
}

/** Memasang password sementara dan mengembalikannya; null bila akun itu tidak memakai password. */
function resetPassword(int $id): ?string
{
    if (!nilai('SELECT 1 FROM users WHERE id = ? AND username IS NOT NULL', [$id])) {
        return null;
    }
    $baru = bin2hex(random_bytes(6));
    q('UPDATE users SET password_hash = ?, gagal_masuk = 0, kunci_sampai = NULL WHERE id = ?', [password_hash($baru, PASSWORD_BCRYPT), $id]);
    return $baru;
}

function mulaiSesi(int $uid): never
{
    session_regenerate_id(true);
    $_SESSION = ['uid' => $uid, 'sandi' => sidikSandi(baris('SELECT * FROM users WHERE id = ?', [$uid]))];
    ke('dashboard.php');
}
