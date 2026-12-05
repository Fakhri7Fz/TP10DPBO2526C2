<?php

/**
 * ViewModel venue yang mengolah data Model menjadi daftar dan formulir HTML.
 */
class VenueViewModel extends BaseViewModel
{
    /** Model menjadi satu-satunya lapisan yang berkomunikasi langsung dengan database. */
    public function __construct(private VenueModel $model) {}

    /** Menampilkan daftar lokasi dan kapasitasnya. */
    public function renderList(): string
    {
        $rows = '';
        foreach ($this->model->getAll() as $venue) {
            $id = (int) $venue['id'];
            // Format kapasitas untuk pembaca, sedangkan teks venue di-escape sebelum dirender.
            $rows .= '<tr><td>' . $this->escape((string) $venue['venue_name']) . '</td>'
                . '<td>' . $this->escape((string) $venue['location']) . '</td><td>'
                . number_format((int) $venue['capacity'], 0, ',', '.') . '</td><td>'
                . '<a class="action-link action-edit" href="index.php?entity=venues&action=edit&id=' . $id . '">Edit</a>'
                . '<form class="inline-form" method="post" action="index.php?entity=venues&action=delete&id=' . $id
                . '" onsubmit="return confirm(\'Yakin ingin menghapus lokasi ini?\');">'
                . $this->csrfField() . '<button class="action-link action-delete" type="submit">Hapus</button></form></td></tr>';
        }

        return $this->renderPage('Lokasi Event', $this->bindTemplate(
            dirname(__DIR__) . '/Views/venue_list.html',
            ['{{venue_rows}}' => $rows !== '' ? $rows : '<tr><td colspan="4">Belum ada data lokasi.</td></tr>']
        ));
    }

    /** Menampilkan form venue dan mengisi kembali data saat validasi gagal. */
    public function renderForm(?int $id = null, string $error = '', array $values = []): string
    {
        $record = $id === null ? [] : $this->requireRecord($this->model->getById($id), 'Lokasi');
        $data = array_merge($record, $values);
        $editing = $id !== null;

        return $this->renderPage($editing ? 'Edit Lokasi' : 'Tambah Lokasi', $this->bindTemplate(
            dirname(__DIR__) . '/Views/venue_form.html',
            [
                '{{form_title}}' => $editing ? 'Edit Lokasi Event' : 'Tambah Lokasi Event',
                '{{form_action}}' => 'index.php?entity=venues&action=' . ($editing ? 'update&id=' . $id : 'create'),
                '{{csrf_field}}' => $this->csrfField(),
                '{{form_error}}' => $this->errorMessage($error),
                '{{venue_name}}' => $this->escape($this->formString($data, 'venue_name')),
                '{{location}}' => $this->escape($this->formString($data, 'location')),
                '{{capacity}}' => $this->escape($this->formString($data, 'capacity')),
            ]
        ));
    }

    /** Memastikan nama, alamat, dan kapasitas sebelum penyimpanan. */
    public function create(array $input): void
    {
        $this->model->create(
            $this->requiredText($input, 'venue_name', 'Nama lokasi', 120),
            $this->requiredText($input, 'location', 'Alamat lokasi', 180),
            $this->positiveInteger($input, 'capacity', 'Kapasitas')
        );
    }

    /** Memeriksa keberadaan lokasi lalu memperbarui nilai yang sudah divalidasi. */
    public function update(int $id, array $input): void
    {
        $this->requireRecord($this->model->getById($id), 'Lokasi');
        $this->model->update(
            $id,
            $this->requiredText($input, 'venue_name', 'Nama lokasi', 120),
            $this->requiredText($input, 'location', 'Alamat lokasi', 180),
            $this->positiveInteger($input, 'capacity', 'Kapasitas')
        );
    }

    /** Menghapus lokasi; FK akan menolak jika masih dipakai oleh event. */
    public function delete(int $id): void
    {
        if (!$this->model->delete($id)) {
            throw new OutOfBoundsException('Lokasi tidak ditemukan.');
        }
    }
}
