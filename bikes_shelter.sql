
CREATE database bikes_shelter;

CREATE SCHEMA shelter;
SET search_path TO shelter, public;

-- 1. TABEL JENIS_SEPEDA
CREATE TABLE Jenis_Sepeda (
    ID_Jenis_Sepeda CHAR(6) PRIMARY KEY NOT NULL,
    Nama_Jenis_Sepeda VARCHAR(50) NOT NULL UNIQUE,
    Kontak_Jenis_Sepeda VARCHAR(15) NOT NULL
);

-- 2. TABEL SEPEDA
CREATE TABLE Sepeda (
    ID_Sepeda CHAR(6) PRIMARY KEY NOT NULL,
    ID_Jenis_Sepeda CHAR(6) NOT NULL,
    Tgl_Daftar_Sepeda DATE NOT NULL DEFAULT CURRENT_DATE,
    Status_Sepeda VARCHAR(20) NOT NULL DEFAULT 'Tersedia',

    CHECK (Status_Sepeda IN (
        'Tersedia',
        'Dipinjam',
        'Maintenance',
        'Rusak'
    )),

    FOREIGN KEY (ID_Jenis_Sepeda)
        REFERENCES Jenis_Sepeda(ID_Jenis_Sepeda)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 3. TABEL PEMINJAM
CREATE TABLE Peminjam (
    ID_Peminjam CHAR(6) PRIMARY KEY NOT NULL,
    KTM_Peminjam VARCHAR(15) NOT NULL UNIQUE,
    Nama_Peminjam VARCHAR(100) NOT NULL,
    Kontak_Peminjam VARCHAR(15) NOT NULL,

    CHECK (LENGTH(KTM_Peminjam) BETWEEN 9 AND 15),
    CHECK (LENGTH(TRIM(Nama_Peminjam)) >= 2)
);

-- 4. TABEL ANTREAN
CREATE TABLE Antrean (
    No_Antrean CHAR(6) PRIMARY KEY NOT NULL,
    ID_Jenis_Sepeda CHAR(6) NOT NULL,
    ID_Peminjam CHAR(6) NOT NULL,
    Tgl_Daftar_Antrean DATE NOT NULL DEFAULT CURRENT_DATE,
    Status_Antrean VARCHAR(15) NOT NULL DEFAULT 'Menunggu',

    CHECK (Status_Antrean IN (
        'Menunggu',
        'Diproses',
        'Selesai',
        'Batal'
    )),

    FOREIGN KEY (ID_Jenis_Sepeda)
        REFERENCES Jenis_Sepeda(ID_Jenis_Sepeda)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    FOREIGN KEY (ID_Peminjam)
        REFERENCES Peminjam(ID_Peminjam)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 5. TABEL PETUGAS
CREATE TABLE Petugas (
    ID_Petugas CHAR(6) PRIMARY KEY NOT NULL,
    Nama_Petugas VARCHAR(100) NOT NULL,
    Jadwal_Petugas VARCHAR(50) NOT NULL,
    Kontak_Petugas VARCHAR(15) NOT NULL,

    CHECK (LENGTH(TRIM(Nama_Petugas)) >= 2)
);

-- 6. TABEL PEMINJAMAN
CREATE TABLE Peminjaman (
    ID_Peminjaman CHAR(6) PRIMARY KEY NOT NULL,
    ID_Petugas CHAR(6) NOT NULL,
    ID_Sepeda CHAR(6) NOT NULL,
    ID_Peminjam CHAR(6) NOT NULL,
    Jenis_Peminjaman VARCHAR(15) NOT NULL,
    Tgl_Pinjam DATE NOT NULL DEFAULT CURRENT_DATE,
    Status_Peminjaman VARCHAR(20) NOT NULL DEFAULT 'Aktif',

    CHECK (Jenis_Peminjaman IN (
        'Harian',
        'Jangka Panjang'
    )),

    CHECK (Status_Peminjaman IN (
        'Aktif',
        'Selesai',
        'Terlambat'
    )),

    FOREIGN KEY (ID_Petugas)
        REFERENCES Petugas(ID_Petugas)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    FOREIGN KEY (ID_Sepeda)
        REFERENCES Sepeda(ID_Sepeda)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    FOREIGN KEY (ID_Peminjam)
        REFERENCES Peminjam(ID_Peminjam)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 7. TABEL PEMINJAMAN_HARIAN
CREATE TABLE Peminjaman_Harian (
    ID_Peminjaman_Harian CHAR(6) PRIMARY KEY NOT NULL,
    ID_Peminjaman CHAR(6) NOT NULL UNIQUE,
    Batas_Jam_Kembali TIME NOT NULL DEFAULT '17:00:00',

    FOREIGN KEY (ID_Peminjaman)
        REFERENCES Peminjaman(ID_Peminjaman)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 8. TABEL PEMINJAMAN_JANGKA_PANJANG
CREATE TABLE Peminjaman_Jangka_Panjang (
    ID_Peminjaman_Jangka_Panjang CHAR(6) PRIMARY KEY NOT NULL,
    ID_Peminjaman CHAR(6) NOT NULL UNIQUE,
    Tgl_Jatuh_Tempo DATE NOT NULL,

    FOREIGN KEY (ID_Peminjaman)
        REFERENCES Peminjaman(ID_Peminjaman)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 9. TABEL PERPANJANGAN
CREATE TABLE Perpanjangan (
    ID_Perpanjangan CHAR(6) PRIMARY KEY NOT NULL,
    ID_Peminjaman_Jangka_Panjang CHAR(6) NOT NULL,
    Tgl_Perpanjangan DATE NOT NULL DEFAULT CURRENT_DATE,
    Tgl_Jatuh_Tempo_Baru DATE NOT NULL,

    CHECK (Tgl_Jatuh_Tempo_Baru > Tgl_Perpanjangan),

    FOREIGN KEY (ID_Peminjaman_Jangka_Panjang)
        REFERENCES Peminjaman_Jangka_Panjang(ID_Peminjaman_Jangka_Panjang)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 10. TABEL PENGEMBALIAN
CREATE TABLE Pengembalian (
    ID_Pengembalian CHAR(6) PRIMARY KEY NOT NULL,
    ID_Peminjaman CHAR(6) NOT NULL UNIQUE,
    Tgl_Pengembalian DATE NOT NULL DEFAULT CURRENT_DATE,
    Kondisi_Kembali VARCHAR(20) NOT NULL DEFAULT 'Baik',

    CHECK (Kondisi_Kembali IN (
        'Baik',
        'Perlu Perawatan',
        'Rusak'
    )),

    FOREIGN KEY (ID_Peminjaman)
        REFERENCES Peminjaman(ID_Peminjaman)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 11. TABEL MAINTENANCE
CREATE TABLE Maintenance (
    ID_Maintenance CHAR(6) PRIMARY KEY NOT NULL,
    ID_Sepeda CHAR(6) NOT NULL,
    ID_Petugas CHAR(6) NOT NULL,
    Jenis_Maintenance VARCHAR(50) NOT NULL,
    Tgl_Maintenance DATE NOT NULL DEFAULT CURRENT_DATE,
    Status_Maintenance VARCHAR(20) NOT NULL DEFAULT 'Dijadwalkan',

    CHECK (Status_Maintenance IN (
        'Dijadwalkan',
        'Dalam Proses',
        'Selesai'
    )),

    FOREIGN KEY (ID_Sepeda)
        REFERENCES Sepeda(ID_Sepeda)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    FOREIGN KEY (ID_Petugas)
        REFERENCES Petugas(ID_Petugas)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

CREATE INDEX idx_sepeda_status    ON Sepeda(Status_Sepeda);
CREATE INDEX idx_sepeda_jenis     ON Sepeda(ID_Jenis_Sepeda);
CREATE INDEX idx_peminjam_nama    ON Peminjam(Nama_Peminjam);
CREATE INDEX idx_antrean_tgl      ON Antrean(Tgl_Daftar_Antrean, Status_Antrean);
CREATE INDEX idx_peminjaman_tgl   ON Peminjaman(Tgl_Pinjam, Status_Peminjaman);
CREATE INDEX idx_pengembalian_tgl ON Pengembalian(Tgl_Pengembalian); 

SET search_path TO shelter, public;

CREATE TABLE IF NOT EXISTS users (
    id_user SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('mahasiswa', 'petugas')),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE peminjam
    ADD COLUMN IF NOT EXISTS id_user INT UNIQUE REFERENCES users(id_user) ON DELETE SET NULL;

ALTER TABLE petugas
    ADD COLUMN IF NOT EXISTS id_user INT UNIQUE REFERENCES users(id_user) ON DELETE SET NULL;

ALTER TABLE antrean
    ADD COLUMN IF NOT EXISTS id_sepeda CHAR(6) REFERENCES sepeda(id_sepeda) ON UPDATE CASCADE ON DELETE RESTRICT;

