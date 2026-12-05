<?php

/**
 * Model event, termasuk pembacaan relasi ke unit penyelenggara dan venue.
 */
class EventModel
{
    /** Koneksi diterima dari router; model tidak bergantung pada konfigurasi tampilan. */
    public function __construct(private PDO $db) {}

    /** Mengambil event beserta nama unit dan lokasi melalui JOIN. */
    public function getAll(): array
    {
        // JOIN menyajikan label relasi sekaligus, tanpa membebani View dengan query.
        $sql = 'SELECT e.id, e.title, e.event_datetime, e.description, e.unit_id, e.venue_id,
                       u.unit_name, v.venue_name
                FROM events e
                JOIN units u ON u.id = e.unit_id
                JOIN venues v ON v.id = e.venue_id
                ORDER BY e.event_datetime DESC';
        return $this->db->query($sql)->fetchAll();
    }

    /** Mengambil detail event untuk mengisi form edit. */
    public function getById(int $id): ?array
    {
        // ID unit dan venue ikut diambil untuk memilih nilai lama pada form edit.
        $stmt = $this->db->prepare(
            'SELECT id, title, event_datetime, description, unit_id, venue_id FROM events WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** Membuat event dengan foreign key unit dan venue yang dipilih. */
    public function create(string $title, string $datetime, string $description, int $unitId, int $venueId): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO events (title, event_datetime, description, unit_id, venue_id)
             VALUES (:title, :event_datetime, :description, :unit_id, :venue_id)'
        );
        return $stmt->execute([
            'title' => $title, 'event_datetime' => $datetime, 'description' => $description,
            'unit_id' => $unitId, 'venue_id' => $venueId,
        ]);
    }

    /** Mengubah data event dan relasi induknya. */
    public function update(int $id, string $title, string $datetime, string $description, int $unitId, int $venueId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE events SET title = :title, event_datetime = :event_datetime, description = :description,
                unit_id = :unit_id, venue_id = :venue_id WHERE id = :id'
        );
        return $stmt->execute([
            'id' => $id, 'title' => $title, 'event_datetime' => $datetime, 'description' => $description,
            'unit_id' => $unitId, 'venue_id' => $venueId,
        ]);
    }

    /** Menghapus event; pendaftaran peserta mencegah event dihapus lebih dahulu. */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM events WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
