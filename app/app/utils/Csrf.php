<?php
declare(strict_types=1);

namespace app\utils;

/** Jeton CSRF : prouve qu'un formulaire POST vient bien de notre site. */
class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    /** Champ caché à mettre dans chaque formulaire POST. */
    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function isValid($sent): bool
    {
        return is_string($sent) && $sent !== '' && hash_equals(self::token(), $sent);
    }
}
