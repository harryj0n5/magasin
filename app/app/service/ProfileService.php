<?php
declare(strict_types=1);

namespace app\service;

use app\model\User;
use app\repository\UserRepository;
use app\utils\ValidationException;

/** Règles métier du profil : nom, langue, notifications, mot de passe. Le rôle et l'e-mail ne changent pas ici. */
class ProfileService
{
    private UserRepository $users;

    public function __construct(UserRepository $users)
    {
        $this->users = $users;
    }

    public function update(User $user, array $input): void
    {
        $name = trim((string) ($input['name'] ?? ''));
        $language = (string) ($input['language'] ?? '');
        $notifications = !empty($input['notifications']);
        $errors = [];

        $len = mb_strlen($name);
        if ($len < User::NAME_MIN || $len > User::NAME_MAX) {
            $errors['name'] = 'Le nom doit contenir entre ' . User::NAME_MIN . ' et ' . User::NAME_MAX . ' caractères.';
        }
        if (!in_array($language, User::LANGUAGES, true)) {
            $errors['language'] = 'Langue non valide.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        $this->users->updateProfile((int) $user->id, $name, $language, $notifications);
    }

    public function changePassword(User $user, array $input): void
    {
        $current = (string) ($input['current_password'] ?? '');
        $new = (string) ($input['new_password'] ?? '');
        $confirm = (string) ($input['new_password_confirm'] ?? '');
        $errors = [];

        if (!password_verify($current, $user->passwordHash)) {
            $errors['current_password'] = 'Mot de passe actuel incorrect.';
        }
        if (!User::passwordIsValid($new)) {
            $errors['new_password'] = 'Le mot de passe doit contenir au moins ' . User::PASSWORD_MIN . ' caractères, dont une lettre et un chiffre.';
        } elseif ($new !== $confirm) {
            $errors['new_password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        $this->users->updatePasswordHash((int) $user->id, password_hash($new, PASSWORD_DEFAULT));
    }
}
