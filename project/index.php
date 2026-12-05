<?php

/**
 * Entry point dan router aplikasi.
 * Request masuk ke ViewModel yang sesuai; query database dan binding HTML
 * tetap dikerjakan oleh Model serta ViewModel, bukan oleh router.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/Models/UnitModel.php';
require_once __DIR__ . '/Models/VenueModel.php';
require_once __DIR__ . '/Models/EventModel.php';
require_once __DIR__ . '/Models/ParticipantModel.php';
require_once __DIR__ . '/Models/RegistrationModel.php';
require_once __DIR__ . '/ViewModels/BaseViewModel.php';
require_once __DIR__ . '/ViewModels/UnitViewModel.php';
require_once __DIR__ . '/ViewModels/VenueViewModel.php';
require_once __DIR__ . '/ViewModels/EventViewModel.php';
require_once __DIR__ . '/ViewModels/ParticipantViewModel.php';
require_once __DIR__ . '/ViewModels/RegistrationViewModel.php';
require_once __DIR__ . '/ViewModels/ErrorViewModel.php';

session_start();
if (!isset($_SESSION['csrf_token'])) {
    // Token disimpan pada session dan dicantumkan pada setiap form perubahan data.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errorViewModel = new ErrorViewModel();
$entity = isset($_GET['entity']) && is_string($_GET['entity']) ? $_GET['entity'] : 'events';
$action = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : 'list';

try {
    $pdo = createDatabaseConnection();

    // Router merakit dependency. ViewModel menerima Model yang dibutuhkannya;
    // event dan pendaftaran juga memerlukan Model induk untuk pilihan foreign key.
    $unitModel = new UnitModel($pdo);
    $venueModel = new VenueModel($pdo);
    $eventModel = new EventModel($pdo);
    $participantModel = new ParticipantModel($pdo);
    $registrationModel = new RegistrationModel($pdo);

    $viewModels = [
        'units' => new UnitViewModel($unitModel),
        'venues' => new VenueViewModel($venueModel),
        'events' => new EventViewModel($eventModel, $unitModel, $venueModel),
        'participants' => new ParticipantViewModel($participantModel),
        'registrations' => new RegistrationViewModel($registrationModel, $eventModel, $participantModel),
    ];

    if (!isset($viewModels[$entity])) {
        http_response_code(404);
        echo $errorViewModel->render('Jenis data yang diminta tidak tersedia.');
        exit;
    }

    $viewModel = $viewModels[$entity];
    $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // ID dari URL tetap divalidasi sebagai bilangan positif sebelum sampai ke ViewModel.
    $readId = static function (): int {
        $rawId = $_GET['id'] ?? null;
        $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
        if ($id === false || $id < 1) {
            throw new InvalidArgumentException('ID data tidak valid.');
        }
        return $id;
    };

    // Semua perubahan memakai POST dan token session untuk mencegah request lintas situs.
    $requirePost = static function () use ($requestMethod): void {
        if ($requestMethod !== 'POST') {
            throw new InvalidArgumentException('Aksi ini hanya menerima permintaan POST.');
        }
        $submittedToken = $_POST['csrf_token'] ?? null;
        if (!is_string($submittedToken) || !hash_equals((string) $_SESSION['csrf_token'], $submittedToken)) {
            throw new InvalidArgumentException('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
        }
    };

    // Pola Post/Redirect/Get mencegah browser mengirim ulang form saat halaman di-refresh.
    $redirectToList = static function () use ($entity): void {
        header('Location: index.php?entity=' . rawurlencode($entity));
        exit;
    };

    switch ($action) {
        case 'list':
            // Operasi baca memakai GET dan ViewModel merender daftar dalam template HTML.
            if ($requestMethod !== 'GET') {
                throw new InvalidArgumentException('Halaman daftar hanya menerima permintaan GET.');
            }
            echo $viewModel->renderList();
            break;
        case 'add':
            // Form tambah meminta ViewModel menyiapkan nilai kosong serta opsi relasi.
            if ($requestMethod !== 'GET') {
                throw new InvalidArgumentException('Formulir hanya dapat dibuka melalui GET.');
            }
            echo $viewModel->renderForm();
            break;
        case 'edit':
            // Form edit memerlukan ID agar ViewModel mengambil data lama dari Model.
            if ($requestMethod !== 'GET') {
                throw new InvalidArgumentException('Formulir hanya dapat dibuka melalui GET.');
            }
            echo $viewModel->renderForm($readId());
            break;
        case 'create':
            $requirePost();
            try {
                // ViewModel memvalidasi isi form sebelum meneruskan pembuatan ke Model.
                $viewModel->create($_POST);
            } catch (InvalidArgumentException $exception) {
                echo $viewModel->renderForm(null, $exception->getMessage(), $_POST);
                break;
            }
            $_SESSION['flash'] = 'Data berhasil ditambahkan.';
            $redirectToList();
        case 'update':
            $requirePost();
            $id = $readId();
            try {
                // ViewModel memeriksa keberadaan record dan validasi sebelum update.
                $viewModel->update($id, $_POST);
            } catch (InvalidArgumentException $exception) {
                echo $viewModel->renderForm($id, $exception->getMessage(), $_POST);
                break;
            }
            $_SESSION['flash'] = 'Perubahan berhasil disimpan.';
            $redirectToList();
        case 'delete':
            $requirePost();
            // Hapus hanya dilakukan setelah konfirmasi berupa pengiriman form POST.
            $viewModel->delete($readId());
            $_SESSION['flash'] = 'Data berhasil dihapus.';
            $redirectToList();
        default:
            http_response_code(404);
            echo $errorViewModel->render('Aksi yang diminta tidak tersedia.');
    }
} catch (PDOException $exception) {
    // Detail exception hanya masuk log server; pengguna menerima pesan yang tidak
    // membocorkan kredensial atau query. Kode SQLSTATE 23000 menandakan konflik relasi/unik.
    error_log('UPI Event Manager database error: ' . $exception->getMessage());
    http_response_code($exception->getCode() === '23000' ? 409 : 500);
    $message = $exception->getCode() === '23000'
        ? 'Operasi ditolak karena data masih digunakan oleh relasi atau melanggar nilai unik.'
        : 'Terjadi kendala saat mengakses database. Periksa konfigurasi dan layanan database.';
    echo $errorViewModel->render($message);
} catch (OutOfBoundsException $exception) {
    http_response_code(404);
    echo $errorViewModel->render($exception->getMessage());
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    echo $errorViewModel->render($exception->getMessage());
}
