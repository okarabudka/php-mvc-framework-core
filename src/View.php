<?php

declare(strict_types=1);

namespace Okarabudka\PhpMvcCore;

use RuntimeException;

/**
 * Renders PHP templates from <root>/views and wraps them into a layout from <root>/views/layouts.
 * Inside a template `$this` is the View, so templates can set the page title. The layout prints the rendered page
 * from the `$content` variable.
 */
class View
{
    public string $title = '';

    /**
     * @param array<string, mixed> $params
     */
    public function renderView(string $view, array $params = []): string
    {
        $viewContent = $this->renderFile(Application::$ROOT_DIR . "/views/$view.php", $params);
        $layout = Application::$app->controller->layout ?? Application::$app->layout;

        return $this->renderFile(Application::$ROOT_DIR . "/views/layouts/$layout.php", ['content' => $viewContent]);
    }

    /**
     * @param array<string, mixed> $params
     */
    private function renderFile(string $file, array $params): string
    {
        if (!is_file($file)) {
            throw new RuntimeException("View file not found: $file");
        }

        extract($params, EXTR_SKIP);
        ob_start();
        try {
            include $file;

            return (string) ob_get_contents();
        } finally {
            // Also on an exception: a half-rendered page must not end up in the error page.
            ob_end_clean();
        }
    }
}
