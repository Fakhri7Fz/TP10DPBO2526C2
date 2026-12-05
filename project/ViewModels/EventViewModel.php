<?php

/**
 * ViewModel event: memformat tanggal, memeriksa relasi induk, dan merender event.
 */
class EventViewModel extends BaseViewModel
{
    /**
     * Event memerlukan Model unit dan lokasi untuk memvalidasi serta membangun pilihan FK.
     */
    public function __construct(
        private EventModel $model,
        private UnitModel $unitModel,
        private VenueModel $venueModel
    ) {}

    /** Membentuk baris event dengan unit dan venue yang di-join oleh Model. */
    public function renderList(): string
    {
        $rows = '';
        foreach ($this->model->getAll() as $event) {
            $id = (int) $event['id'];
            $date = date('d M Y, H:i', strtotime((string) $event['event_datetime']));
            // Semua teks berasal dari database dan di-escape sebelum digabung ke baris HTML.
            $rows .= '<tr><td><strong>' . $this->escape((string) $event['title']) . '</strong>'
                . '<span class="table-note">' . $this->escape((string) $event['description']) . '</span></td>'
                . '<td>' . $this->escape((string) $event['unit_name']) . '</td>'
                . '<td>' . $this->escape((string) $event['venue_name']) . '</td><td>'
                . $this->escape($date) . '</td><td>'
                . '<a class="action-link action-edit" href="index.php?entity=events&action=edit&id=' . $id . '">Edit</a>'
                . '<form class="inline-form" method="post" action="index.php?entity=events&action=delete&id=' . $id
                . '" onsubmit="return confirm(\'Yakin ingin menghapus event ini?\');">'
                . $this->csrfField() . '<button class="action-link action-delete" type="submit">Hapus</button></form></td></tr>';
        }

        return $this->renderPage('Daftar Event', $this->bindTemplate(
            dirname(__DIR__) . '/Views/event_list.html',
            ['{{event_rows}}' => $rows !== '' ? $rows : '<tr><td colspan="5">Belum ada event.</td></tr>']
        ));
    }

    /** Menyiapkan form event beserta daftar pilihan FK yang valid. */
    public function renderForm(?int $id = null, string $error = '', array $values = []): string
    {
        $record = $id === null ? [] : $this->requireRecord($this->model->getById($id), 'Event');
        $data = array_merge($record, $values);
        $unitId = $this->formString($data, 'unit_id');
        $venueId = $this->formString($data, 'venue_id');
        $datetime = $this->formString($data, 'event_datetime');
        if ($datetime !== '' && strpos($datetime, 'T') === false) {
            $datetime = date('Y-m-d\TH:i', strtotime($datetime));
        }

        // Nilai option berupa ID integer, label teks tetap di-escape untuk mencegah injeksi HTML.
        $unitOptions = '';
        foreach ($this->unitModel->getAll() as $unit) {
            $value = (string) (int) $unit['id'];
            $selected = $value === $unitId ? ' selected' : '';
            $unitOptions .= '<option value="' . $value . '"' . $selected . '>'
                . $this->escape((string) $unit['unit_name']) . '</option>';
        }

        $venueOptions = '';
        foreach ($this->venueModel->getAll() as $venue) {
            $value = (string) (int) $venue['id'];
            $selected = $value === $venueId ? ' selected' : '';
            $venueOptions .= '<option value="' . $value . '"' . $selected . '>'
                . $this->escape((string) $venue['venue_name']) . ' — '
                . $this->escape((string) $venue['location']) . '</option>';
        }

        $editing = $id !== null;
        return $this->renderPage($editing ? 'Edit Event' : 'Tambah Event', $this->bindTemplate(
            dirname(__DIR__) . '/Views/event_form.html',
            [
                '{{form_title}}' => $editing ? 'Edit Event' : 'Tambah Event',
                '{{form_action}}' => 'index.php?entity=events&action=' . ($editing ? 'update&id=' . $id : 'create'),
                '{{csrf_field}}' => $this->csrfField(),
                '{{form_error}}' => $this->errorMessage($error),
                '{{title}}' => $this->escape($this->formString($data, 'title')),
                '{{event_datetime}}' => $this->escape($datetime),
                '{{description}}' => $this->escape($this->formString($data, 'description')),
                '{{unit_options}}' => $unitOptions,
                '{{venue_options}}' => $venueOptions,
            ]
        ));
    }

    /** Memvalidasi field serta foreign key sebelum membuat event. */
    public function create(array $input): void
    {
        [$title, $datetime, $description, $unitId, $venueId] = $this->validatedEvent($input);
        $this->model->create($title, $datetime, $description, $unitId, $venueId);
    }

    /** Memastikan event dan kedua data induk tersedia sebelum update. */
    public function update(int $id, array $input): void
    {
        $this->requireRecord($this->model->getById($id), 'Event');
        [$title, $datetime, $description, $unitId, $venueId] = $this->validatedEvent($input);
        $this->model->update($id, $title, $datetime, $description, $unitId, $venueId);
    }

    /** Menghapus event; pendaftaran aktif harus dihapus lebih dahulu. */
    public function delete(int $id): void
    {
        if (!$this->model->delete($id)) {
            throw new OutOfBoundsException('Event tidak ditemukan.');
        }
    }

    /** Mengolah format datetime-local menjadi DATETIME yang diterima MySQL. */
    private function validatedEvent(array $input): array
    {
        $title = $this->requiredText($input, 'title', 'Nama event', 160);
        $rawDate = $this->requiredText($input, 'event_datetime', 'Tanggal dan waktu', 16);
        // datetime-local mengirim format ISO tanpa zona waktu; MySQL menerima DATETIME.
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $rawDate);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $date->format('Y-m-d\TH:i') !== $rawDate) {
            throw new InvalidArgumentException('Tanggal dan waktu event tidak valid.');
        }

        $description = $input['description'] ?? '';
        $descriptionLength = is_string($description)
            ? preg_match_all('/./us', $description, $matches)
            : false;
        if ($descriptionLength === false || $descriptionLength > 2000) {
            throw new InvalidArgumentException('Deskripsi maksimal 2000 karakter.');
        }

        // Periksa FK sebelum insert/update agar pengguna mendapat pesan yang mudah dipahami.
        $unitId = $this->positiveInteger($input, 'unit_id', 'Unit penyelenggara');
        $venueId = $this->positiveInteger($input, 'venue_id', 'Lokasi');
        if ($this->unitModel->getById($unitId) === null) {
            throw new InvalidArgumentException('Unit penyelenggara yang dipilih tidak tersedia.');
        }
        if ($this->venueModel->getById($venueId) === null) {
            throw new InvalidArgumentException('Lokasi yang dipilih tidak tersedia.');
        }

        return [$title, $date->format('Y-m-d H:i:s'), trim($description), $unitId, $venueId];
    }
}
