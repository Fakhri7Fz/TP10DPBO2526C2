<?php

/**
 * Model lokasi event yang menangani query database untuk venue.
 */
class VenueModel
{
    /** Menerima koneksi PDO yang sama dengan Model lainnya. */
    public function __construct(private PDO $db) {}

    /** Mengambil venue yang tersedia. */
    public function getAll(): array
    {
        return $this->db->query(
            'SELECT id, venue_name, location, capacity FROM venues ORDER BY venue_name'
        )->fetchAll();
    }

    /** Mengambil venue berdasarkan primary key. */
    public function getById(int $id): ?array
    {
        // Mengembalikan null jika ID tidak ada agar ViewModel dapat memberi pesan yang sesuai.
        $stmt = $this->db->prepare(
            'SELECT id, venue_name, location, capacity FROM venues WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** Menyimpan venue baru. */
    public function create(string $name, string $location, int $capacity): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO venues (venue_name, location, capacity) VALUES (:name, :location, :capacity)'
        );
        return $stmt->execute(['name' => $name, 'location' => $location, 'capacity' => $capacity]);
    }

    /** Memperbarui venue yang telah ditemukan. */
    public function update(int $id, string $name, string $location, int $capacity): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE venues SET venue_name = :name, location = :location, capacity = :capacity WHERE id = :id'
        );
        return $stmt->execute([
            'id' => $id, 'name' => $name, 'location' => $location, 'capacity' => $capacity,
        ]);
    }

    /** Menghapus venue; relasi event yang masih aktif akan ditolak oleh FK. */
    public function delete(int $id): bool
    {
        // Foreign key events memakai RESTRICT sehingga lokasi yang terpakai tidak terhapus.
        $stmt = $this->db->prepare('DELETE FROM venues WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
