<?php

/**
 * ViewModel sederhana untuk menampilkan pesan kegagalan tanpa membocorkan detail sistem.
 */
class ErrorViewModel extends BaseViewModel
{
    /**
     * Merender pesan yang aman ke template error HTML.
     * Isi pesan diperlakukan sebagai teks pengguna, bukan sebagai markup.
     */
    public function render(string $message): string
    {
        return $this->renderPage('Informasi', $this->bindTemplate(
            dirname(__DIR__) . '/Views/error.html',
            ['{{error_message}}' => $this->escape($message)]
        ));
    }
}
