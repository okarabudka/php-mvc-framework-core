<?php

declare(strict_types=1);

namespace Okarabudka\PhpMvcCore\Form;

use Okarabudka\PhpMvcCore\Application;
use Okarabudka\PhpMvcCore\Model;

class Form
{
    /** Name of the hidden field that carries the CSRF token; Application::run() checks it on every POST. */
    public const string CSRF_FIELD = '_csrf';

    /**
     * Prints the opening tag; forms that do not use GET also get the CSRF token field.
     */
    public static function begin(string $action, string $method): self
    {
        echo sprintf('<form action="%s" method="%s">', self::escape($action), self::escape($method));
        if (strtolower($method) !== 'get') {
            echo self::csrfField();
        }

        return new self();
    }

    /**
     * The hidden CSRF token field, for forms that are not opened with begin().
     */
    public static function csrfField(): string
    {
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            self::CSRF_FIELD,
            self::escape(Application::$app->session->csrfToken()),
        );
    }

    public static function end(): string
    {
        return '</form>';
    }

    public function field(Model $model, string $attribute): InputField
    {
        return new InputField($model, $attribute);
    }

    public function textareaField(Model $model, string $attribute): TextareaField
    {
        return new TextareaField($model, $attribute);
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
