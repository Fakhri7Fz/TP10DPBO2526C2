<?php

/**
 * Model pendaftaran yang mengelola relasi many-to-many event dan peserta.
 */
class RegistrationModel
{
    /** Menerima koneksi PDO dari router, bukan membuat koneksi baru. */
    public function __construct(private PDO $db) {}

    /** Mengambil daftar pendaftaran beserta label event dan peserta. */
    public function getAll(): array
    {
        // Hasil JOIN memuat label yang langsung dapat diformat ViewModel untuk daftar.
        $sql = 'SELECT r.id, r.event_id, r.participant_id, r.registration_status, r.registered_at,
                       e.title AS event_title, p.full_name
                FROM registrations r
                JOIN events e ON e.id = r.event_id
                JOIN participants p ON p.id = r.participant_id
                ORDER BY r.registered_at DESC';
        return $this->db->query($sql)->fetchAll();
    }

    /** Mengambil satu pendaftaran untuk mengisi formulir edit. */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, event_id, participant_id, registration_status FROM registrations WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** Mendaftarkan peserta ke event yang valid. */
    public function create(int $eventId, int $participantId, string $status): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO registrations (event_id, participant_id, registration_status)
             VALUES (:event_id, :participant_id, :status)'
        );
        return $stmt->execute([
            'event_id' => $eventId, 'participant_id' => $participantId, 'status' => $status,
        ]);
    }

    /** Mengubah pilihan event, peserta, atau status kehadiran. */
    public function update(int $id, int $eventId, int $participantId, string $status): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE registrations SET event_id = :event_id, participant_id = :participant_id,
                registration_status = :status WHERE id = :id'
        );
        return $stmt->execute([
            'id' => $id, 'event_id' => $eventId, 'participant_id' => $participantId, 'status' => $status,
        ]);
    }

    /** Menghapus pendaftaran tanpa menghapus event ataupun peserta. */
    public function delete(int $id): bool
    {
        // Menghapus baris penghubung saja; record event dan peserta tetap dipertahankan.
        $stmt = $this->db->prepare('DELETE FROM registrations WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
