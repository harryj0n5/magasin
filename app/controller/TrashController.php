<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\AuditRepository;
use app\repository\CategoryRepository;
use app\repository\ProductRepository;
use app\service\ProductService;
use app\utils\ForbiddenException;
use app\utils\NotFoundException;
use app\utils\Session;

/**
 * Corbeille des produits.
 * Utilisateur : sa corbeille, restauration de ses produits.
 * Administrateur : corbeille de tous, restauration et purge définitive.
 */
class TrashController extends BaseController
{
    private function service(): ProductService
    {
        $db = $this->db();
        return new ProductService(new ProductRepository($db), new CategoryRepository($db), new AuditRepository($db));
    }

    public function index(): void
    {
        $user = $this->requireUser();
        if (!$user) {
            return;
        }
        $page = (int) ($this->app->request()->query['page'] ?? 1);
        $this->render('trash/index', ['title' => 'Corbeille', 'breadcrumbs' => [['Produits', '/produits'], ['Corbeille', null]]] + $this->service()->trash($user, $page));
    }

    public function restore(string $id): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf()) {
            return;
        }
        try {
            $this->service()->restore((int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        }
        Session::flash('success', 'Produit restauré.');
        $this->app->redirect('/corbeille');
    }

    /** Page de confirmation de la purge (admin) : n'efface rien. */
    public function purgeConfirm(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }
        try {
            $product = $this->service()->getTrashed((int) $id);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        $this->render('trash/purge', ['title' => 'Supprimer définitivement', 'product' => $product, 'breadcrumbs' => [['Produits', '/produits'], ['Corbeille', '/corbeille'], ['Supprimer définitivement', null]]]);
    }

    public function purge(string $id): void
    {
        $user = $this->requireAdmin();
        if (!$user || !$this->checkCsrf()) {
            return;
        }
        try {
            $this->service()->purge((int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        }
        Session::flash('success', 'Produit supprimé définitivement.');
        $this->app->redirect('/corbeille');
    }
}
