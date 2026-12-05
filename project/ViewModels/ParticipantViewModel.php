<?php

/**
 * ViewModel peserta yang melakukan validasi form dan menyajikan data peserta.
 */
class ParticipantViewModel extends BaseViewModel
{
    /** Menerima Model peserta sebagai sumber data untuk daftar dan formulir. */
    public function __construct(private ParticipantModel $model) {}

    /** Menyiapkan baris daftar peserta untuk template HTML. */
    public function renderList(): string
    {
        $rows = '';
        foreach ($this->model->getAll() as $participant) {
            $id = (int) $participant['id'];
            // Data peserta dapat memuat karakter HTML, jadi selalu escape sebelum dirender.
            $rows .= '<tr><td>' . $this->escape((string) $participant['full_name']) . '</td>'
                . '<td>' . $this->escape((string) $participant['email']) . '</td><td>'
                . $this->escape((string) $participant['phone']) . '</td><td>'
                . '<a class="action-link action-edit" href="index.php?entity=participants&action=edit&id=' . $id . '">Edit</a>'
                . '<form class="inline-form" method="post" action="index.php?entity=participants&action=delete&id=' . $id
                . '" onsubmit="return confirm(\'Yakin ingin menghapus peserta ini?\');">'
                . $this->csrfField() . '<button class="action-link action-delete" type="submit">Hapus</button></form></td></tr>';
        }

        return $this->renderPage('Peserta Event', $this->bindTemplate(
            dirname(__DIR__) . '/Views/participant_list.html',
            ['{{participant_rows}}' => $rows !== '' ? $rows : '<tr><td colspan="4">Belum ada peserta.</td></tr>']
        ));
    }

    /** Menampilkan form tambah/edit peserta dengan nilai yang sebelumnya dikirim. */
    public function renderForm(?int $id = null, string $error = '', array $values = []): string
    {
        $record = $id === null ? [] : $this->requireRecord($this->model->getById($id), 'Peserta');
        $data = array_merge($record, $values);
        $editing = $id !== null;

        return $this->renderPage($editing ? 'Edit Peserta' : 'Tambah Peserta', $this->bindTemplate(
            dirname(__DIR__) . '/Views/participant_form.html',
            [
                '{{form_title}}' => $editing ? 'Edit Peserta' : 'Tambah Peserta',
                '{{form_action}}' => 'index.php?entity=participants&action=' . ($editing ? 'update&id=' . $id : 'create'),
                '{{csrf_field}}' => $this->csrfField(),
                '{{form_error}}' => $this->errorMessage($error),
                '{{full_name}}' => $this->escape($this->formString($data, 'full_name')),
                '{{email}}' => $this->escape($this->formString($data, 'email')),
                '{{phone}}' => $this->escape($this->formString($data, 'phone')),
            ]
        ));
    }

    /** Memeriksa nama, email, dan nomor kontak sebelum membuat peserta. */
    public function create(array $input): void
    {
        [$name, $email, $phone] = $this->validatedParticipant($input);
        $this->model->create($name, $email, $phone);
    }

    /** Memastikan peserta ada lalu menyimpan data yang sudah divalidasi. */
    public function update(int $id, array $input): void
    {
        $this->requireRecord($this->model->getById($id), 'Peserta');
        [$name, $email, $phone] = $this->validatedParticipant($input);
        $this->model->update($id, $name, $email, $phone);
    }

    /** Menghapus peserta yang tidak lagi memiliki pendaftaran. */
    public function delete(int $id): void
    {
        if (!$this->model->delete($id)) {
            throw new OutOfBoundsException('Peserta tidak ditemukan.');
        }
    }

    /** Validasi format email dilakukan di server, bukan hanya melalui atribut HTML. */
    private function validatedParticipant(array $input): array
    {
        $name = $this->requiredText($input, 'full_name', 'Nama peserta', 120);
        $email = $this->requiredText($input, 'email', 'Email', 180);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        return [$name, $email, $this->requiredText($input, 'phone', 'Nomor telepon', 30)];
    }
}
