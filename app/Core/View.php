<?php
declare(strict_types=1);

namespace App\Core;

/**
 * View — render file PHP view dengan layout.
 *
 * Penggunaan di controller:
 *   View::render('assets/index', ['assets' => $list], 'Inventaris');
 */
class View
{
    /**
     * Render view dengan layout utama.
     *
     * @param string  $view   Jalur relatif dari app/Views/, tanpa .php
     * @param array<string,mixed> $data   Data yang di-extract ke dalam view
     * @param string  $title  Judul halaman (ditampilkan di <title> dan heading)
     * @param string  $layout Nama layout di app/Views/layout/
     */
    public static function render(
        string $view,
        array $data = [],
        string $title = '',
        string $layout = 'main'
    ): void {
        $viewFile = APP_PATH . '/Views/' . $view . '.php';

        if (!file_exists($viewFile)) {
            Logger::error("View tidak ditemukan: {$viewFile}");
            http_response_code(500);
            exit('View tidak ditemukan: ' . htmlspecialchars($view));
        }

        // Extract data ke scope lokal view
        extract($data, EXTR_SKIP);

        // Tangkap output view ke buffer
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // Render layout
        $layoutFile = APP_PATH . '/Views/layout/' . $layout . '.php';
        require $layoutFile;
    }

    /**
     * Redirect ke URL relatif (dari APP_URL).
     * Contoh: View::redirect('/inventaris');
     */
    public static function redirect(string $path, array $flash = []): never
    {
        if (!empty($flash)) {
            foreach ($flash as $type => $message) {
                $_SESSION['flash'][$type] = $message;
            }
        }
        header('Location: ' . APP_URL . ltrim($path, '.'));
        exit;
    }

    /** Ambil pesan flash (hapus setelah diambil) */
    public static function flash(string $type): ?string
    {
        $msg = $_SESSION['flash'][$type] ?? null;
        unset($_SESSION['flash'][$type]);
        return $msg;
    }

    /** Escape output HTML */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
