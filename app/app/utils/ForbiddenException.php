<?php
declare(strict_types=1);

namespace app\utils;

/** Action interdite pour l'utilisateur connecté (rôle ou propriété insuffisants) : le contrôleur affiche une page 403. */
class ForbiddenException extends \RuntimeException
{
}
