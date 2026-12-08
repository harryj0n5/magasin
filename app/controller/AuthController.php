<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\LoginAttemptRepository;
use app\repository\UserRepository;
use app\service\AuthService;
use app\utils\Session;
use app\utils\ValidationException;

/** Inscription, connexion, déconnexion. */
class AuthController extends BaseController
{
    private function service(): AuthService
    {
        return new AuthService(new UserRepository($this->db()), new LoginAttemptRepository($this->db()));
    }

    public function registerForm(): void
    {
        if ($this->redirectIfLoggedIn()) {
            return;
        }
        $this->render('auth/register', ['title' => 'Inscription', 'errors' => [], 'old' => []]);
    }

    public function register(): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $input = $this->input();
        try {
            $this->service()->register($input);
        } catch (ValidationException $e) {
            // On réaffiche le formulaire avec les erreurs et les valeurs saisies (sauf les mots de passe).
            unset($input['password'], $input['password_confirm']);
            $this->render('auth/register', ['title' => 'Inscription', 'errors' => $e->errors(), 'old' => $input], 422);
            return;
        }
        Session::flash('success', 'Compte créé. Vous pouvez vous connecter.');
        $this->app->redirect('/login');
    }

    public function loginForm(): void
    {
        if ($this->redirectIfLoggedIn()) {
            return;
        }
        $this->render('auth/login', ['title' => 'Connexion', 'errors' => [], 'old' => []]);
    }

    public function login(): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $input = $this->input();
        try {
            $user = $this->service()->login($input, (string) $this->app->request()->ip);
        } catch (ValidationException $e) {
            unset($input['password']);
            $this->render('auth/login', ['title' => 'Connexion', 'errors' => $e->errors(), 'old' => $input], 422);
            return;
        }
        Session::regenerate();               // nouvel identifiant de session après connexion
        $_SESSION['user_id'] = $user->id;    // seul l'identifiant est gardé en session
        Session::flash('success', 'Bienvenue, ' . $user->name . ' !');
        $this->app->redirect('/dashboard');
    }

    /** Déconnexion : uniquement en POST (un simple lien GET ne doit pas pouvoir déconnecter). */
    public function logout(): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        Session::clear();
        Session::flash('info', 'Vous êtes déconnecté.');
        $this->app->redirect('/');
    }
}
