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
use app\utils\ValidationException;

/**
 * Produits : catalogue (utilisateur connecté), création, modification, suppression vers la corbeille.
 * Un utilisateur gère ses produits ; un administrateur gère ceux de tous (droits vérifiés dans ProductService).
 */
class ProductController extends BaseController
{
    private function service(): ProductService
    {
        $db = $this->db();
        return new ProductService(new ProductRepository($db), new CategoryRepository($db), new AuditRepository($db));
    }

    public function index(): void
    {
        if (!$this->requireUser()) {
            return;
        }
        $page = (int) ($this->app->request()->query['page'] ?? 1);
        $data = $this->service()->paginate($page);
        $this->render('products/index', ['title' => 'Produits'] + $data);
    }

    public function show(string $id): void
    {
        if (!$this->requireUser()) {
            return;
        }
        try {
            $product = $this->service()->get((int) $id);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        $this->render('products/show', ['title' => $product->name, 'product' => $product]);
    }

    public function createForm(): void
    {
        if (!$this->requireUser()) {
            return;
        }
        $this->renderForm('Nouveau produit', '/produits', null, [], []);
    }

    public function create(): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf()) {
            return;
        }
        $input = $this->input();
        try {
            $id = $this->service()->create($input, $user);
        } catch (ValidationException $e) {
            $this->renderForm('Nouveau produit', '/produits', null, $e->errors(), $input);
            return;
        }
        Session::flash('success', 'Produit créé.');
        $this->app->redirect('/produits/' . $id);
    }

    public function editForm(string $id): void
    {
        $user = $this->requireUser();
        if (!$user) {
            return;
        }
        try {
            $product = $this->service()->getEditable((int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        }
        // Valeurs de départ du formulaire = valeurs actuelles du produit.
        $this->renderForm('Modifier le produit', '/produits/' . $product->id . '/modifier', $product->id, [], [
            'name' => $product->name, 'sku' => $product->sku, 'description' => $product->description,
            'price' => $product->price, 'stock' => $product->stock, 'min_stock' => $product->minStock,
            'category_id' => $product->categoryId,
        ]);
    }

    public function update(string $id): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf()) {
            return;
        }
        $input = $this->input();
        try {
            $this->service()->update((int) $id, $input, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        } catch (ValidationException $e) {
            $this->renderForm('Modifier le produit', '/produits/' . (int) $id . '/modifier', (int) $id, $e->errors(), $input);
            return;
        }
        Session::flash('success', 'Produit modifié.');
        $this->app->redirect('/produits/' . (int) $id);
    }

    /** Page de confirmation (GET : n'efface rien, elle affiche seulement un formulaire POST). */
    public function deleteConfirm(string $id): void
    {
        $user = $this->requireUser();
        if (!$user) {
            return;
        }
        try {
            $product = $this->service()->getEditable((int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        }
        $this->render('products/delete', ['title' => 'Supprimer le produit', 'product' => $product]);
    }

    public function delete(string $id): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf()) {
            return;
        }
        try {
            $this->service()->delete((int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        }
        Session::flash('success', 'Produit déplacé dans la corbeille.');
        $this->app->redirect('/produits');
    }

    /** Affiche le formulaire commun création / modification (erreurs par champ + valeurs ressaisies). */
    private function renderForm(string $title, string $action, ?int $productId, array $errors, array $old): void
    {
        $this->render('products/form', [
            'title'      => $title,
            'action'     => $action,
            'productId'  => $productId,
            'errors'     => $errors,
            'old'        => $old,
            'categories' => $this->service()->categories(),
        ], $errors ? 422 : 200);
    }
}
