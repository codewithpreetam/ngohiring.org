<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function file(string $template): string
    {
        $template = str_replace(['..', '\\'], '', $template);
        $f = BASE_PATH . '/resources/views/' . $template . '.php';
        if (!is_file($f)) {
            throw new \RuntimeException('View not found: ' . $template);
        }
        return $f;
    }

    public static function capture(string $template, array $data = []): string
    {
        extract(self::$shared + $data, EXTR_SKIP);
        ob_start();
        include self::file($template);
        return (string) ob_get_clean();
    }

    public static function render(string $template, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $content = self::capture($template, $data);
        if ($layout === null) {
            echo $content;
            return;
        }
        echo self::capture($layout, $data + ['content' => $content]);
    }

    public static function partial(string $template, array $data = []): void
    {
        echo self::capture($template, $data);
    }
}
