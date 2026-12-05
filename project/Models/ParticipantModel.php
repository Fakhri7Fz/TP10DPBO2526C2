<?php

/**
 * Model peserta yang menyediakan operasi database CRUD peserta.
 */
class ParticipantModel
{
    /** Menyimpan koneksi PDO yang dipakai oleh semua operasi peserta. */
    public function __construct(private PDO $db) {}

    /** Mengambil seluruh peserta. */
    public function getAll(): array
    {
        // Urutkan nama di lapisan data agar seluruh pemanggil mendapat urutan konsisten.
        return $this->db->query(
            'SELECT id, full_name, email, phone FROM participants ORDER BY full_name'
        )->fetchAll();
    }

    /** Mengambil peserta untuk kebutuhan formulir edit. */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, full_name, email, phone FROM participants WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** Menambahkan peserta baru. Email dijaga unik oleh database. */
    public function create(string $name, string $email, string $phone): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO participants (full_name, email, phone) VALUES (:name, :email, :phone)'
        );
        return $stmt->execute(['name' => $name, 'email' => $email, 'phone' => $phone]);
    }

    /** Memperbarui data peserta. */
    public function update(int $id, string $name, string $email, string $phone): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE participants SET full_name = :name, email = :email, phone = :phone WHERE id = :id'
        );
        return $stmt->execute(['id' => $id, 'name' => $name, 'email' => $email, 'phone' => $phone]);
    }

    /** Menghapus peserta; peserta yang punya pendaftaran harus dilepas dahulu. */
    public function delete(int $id): bool
    {
        // Constraint registrasi mencegah peserta yang masih terhubung dihapus.
        $stmt = $this->db->prepare('DELETE FROM participants WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
