<?php

/**
 * ViewModel unit: mengambil data dari UnitModel, memvalidasi form, lalu binding HTML.
 */
class UnitViewModel extends BaseViewModel
{
    /** Dependency Model menyediakan data; ViewModel tidak membuka koneksi database. */
    public function __construct(private UnitModel $model) {}

    /** Menyiapkan baris tabel unit dari data Model. */
    public function renderList(): string
    {
        $rows = '';
        foreach ($this->model->getAll() as $unit) {
            $id = (int) $unit['id'];
            // Teks dari database di-escape; elemen HTML di bawah ini dibentuk ViewModel.
            $rows .= '<tr><td>' . $this->escape((string) $unit['unit_name']) . '</td>'
                . '<td>' . $this->escape((string) $unit['faculty_name']) . '</td><td>'
                . '<a class="action-link action-edit" href="index.php?entity=units&action=edit&id=' . $id . '">Edit</a>'
                . '<form class="inline-form" method="post" action="index.php?entity=units&action=delete&id=' . $id
                . '" onsubmit="return confirm(\'Yakin ingin menghapus unit ini?\');">'
                . $this->csrfField() . '<button class="action-link action-delete" type="submit">Hapus</button></form></td></tr>';
        }

        $tableRows = $rows !== '' ? $rows : '<tr><td colspan="3">Belum ada data unit.</td></tr>';
        return $this->renderPage('Unit Penyelenggara', $this->bindTemplate(
            dirname(__DIR__) . '/Views/unit_list.html',
            ['{{unit_rows}}' => $tableRows]
        ));
    }

    /** Mengisi form tambah/edit; nilai yang gagal validasi tetap terlihat agar mudah diperbaiki. */
    public function renderForm(?int $id = null, string $error = '', array $values = []): string
    {
        $record = $id === null ? [] : $this->requireRecord($this->model->getById($id), 'Unit');
        $data = array_merge($record, $values);
        $editing = $id !== null;

        return $this->renderPage($editing ? 'Edit Unit' : 'Tambah Unit', $this->bindTemplate(
            dirname(__DIR__) . '/Views/unit_form.html',
            [
                '{{form_title}}' => $editing ? 'Edit Unit Penyelenggara' : 'Tambah Unit Penyelenggara',
                '{{form_action}}' => 'index.php?entity=units&action=' . ($editing ? 'update&id=' . $id : 'create'),
                '{{csrf_field}}' => $this->csrfField(),
                '{{form_error}}' => $this->errorMessage($error),
                '{{unit_name}}' => $this->escape($this->formString($data, 'unit_name')),
                '{{faculty_name}}' => $this->escape($this->formString($data, 'faculty_name')),
            ]
        ));
    }

    /** Memvalidasi lalu meneruskan pembuatan unit ke Model. */
    public function create(array $input): void
    {
        $this->model->create(
            $this->requiredText($input, 'unit_name', 'Nama unit', 120),
            $this->requiredText($input, 'faculty_name', 'Fakultas', 120)
        );
    }

    /** Memastikan unit ada, memvalidasi nilai baru, lalu meneruskan update ke Model. */
    public function update(int $id, array $input): void
    {
        $this->requireRecord($this->model->getById($id), 'Unit');
        $this->model->update(
            $id,
            $this->requiredText($input, 'unit_name', 'Nama unit', 120),
            $this->requiredText($input, 'faculty_name', 'Fakultas', 120)
        );
    }

    /** Menghapus unit yang dipilih; database menjaga referensi event tetap valid. */
    public function delete(int $id): void
    {
        if (!$this->model->delete($id)) {
            throw new OutOfBoundsException('Unit tidak ditemukan.');
        }
    }
}
