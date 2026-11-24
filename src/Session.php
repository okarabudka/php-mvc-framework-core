<?php

declare(strict_types=1);

namespace Okarabudka\PhpMvcCore;

/**
 * Wraps $_SESSION. The cookie is HttpOnly and SameSite=Lax, and ids the server did not issue are rejected.
 * Flash messages set during one request are readable in the next one and then removed.
 */
class Session
{
    private const string FLASH_KEY = 'flash_messages';
    private const string CSRF_KEY = 'csrf_token';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'use_strict_mode' => true,
                'use_only_cookies' => true,
            ]);
        }

        $flashMessages = $this->flashMessages();
        foreach ($flashMessages as &$flashMessage) {
            $flashMessage['remove'] = true;
        }
        unset($flashMessage);
        $_SESSION[self::FLASH_KEY] = $flashMessages;
    }

    public function __destruct()
    {
        $_SESSION[self::FLASH_KEY] = array_filter(
            $this->flashMessages(),
            static fn(array $flashMessage): bool => !$flashMessage['remove'],
        );
    }

    /**
     * Moves the data to a new session id and deletes the old session, so a known id cannot be reused.
     */
    public function regenerateId(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * The synchronizer token for forms of this session, created on first use.
     */
    public function csrfToken(): string
    {
        $token = $_SESSION[self::CSRF_KEY] ?? null;
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $_SESSION[self::CSRF_KEY] = $token;
        }

        return $token;
    }

    public function isValidCsrfToken(string $token): bool
    {
        return $token !== '' && hash_equals($this->csrfToken(), $token);
    }

    public function setFlash(string $key, string $message): void
    {
        $flashMessages = $this->flashMessages();
        $flashMessages[$key] = ['remove' => false, 'value' => $message];
        $_SESSION[self::FLASH_KEY] = $flashMessages;
    }

    public function getFlash(string $key): ?string
    {
        return $this->flashMessages()[$key]['value'] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function get(string $key): mixed
    {
        return $_SESSION[$key] ?? null;
    }

    public function unset(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * @return array<string, array{remove: bool, value: string}>
     */
    private function flashMessages(): array
    {
        $flashMessages = $_SESSION[self::FLASH_KEY] ?? [];
        if (!is_array($flashMessages)) {
            return [];
        }

        $valid = [];
        foreach ($flashMessages as $key => $flashMessage) {
            if (is_array($flashMessage) && is_string($flashMessage['value'] ?? null)) {
                $valid[(string) $key] = ['remove' => ($flashMessage['remove'] ?? false) === true, 'value' => $flashMessage['value']];
            }
        }

        return $valid;
    }
}
