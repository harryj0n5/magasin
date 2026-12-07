<?php
declare(strict_types=1);

namespace app\service;

use app\model\LoginAttempt;
use app\model\User;
use app\repository\LoginAttemptRepository;
use app\repository\UserRepository;
use app\utils\ValidationException;

/** Règles métier de l'inscription et de la connexion. */
class AuthService
{
    /** Message volontairement identique que l'e-mail existe ou non (ne révèle rien). */
    private const BAD_CREDENTIALS = 'E-mail ou mot de passe incorrect.';

    /** Empreinte factice : on la vérifie quand l'e-mail est inconnu, pour que la réponse prenne le même temps. */
    private const DUMMY_HASH = '$2y$10$SfRdlfJB5uKuN9E5S5vZneQQEqZVo53NL/xQI8lZUIZR11agxreIa';

    private UserRepository $users;
    private LoginAttemptRepository $attempts;

    public function __construct(UserRepository $users, LoginAttemptRepository $attempts)
    {
        $this->users = $users;
        $this->attempts = $attempts;
    }

    /** Crée un compte (rôle 'user' imposé par la base) et renvoie son identifiant. */
    public function register(array $input): int
    {
        $name = trim((string) ($input['name'] ?? ''));
        $email = User::normalizeEmail((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $confirm = (string) ($input['password_confirm'] ?? '');

        $errors = [];

        $length = mb_strlen($name);
        if ($length < User::NAME_MIN || $length > User::NAME_MAX) {
            $errors['name'] = 'Le nom doit contenir entre ' . User::NAME_MIN . ' et ' . User::NAME_MAX . ' caractères.';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif ($this->users->findByEmail($email) !== null) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse.';
        }

        // Politique minimale : 8 caractères, au moins 1 lettre et 1 chiffre.
        if (strlen($password) < User::PASSWORD_MIN || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Le mot de passe doit contenir au moins ' . User::PASSWORD_MIN . ' caractères, dont une lettre et un chiffre.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }

        if ($errors) {
            throw new ValidationException($errors);
        }

        // Le mot de passe n'est jamais stocké en clair, seulement son empreinte.
        return $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT));
    }

    /** Vérifie les identifiants et renvoie l'utilisateur connecté. */
    public function login(array $input, string $ip): User
    {
        $email = User::normalizeEmail((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        $errors = [];
        if ($email === '') {
            $errors['email'] = 'Saisissez votre e-mail.';
        }
        if ($password === '') {
            $errors['password'] = 'Saisissez votre mot de passe.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        // Limite : 5 échecs en 15 minutes pour le même e-mail depuis la même IP.
        if ($this->attempts->countRecentFailures($email, $ip, LoginAttempt::WINDOW_MINUTES) >= LoginAttempt::MAX_FAILURES) {
            throw new ValidationException(['form' => 'Trop de tentatives. Réessayez dans ' . LoginAttempt::WINDOW_MINUTES . ' minutes.']);
        }

        $user = $this->users->findByEmail($email);
        $hash = $user !== null ? $user->passwordHash : self::DUMMY_HASH;

        if (!password_verify($password, $hash) || $user === null) {
            $this->attempts->recordFailure($email, $ip);
            throw new ValidationException(['form' => self::BAD_CREDENTIALS]);
        }

        $this->attempts->clearFailures($email, $ip);
        return $user;
    }
}
