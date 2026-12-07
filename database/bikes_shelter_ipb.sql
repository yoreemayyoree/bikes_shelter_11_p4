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

-- 1. JENIS_SEPEDA
INSERT INTO jenis_sepeda VALUES
('JSP001', 'Sepeda Mahasiswa', '081211110001'),
('JSP002', 'Sepeda Acara', '081211110002');


-- 2. SEPEDA
INSERT INTO sepeda VALUES
('SPD001', 'JSP001', '2026-01-10', 'Tersedia'),
('SPD002', 'JSP001', '2026-01-12', 'Tersedia'),
('SPD003', 'JSP001', '2026-01-15', 'Tersedia'),
('SPD004', 'JSP001', '2026-02-01', 'Tersedia'),
('SPD005', 'JSP001', '2026-02-05', 'Tersedia'),
('SPD006', 'JSP002', '2026-02-10', 'Dipinjam'),
('SPD007', 'JSP002', '2026-02-15', 'Dipinjam'),
('SPD008', 'JSP002', '2026-02-20', 'Dipinjam'),
('SPD009', 'JSP002', '2026-02-25', 'Dipinjam'),
('SPD010', 'JSP002', '2026-03-01', 'Dipinjam');


-- 3. PEMINJAM
INSERT INTO peminjam VALUES
('PMJ001', 'G6401231015', 'Rafi Pratama', '085710001001'),
('PMJ002', 'A1501221032', 'Nadia Putri', '085710001002'),
('PMJ003', 'H3401231044', 'Fajar Nugroho', '085710001003'),
('PMJ004', 'C5401241019', 'Siti Rahmawati', '085710001004'),
('PMJ005', 'I1401231028', 'Bima Sakti', '085710001005'),
('PMJ006', 'M0403251088', 'Zahra Amalia', '085710001006'),
('PMJ007', 'G6401231020', 'Dimas Saputra', '085710001007'),
('PMJ008', 'A1501221040', 'Putri Amelia', '085710001008'),
('PMJ009', 'H3401231050', 'Rizal Maulana', '085710001009'),
('PMJ010', 'C5401241025', 'Nabila Salsabila', '085710001010');


-- 4. PETUGAS
INSERT INTO Petugas VALUES
('PTG001', 'Andi Saputra', 'Senin-Rabu (07:00-15:00)', '081320001001'),
('PTG002', 'Dina Marlina', 'Senin-Rabu (13:00-20:00)', '081320001002'),
('PTG003', 'Rizki Kurniawan', 'Kamis-Sabtu (07:00-15:00)', '081320001003'),
('PTG004', 'Sari Wulandari', 'Kamis-Sabtu (13:00-20:00)', '081320001004'),
('PTG005', 'Hendra Gunawan', 'Minggu & Libur (08:00-17:00)', '081320001005');


-- 5. ANTREAN
INSERT INTO Antrean VALUES
('ANT001', 'JSP001', 'PMJ001', '2026-11-09', 'Selesai'),
('ANT002', 'JSP001', 'PMJ002', '2026-11-09', 'Selesai'),
('ANT003', 'JSP002', 'PMJ003', '2026-11-10', 'Selesai'),
('ANT004', 'JSP001', 'PMJ004', '2026-11-11', 'Selesai'),
('ANT005', 'JSP001', 'PMJ005', '2026-11-12', 'Selesai'),
('ANT006', 'JSP002', 'PMJ006', '2026-11-13', 'Diproses'),
('ANT007', 'JSP002', 'PMJ007', '2026-11-13', 'Menunggu'),
('ANT008', 'JSP002', 'PMJ008', '2026-11-14', 'Menunggu'),
('ANT009', 'JSP001', 'PMJ009', '2026-11-14', 'Batal'),
('ANT010', 'JSP001', 'PMJ010', '2026-11-15', 'Menunggu');


-- 6. PEMINJAMAN
INSERT INTO Peminjaman VALUES
('PJM001', 'PTG001', 'SPD001', 'PMJ001', 'Harian', '2026-11-09', 'Selesai'),
('PJM002', 'PTG002', 'SPD002', 'PMJ002', 'Harian', '2026-11-09', 'Selesai'),
('PJM003', 'PTG003', 'SPD003', 'PMJ003', 'Harian', '2026-11-10', 'Selesai'),
('PJM004', 'PTG003', 'SPD004', 'PMJ004', 'Harian', '2026-11-11', 'Selesai'),
('PJM005', 'PTG004', 'SPD005', 'PMJ005', 'Harian', '2026-11-12', 'Selesai'),
('PJM006', 'PTG001', 'SPD006', 'PMJ006', 'Jangka Panjang', '2026-11-13', 'Aktif'),
('PJM007', 'PTG002', 'SPD007', 'PMJ007', 'Jangka Panjang', '2026-11-13', 'Aktif'),
('PJM008', 'PTG003', 'SPD008', 'PMJ008', 'Jangka Panjang', '2026-11-14', 'Aktif'),
('PJM009', 'PTG004', 'SPD009', 'PMJ009', 'Jangka Panjang', '2026-11-14', 'Aktif'),
('PJM010', 'PTG005', 'SPD010', 'PMJ010', 'Jangka Panjang', '2026-11-15', 'Aktif');


-- 7. PEMINJAMAN_HARIAN
INSERT INTO Peminjaman_Harian VALUES
('PJH001', 'PJM001', '17:00:00'),
('PJH002', 'PJM002', '17:00:00'),
('PJH003', 'PJM003', '17:00:00'),
('PJH004', 'PJM004', '17:00:00'),
('PJH005', 'PJM005', '17:00:00');


-- 8. PEMINJAMAN_JANGKA_PANJANG
INSERT INTO Peminjaman_Jangka_Panjang VALUES
('PJP001', 'PJM006', '2026-11-20'),
('PJP002', 'PJM007', '2026-11-21'),
('PJP003', 'PJM008', '2026-11-22'),
('PJP004', 'PJM009', '2026-11-23'),
('PJP005', 'PJM010', '2026-11-24');


-- 9. PERPANJANGAN
INSERT INTO Perpanjangan VALUES
('PPJ001', 'PJP001', '2026-11-16', '2026-11-25'),
('PPJ002', 'PJP001', '2026-11-20', '2026-11-30'),
('PPJ003', 'PJP002', '2026-11-17', '2026-11-26'),
('PPJ004', 'PJP002', '2026-11-21', '2026-12-01'),
('PPJ005', 'PJP003', '2026-11-18', '2026-11-27'),
('PPJ006', 'PJP003', '2026-11-22', '2026-12-02'),
('PPJ007', 'PJP004', '2026-11-19', '2026-11-28'),
('PPJ008', 'PJP004', '2026-11-23', '2026-12-03'),
('PPJ009', 'PJP005', '2026-11-20', '2026-11-29'),
('PPJ010', 'PJP005', '2026-11-24', '2026-12-04');


-- 10. PENGEMBALIAN
INSERT INTO Pengembalian VALUES
('PGB001', 'PJM001', '2026-11-09', 'Baik'),
('PGB002', 'PJM002', '2026-11-09', 'Baik'),
('PGB003', 'PJM003', '2026-11-10', 'Perlu Perawatan'),
('PGB004', 'PJM004', '2026-11-11', 'Baik'),
('PGB005', 'PJM005', '2026-11-12', 'Baik');


-- 11. MAINTENANCE
INSERT INTO Maintenance VALUES
('MNT001', 'SPD001', 'PTG001', 'Pengecekan rem', '2026-11-05', 'Selesai'),
('MNT002', 'SPD001', 'PTG002', 'Pelumasan rantai', '2026-11-06', 'Selesai'),
('MNT003', 'SPD002', 'PTG003', 'Pengecekan ban', '2026-11-06', 'Selesai'),
('MNT004', 'SPD002', 'PTG004', 'Penyetelan sadel', '2026-11-07', 'Selesai'),
('MNT005', 'SPD003', 'PTG005', 'Pengecekan rangka', '2026-11-07', 'Selesai'),
('MNT006', 'SPD003', 'PTG001', 'Pengecekan rem', '2026-11-08', 'Selesai'),
('MNT007', 'SPD004', 'PTG002', 'Pelumasan rantai', '2026-11-08', 'Selesai'),
('MNT008', 'SPD004', 'PTG003', 'Pengecekan ban', '2026-11-09', 'Selesai'),
('MNT009', 'SPD005', 'PTG004', 'Penyetelan sadel', '2026-11-09', 'Selesai'),
('MNT010', 'SPD005', 'PTG005', 'Pengecekan kondisi sepeda', '2026-11-10', 'Selesai');


-- 1. INDEX STATUS SEPEDA
CREATE INDEX idx_sepeda_status
ON Sepeda(Status_Sepeda);


-- 2. INDEX JENIS SEPEDA
CREATE INDEX idx_sepeda_jenis
ON Sepeda(ID_Jenis_Sepeda);


-- 3. INDEX NAMA PEMINJAM
CREATE INDEX idx_peminjam_nama
ON Peminjam(Nama_Peminjam);


-- 4. INDEX TANGGAL DAN STATUS ANTREAN
CREATE INDEX idx_antrean_tgl
ON Antrean(Tgl_Daftar_Antrean, Status_Antrean);


-- 5. INDEX TANGGAL DAN STATUS PEMINJAMAN
CREATE INDEX idx_peminjaman_tgl
ON Peminjaman(Tgl_Pinjam, Status_Peminjaman);


-- 6. INDEX TANGGAL PENGEMBALIAN
CREATE INDEX idx_pengembalian_tgl
ON Pengembalian(Tgl_Pengembalian);


-- 7. INDEX TANGGAL DAN STATUS MAINTENANCE
CREATE INDEX idx_maintenance_tgl
ON Maintenance(Tgl_Maintenance, Status_Maintenance);


-- tambahan tabel users
CREATE TABLE users (
 id_user SERIAL PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 password_hash TEXT NOT NULL,
 role VARCHAR(20) NOT NULL CHECK (role IN ('mahasiswa','dosen_tendik','petugas')),
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

--tambahan kolom
ALTER TABLE peminjam ADD COLUMN id_user INTEGER UNIQUE
 REFERENCES users(id_user) ON DELETE SET NULL;

--tambahan kolom
ALTER TABLE petugas ADD COLUMN id_user INTEGER UNIQUE
 REFERENCES users(id_user) ON DELETE SET NULL;

--tamabahn kolom
ALTER TABLE antrean
ADD COLUMN id_sepeda CHAR(6);

--tambahan kolom
ALTER TABLE antrean
ADD CONSTRAINT fk_antrean_sepeda
FOREIGN KEY (id_sepeda)
REFERENCES sepeda(id_sepeda);

--tambahan kolom
ALTER TABLE antrean
    ADD COLUMN jenis_peminjaman VARCHAR(30),
    ADD COLUMN batas_jam_kembali TIME,
    ADD COLUMN tgl_jatuh_tempo DATE;
--tambahan kolom
ALTER TABLE perpanjangan
ADD COLUMN status_perpanjangan VARCHAR(20) NOT NULL DEFAULT 'Disetujui';

--tambahan kolom
ALTER TABLE perpanjangan
ALTER COLUMN status_perpanjangan SET DEFAULT 'Menunggu';

--menambahkan status di perpanjangan
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint WHERE conname = 'cek_status_perpanjangan'
    ) THEN
        ALTER TABLE perpanjangan
        ADD CONSTRAINT cek_status_perpanjangan
        CHECK (status_perpanjangan IN ('Menunggu', 'Disetujui', 'Ditolak'));
    END IF;
END $$;

select * from users u ;