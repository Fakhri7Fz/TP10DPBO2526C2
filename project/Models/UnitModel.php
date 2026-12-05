<?php

/**
 * Model unit penyelenggara: seluruh query unit dan CRUD berada di kelas ini.
 */
class UnitModel
{
    /** Menerima koneksi dari entry point agar Model tidak membuat koneksi sendiri. */
    public function __construct(private PDO $db) {}

    /** Mengambil semua unit untuk daftar dan pilihan relasi. */
    public function getAll(): array
    {
        // Data ini dipakai ViewModel untuk tabel unit maupun pilihan pada form event.
        return $this->db->query(
            'SELECT id, unit_name, faculty_name FROM units ORDER BY unit_name'
        )->fetchAll();
    }

    /** Mengambil satu unit; null menandakan ID tidak ditemukan. */
    public function getById(int $id): ?array
    {
        // Parameter ID diikat oleh PDO, bukan ditempelkan ke teks query.
        $stmt = $this->db->prepare(
            'SELECT id, unit_name, faculty_name FROM units WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** Menambahkan unit penyelenggara baru. */
    public function create(string $name, string $faculty): bool
    {
        // Model hanya menyimpan data; validasi isi form dilakukan oleh ViewModel.
        $stmt = $this->db->prepare(
            'INSERT INTO units (unit_name, faculty_name) VALUES (:name, :faculty)'
        );
        return $stmt->execute(['name' => $name, 'faculty' => $faculty]);
    }

    /** Mengubah informasi unit yang sudah ada. */
    public function update(int $id, string $name, string $faculty): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE units SET unit_name = :name, faculty_name = :faculty WHERE id = :id'
        );
        return $stmt->execute(['id' => $id, 'name' => $name, 'faculty' => $faculty]);
    }

    /** Menghapus unit; FK mencegah penghapusan jika masih menjadi penyelenggara event. */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM units WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
