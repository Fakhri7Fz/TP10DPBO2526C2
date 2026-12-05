CREATE DATABASE IF NOT EXISTS upi_event_manager
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE upi_event_manager;

-- Unit penyelenggara dapat menaungi banyak event.
CREATE TABLE IF NOT EXISTS units (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    unit_name VARCHAR(120) NOT NULL,
    faculty_name VARCHAR(120) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Satu venue dapat dipakai oleh beberapa event pada waktu berbeda.
CREATE TABLE IF NOT EXISTS venues (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    venue_name VARCHAR(120) NOT NULL,
    location VARCHAR(180) NOT NULL,
    capacity INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Event wajib menunjuk unit dan venue yang sudah terdaftar.
-- RESTRICT menjaga data induk tidak terhapus saat masih direferensikan.
CREATE TABLE IF NOT EXISTS events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    event_datetime DATETIME NOT NULL,
    description TEXT NULL,
    unit_id INT UNSIGNED NOT NULL,
    venue_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_events_units FOREIGN KEY (unit_id)
        REFERENCES units (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_events_venues FOREIGN KEY (venue_id)
        REFERENCES venues (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Email menjadi identitas unik agar peserta tidak tercatat dua kali.
CREATE TABLE IF NOT EXISTS participants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    phone VARCHAR(30) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel penghubung many-to-many antara peserta dan event.
-- UNIQUE mencegah pasangan peserta-event didaftarkan berulang.
CREATE TABLE IF NOT EXISTS registrations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id INT UNSIGNED NOT NULL,
    participant_id INT UNSIGNED NOT NULL,
    registration_status ENUM('Terdaftar', 'Hadir', 'Tidak hadir') NOT NULL DEFAULT 'Terdaftar',
    registered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_registration_event_participant (event_id, participant_id),
    CONSTRAINT fk_registrations_events FOREIGN KEY (event_id)
        REFERENCES events (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_registrations_participants FOREIGN KEY (participant_id)
        REFERENCES participants (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Seed menggunakan ID tetap dan upsert agar contoh dapat diimpor ulang.
INSERT INTO units (id, unit_name, faculty_name) VALUES
    (1, 'BEM Keluarga Mahasiswa Komputer', 'FPMIPA'),
    (2, 'Lingkar Indonesia Pintar', 'UKM (Unit Kegiatan Mahasiswa)')
ON DUPLICATE KEY UPDATE unit_name = VALUES(unit_name), faculty_name = VALUES(faculty_name);

INSERT INTO venues (id, venue_name, location, capacity) VALUES
    (1, 'Auditorium FPMIPA', 'Gedung FPMIPA A, Kampus UPI Bandung', 400),
    (2, 'Gedung Achmad Sanusi', 'Kampus UPI Bandung', 800),
    (3, 'Aula ITC', 'Al-Furqan, Universitas Pendidikan Indonesia', 120)
ON DUPLICATE KEY UPDATE venue_name = VALUES(venue_name), location = VALUES(location), capacity = VALUES(capacity);

INSERT INTO events (id, title, event_datetime, description, unit_id, venue_id) VALUES
    (1, 'DINAMIK (Dies Natalis Mahasiswa Ilmu Komputer) 21', '2026-12-10 09:00:00', 'Dies Natalis Mahasiswa Ilmu Komputer ke-21.', 1, 1),
    (2, 'FONDASI (Forming and Development Cadres) Lintar UPI', '2026-12-15 13:00:00', 'Kegiatan FONDASI Lintar UPI.', 2, 3)
ON DUPLICATE KEY UPDATE title = VALUES(title), event_datetime = VALUES(event_datetime),
    description = VALUES(description), unit_id = VALUES(unit_id), venue_id = VALUES(venue_id);

INSERT INTO participants (id, full_name, email, phone) VALUES
    (1, 'Fakhri Fauzan', 'fakhri.fauzan@gmail.com', '081234567801'),
    (2, 'M Rian Anugrah', 'm.rian.anugrah@gmail.com', '081234567802'),
    (3, 'Faridchi Trianda Safaraz', 'faridchi.safaraz@gmail.com', '081234567803')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), email = VALUES(email), phone = VALUES(phone);

INSERT INTO registrations (id, event_id, participant_id, registration_status) VALUES
    (1, 1, 1, 'Terdaftar'),
    (2, 2, 2, 'Terdaftar'),
    (3, 1, 3, 'Terdaftar')
ON DUPLICATE KEY UPDATE registration_status = VALUES(registration_status);
