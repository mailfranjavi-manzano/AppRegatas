<?php

namespace App\Core;

/**
 * View — Motor de plantillas PHP simple con layouts.
 *
 * Uso en controladores:
 *   View::render('boats/index', ['boats' => $boats]);
 *   View::render('boats/index', ['boats' => $boats], 'main');
 */
class View
{
    /**
     * Renderizar una vista con layout.
     *
     * @param string $template  Ruta relativa a app/Views/ (sin .php)
     * @param array  $data      Variables disponibles en la vista
     * @param string $layout    Nombre del layout en app/Views/layouts/
     */
    public static function render(
        string $template,
        array  $data   = [],
        string $layout = 'main'
    ): void {
        // Extraer variables al scope local de la vista
        extract($data, EXTR_SKIP);

        // Capturar el contenido de la vista
        $viewPath = APP_ROOT . '/app/Views/' . $template . '.php';
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vista no encontrada: {$template}");
        }

        ob_start();
        include $viewPath;
        $content = ob_get_clean();

        // Si no hay layout, mostrar directamente
        if ($layout === 'none') {
            echo $content;
            return;
        }

        // Renderizar layout con $content inyectado
        $layoutPath = APP_ROOT . '/app/Views/layouts/' . $layout . '.php';
        if (!file_exists($layoutPath)) {
            throw new \RuntimeException("Layout no encontrado: {$layout}");
        }

        include $layoutPath;
    }

    /**
     * Renderizar solo un fragmento (sin layout), retornar como string.
     */
    public static function partial(string $template, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        $viewPath = APP_ROOT . '/app/Views/' . $template . '.php';
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vista no encontrada: {$template}");
        }
        ob_start();
        include $viewPath;
        return ob_get_clean();
    }

    /**
     * Redirigir a una URL.
     */
    public static function redirect(string $path, int $code = 302): never
    {
        $url = str_starts_with($path, 'http') ? $path : APP_URL . $path;
        http_response_code($code);
        header('Location: ' . $url);
        exit;
    }
}
