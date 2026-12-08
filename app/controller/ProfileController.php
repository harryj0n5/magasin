<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\UserRepository;
use app\service\ProfileService;
use app\utils\Session;
use app\utils\ValidationException;

/** Profil de l'utilisateur connecté : consultation, modification, changement de mot de passe. */
class ProfileController extends BaseController
{
    private function service(): ProfileService
    {
        return new ProfileService(new UserRepository($this->db()));
    }

    public function show(): void
    {
        if (!$this->requireUser()) {
            return;
        }
        $this->renderProfile([], [], []);
    }

    public function update(): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf()) {
            return;
        }
        $input = $this->input();
        try {
            $this->service()->update($user, $input);
        } catch (ValidationException $e) {
            $this->renderProfile($e->errors(), $input, []);
            return;
        }
        Session::flash('success', 'Profil mis à jour.');
        $this->app->redirect('/profil');
    }

    public function changePassword(): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf()) {
            return;
        }
        try {
            $this->service()->changePassword($user, $this->input());
        } catch (ValidationException $e) {
            $this->renderProfile([], [], $e->errors());   // on ne ré-affiche jamais un mot de passe
            return;
        }
        Session::regenerate();
        Session::flash('success', 'Mot de passe modifié.');
        $this->app->redirect('/profil');
    }

    private function renderProfile(array $errors, array $old, array $passwordErrors): void
    {
        $this->render('profile/show', [
            'title'          => 'Mon profil',
            'errors'         => $errors,
            'old'            => $old,
            'passwordErrors' => $passwordErrors,
            'breadcrumbs'    => [['Mon profil', null]],
        ], ($errors || $passwordErrors) ? 422 : 200);
    }
}
