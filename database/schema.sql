-- KasWarga: skema MySQL / MariaDB. Impor sekali lewat phpMyAdmin.
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    google_id VARCHAR(64) NULL UNIQUE,
    username VARCHAR(30) NULL UNIQUE,
    password_hash VARCHAR(255) NULL,
    gagal_masuk INT UNSIGNED NOT NULL DEFAULT 0,
    kunci_sampai DATETIME NULL,
    email VARCHAR(190) NOT NULL,
    nama VARCHAR(150) NOT NULL,
    avatar VARCHAR(500) NULL,
    is_admin TINYINT NOT NULL DEFAULT 0,
    trial_sampai DATETIME NOT NULL,
    pro_sampai DATETIME NULL,
    dibuat DATETIME NOT NULL,
    INDEX (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE komunitas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pemilik_id INT UNSIGNED NOT NULL UNIQUE,
    nama VARCHAR(150) NOT NULL,
    alamat VARCHAR(255) NULL,
    bendahara VARCHAR(150) NULL,
    info_bayar VARCHAR(500) NULL,
    pesan_wa TEXT NULL,
    saldo_awal BIGINT NOT NULL DEFAULT 0,
    token VARCHAR(40) NOT NULL UNIQUE,
    publik TINYINT NOT NULL DEFAULT 1,
    dibuat DATETIME NOT NULL,
    FOREIGN KEY (pemilik_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengurus (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    komunitas_id INT UNSIGNED NOT NULL,
    email VARCHAR(190) NOT NULL,
    dibuat DATETIME NOT NULL,
    UNIQUE (komunitas_id, email),
    INDEX (email),
    FOREIGN KEY (komunitas_id) REFERENCES komunitas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE warga (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    komunitas_id INT UNSIGNED NOT NULL,
    nama VARCHAR(150) NOT NULL,
    nomor_rumah VARCHAR(50) NOT NULL DEFAULT '',
    no_wa VARCHAR(20) NOT NULL DEFAULT '',
    mulai_bulan DATE NULL,
    selesai_bulan DATE NULL,
    token VARCHAR(40) NOT NULL UNIQUE,
    dibuat DATETIME NOT NULL,
    FOREIGN KEY (komunitas_id) REFERENCES komunitas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE iuran (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    komunitas_id INT UNSIGNED NOT NULL,
    nama VARCHAR(100) NOT NULL,
    mulai_bulan DATE NOT NULL,
    selesai_bulan DATE NULL,
    dibuat DATETIME NOT NULL,
    FOREIGN KEY (komunitas_id) REFERENCES komunitas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Nominal disimpan per tanggal berlaku, supaya kenaikan iuran tidak mengubah tunggakan lama.
CREATE TABLE iuran_tarif (
    iuran_id INT UNSIGNED NOT NULL,
    berlaku_dari DATE NOT NULL,
    nominal INT UNSIGNED NOT NULL,
    PRIMARY KEY (iuran_id, berlaku_dari),
    FOREIGN KEY (iuran_id) REFERENCES iuran(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE iuran_bebas (
    iuran_id INT UNSIGNED NOT NULL,
    warga_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (iuran_id, warga_id),
    FOREIGN KEY (iuran_id) REFERENCES iuran(id) ON DELETE CASCADE,
    FOREIGN KEY (warga_id) REFERENCES warga(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pembayaran (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    komunitas_id INT UNSIGNED NOT NULL,
    warga_id INT UNSIGNED NOT NULL,
    tanggal DATE NOT NULL,
    total BIGINT NOT NULL,
    metode VARCHAR(20) NOT NULL,
    dicatat_oleh VARCHAR(150) NOT NULL,
    dibuat DATETIME NOT NULL,
    FOREIGN KEY (komunitas_id) REFERENCES komunitas(id) ON DELETE CASCADE,
    FOREIGN KEY (warga_id) REFERENCES warga(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pembayaran_item (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pembayaran_id INT UNSIGNED NOT NULL,
    iuran_id INT UNSIGNED NOT NULL,
    warga_id INT UNSIGNED NOT NULL,
    bulan DATE NOT NULL,
    nominal INT UNSIGNED NOT NULL,
    UNIQUE (iuran_id, warga_id, bulan),
    FOREIGN KEY (pembayaran_id) REFERENCES pembayaran(id) ON DELETE CASCADE,
    FOREIGN KEY (iuran_id) REFERENCES iuran(id) ON DELETE CASCADE,
    FOREIGN KEY (warga_id) REFERENCES warga(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    komunitas_id INT UNSIGNED NOT NULL,
    pembayaran_id INT UNSIGNED NULL UNIQUE,
    tanggal DATE NOT NULL,
    jenis VARCHAR(10) NOT NULL,
    kategori VARCHAR(60) NOT NULL,
    keterangan VARCHAR(255) NOT NULL,
    nominal BIGINT NOT NULL,
    dicatat_oleh VARCHAR(150) NOT NULL,
    dibuat DATETIME NOT NULL,
    INDEX (komunitas_id, tanggal),
    FOREIGN KEY (komunitas_id) REFERENCES komunitas(id) ON DELETE CASCADE,
    FOREIGN KEY (pembayaran_id) REFERENCES pembayaran(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE langganan_bayar (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    order_id VARCHAR(60) NOT NULL UNIQUE,
    paket VARCHAR(20) NOT NULL,
    hari INT NOT NULL,
    jumlah INT UNSIGNED NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'UNPAID',
    metode VARCHAR(40) NULL,
    checkout_url VARCHAR(500) NULL,
    dibayar DATETIME NULL,
    dibuat DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
