<?php

/**
 * ViewModel pendaftaran yang membangun pilihan relasi dan memvalidasi kombinasi data.
 */
class RegistrationViewModel extends BaseViewModel
{
    /** Status yang diizinkan disamakan dengan pilihan enum pada database. */
    private const STATUSES = ['Terdaftar', 'Hadir', 'Tidak hadir'];

    /**
     * Model event dan peserta menyediakan data induk untuk pilihan form pendaftaran.
     */
    public function __construct(
        private RegistrationModel $model,
        private EventModel $eventModel,
        private ParticipantModel $participantModel
    ) {}

    /** Menampilkan pendaftaran dengan nama peserta dan event hasil JOIN Model. */
    public function renderList(): string
    {
        $rows = '';
        foreach ($this->model->getAll() as $registration) {
            $id = (int) $registration['id'];
            // Data teks dari JOIN tetap di-escape; tombol aksi adalah markup ViewModel.
            $rows .= '<tr><td>' . $this->escape((string) $registration['full_name']) . '</td>'
                . '<td>' . $this->escape((string) $registration['event_title']) . '</td><td>'
                . '<span class="status-badge">' . $this->escape((string) $registration['registration_status']) . '</span></td><td>'
                . $this->escape(date('d M Y, H:i', strtotime((string) $registration['registered_at']))) . '</td><td>'
                . '<a class="action-link action-edit" href="index.php?entity=registrations&action=edit&id=' . $id . '">Edit</a>'
                . '<form class="inline-form" method="post" action="index.php?entity=registrations&action=delete&id=' . $id
                . '" onsubmit="return confirm(\'Yakin ingin menghapus pendaftaran ini?\');">'
                . $this->csrfField() . '<button class="action-link action-delete" type="submit">Hapus</button></form></td></tr>';
        }

        return $this->renderPage('Pendaftaran Event', $this->bindTemplate(
            dirname(__DIR__) . '/Views/registration_list.html',
            ['{{registration_rows}}' => $rows !== '' ? $rows : '<tr><td colspan="5">Belum ada pendaftaran.</td></tr>']
        ));
    }

    /** Mengisi pilihan event, peserta, dan status termasuk nilai edit sebelumnya. */
    public function renderForm(?int $id = null, string $error = '', array $values = []): string
    {
        $record = $id === null ? [] : $this->requireRecord($this->model->getById($id), 'Pendaftaran');
        $data = array_merge($record, $values);
        $eventId = $this->formString($data, 'event_id');
        $participantId = $this->formString($data, 'participant_id');
        // Opsi dibentuk di ViewModel karena ia menyiapkan state form, bukan di template HTML.
        $eventOptions = '';
        foreach ($this->eventModel->getAll() as $event) {
            $value = (string) (int) $event['id'];
            $selected = $value === $eventId ? ' selected' : '';
            $label = (string) $event['title'] . ' — ' . date('d M Y', strtotime((string) $event['event_datetime']));
            $eventOptions .= '<option value="' . $value . '"' . $selected . '>' . $this->escape($label) . '</option>';
        }

        $participantOptions = '';
        foreach ($this->participantModel->getAll() as $participant) {
            $value = (string) (int) $participant['id'];
            $selected = $value === $participantId ? ' selected' : '';
            $participantOptions .= '<option value="' . $value . '"' . $selected . '>'
                . $this->escape((string) $participant['full_name']) . ' (' . $this->escape((string) $participant['email']) . ')</option>';
        }

        $statusOptions = '';
        foreach (self::STATUSES as $status) {
            $selected = $status === ($this->formString($data, 'registration_status') ?: 'Terdaftar') ? ' selected' : '';
            $statusOptions .= '<option value="' . $this->escape($status) . '"' . $selected . '>'
                . $this->escape($status) . '</option>';
        }

        $editing = $id !== null;
        return $this->renderPage($editing ? 'Edit Pendaftaran' : 'Tambah Pendaftaran', $this->bindTemplate(
            dirname(__DIR__) . '/Views/registration_form.html',
            [
                '{{form_title}}' => $editing ? 'Edit Pendaftaran' : 'Daftarkan Peserta',
                '{{form_action}}' => 'index.php?entity=registrations&action=' . ($editing ? 'update&id=' . $id : 'create'),
                '{{csrf_field}}' => $this->csrfField(),
                '{{form_error}}' => $this->errorMessage($error),
                '{{event_options}}' => $eventOptions,
                '{{participant_options}}' => $participantOptions,
                '{{status_options}}' => $statusOptions,
            ]
        ));
    }

    /** Validasi ID dan status memastikan pendaftaran mengacu pada data induk yang ada. */
    public function create(array $input): void
    {
        [$eventId, $participantId, $status] = $this->validatedRegistration($input);
        $this->model->create($eventId, $participantId, $status);
    }

    /** Memastikan pendaftaran target ada sebelum mengganti relasi atau statusnya. */
    public function update(int $id, array $input): void
    {
        $this->requireRecord($this->model->getById($id), 'Pendaftaran');
        [$eventId, $participantId, $status] = $this->validatedRegistration($input);
        $this->model->update($id, $eventId, $participantId, $status);
    }

    /** Menghapus satu hubungan peserta-event, tanpa menghapus kedua data induk. */
    public function delete(int $id): void
    {
        if (!$this->model->delete($id)) {
            throw new OutOfBoundsException('Pendaftaran tidak ditemukan.');
        }
    }

    /** Mengambil dan memeriksa semua foreign key serta nilai status yang diizinkan. */
    private function validatedRegistration(array $input): array
    {
        $eventId = $this->positiveInteger($input, 'event_id', 'Event');
        $participantId = $this->positiveInteger($input, 'participant_id', 'Peserta');
        $status = $input['registration_status'] ?? null;
        if (!is_string($status) || !in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Status pendaftaran tidak valid.');
        }
        if ($this->eventModel->getById($eventId) === null) {
            throw new InvalidArgumentException('Event yang dipilih tidak tersedia.');
        }
        if ($this->participantModel->getById($participantId) === null) {
            throw new InvalidArgumentException('Peserta yang dipilih tidak tersedia.');
        }

        return [$eventId, $participantId, $status];
    }
}
