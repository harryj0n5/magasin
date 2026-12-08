<?php
declare(strict_types=1);

namespace app\controller;

/** Page d'accueil publique. */
class HomeController extends BaseController
{
    public function index(): void
    {
        // Un utilisateur connecté arrive directement sur le catalogue (pas sur le tableau de bord).
        if ($this->currentUser() !== null) {
            $this->app->redirect('/produits');
            return;
        }
        $this->render('home', ['title' => 'Accueil']);
    }
}
