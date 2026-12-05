<?php

/**
 * Bantuan bersama ViewModel untuk binding template, sanitasi, dan notifikasi.
 * Subclass tetap menentukan data yang diminta dari Model dan HTML yang dirender.
 */
abstract class BaseViewModel
{
    /**
     * Membaca template .html lalu mengganti placeholder server-side.
     * file_get_contents memisahkan isi View dari PHP; str_replace mengikat data
     * yang telah disiapkan ViewModel ke placeholder {{...}}.
     */
    protected function bindTemplate(string $path, array $bindings): string
    {
        $template = file_get_contents($path);
        if ($template === false) {
            throw new RuntimeException('Template tidak dapat dibaca.');
        }

        return str_replace(array_keys($bindings), array_values($bindings), $template);
    }

    /**
     * Escape nilai dari database atau form sebelum dijadikan teks/atribut HTML.
     * HTML hasil rangkaian ViewModel dimasukkan terpisah sebagai binding tepercaya.
     */
    protected function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Membungkus isi halaman dengan layout HTML dan menampilkan pesan satu kali. */
    protected function renderPage(string $title, string $content): string
    {
        $flash = isset($_SESSION['flash']) ? (string) $_SESSION['flash'] : '';
        unset($_SESSION['flash']);

        return $this->bindTemplate(dirname(__DIR__) . '/Views/layout.html', [
            '{{page_title}}' => $this->escape($title),
            '{{content}}' => $content,
            '{{flash_message}}' => $flash === ''
                ? ''
                : '<p class="notice notice-success">' . $this->escape($flash) . '</p>',
        ]);
    }

    /** Menyediakan hidden input CSRF untuk setiap form yang mengubah data. */
    protected function csrfField(): string
    {
        $token = isset($_SESSION['csrf_token']) ? (string) $_SESSION['csrf_token'] : '';
        return '<input type="hidden" name="csrf_token" value="' . $this->escape($token) . '">';
    }

    /** Menghasilkan blok pesan validasi; teksnya tetap di-escape. */
    protected function errorMessage(string $message): string
    {
        return $message === ''
            ? ''
            : '<p class="notice notice-error">' . $this->escape($message) . '</p>';
    }

    /** Menolak nilai array dari request agar tidak menimbulkan warning saat form diisi ulang. */
    protected function formString(array $data, string $key): string
    {
        $value = $data[$key] ?? '';
        return is_string($value) || is_int($value) || is_float($value)
            ? (string) $value
            : '';
    }

    /** Memastikan input teks berupa string, tidak kosong, dan panjangnya sesuai. */
    protected function requiredText(array $input, string $key, string $label, int $maxLength): string
    {
        $value = $input[$key] ?? null;
        if (!is_string($value)) {
            throw new InvalidArgumentException($label . ' wajib diisi.');
        }

        $value = trim($value);
        $characterCount = preg_match_all('/./us', $value, $matches);
        if ($value === '' || $characterCount === false || $characterCount > $maxLength) {
            throw new InvalidArgumentException(
                $label . ' wajib diisi dan maksimal ' . $maxLength . ' karakter.'
            );
        }

        return $value;
    }

    /** Memastikan angka yang diterima bilangan bulat positif. */
    protected function positiveInteger(array $input, string $key, string $label): int
    {
        $value = $input[$key] ?? null;
        $number = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
        if ($number === false || $number < 1) {
            throw new InvalidArgumentException($label . ' harus berupa bilangan bulat positif.');
        }

        return $number;
    }

    /** Menolak operasi terhadap ID yang tidak lagi tersedia di database. */
    protected function requireRecord(?array $record, string $label): array
    {
        if ($record === null) {
            throw new OutOfBoundsException($label . ' tidak ditemukan.');
        }

        return $record;
    }
}
