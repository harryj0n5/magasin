<?php
declare(strict_types=1);

namespace app\utils;

/** Session PHP + messages flash (affichés une seule fois). */
class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
            return;
        }
        ini_set('session.use_strict_mode', '1');   // refuse un identifiant de session inventé
        session_set_cookie_params([
            'httponly' => true,                    // cookie invisible pour le JavaScript
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }

    /** Nouvel identifiant de session (à appeler après connexion : évite la fixation de session). */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** Vide la session et change d'identifiant (déconnexion). */
    public static function clear(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    /** Ajoute un message flash. $type : success, error ou info. */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    /** Lit puis efface les messages flash. */
    public static function pullFlash(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }
}
