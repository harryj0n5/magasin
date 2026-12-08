<?php
declare(strict_types=1);

namespace app\controller;

use app\model\Order;
use app\model\OrderFilter;
use app\repository\AuditRepository;
use app\repository\OrderRepository;
use app\repository\ProductRepository;
use app\repository\StockMovementRepository;
use app\service\OrderService;
use app\utils\NotFoundException;
use app\utils\Session;
use app\utils\ValidationException;

/**
 * Socle commun des ventes et des achats : liste, détail, création, annulation.
 * Les deux écrans sont identiques ; seuls les libellés et le sens du stock changent (voir kind()).
 */
abstract class OrderController extends BaseController
{
    /** Libellés et adresses de ce type d'opération (utilisés par les vues partagées orders/*). */
    abstract protected function kind(): array;

    private function type(): string
    {
        return $this->kind()['type'];
    }

    private function service(): OrderService
    {
        $db = $this->db();
        return new OrderService(new OrderRepository($db), new ProductRepository($db), new StockMovementRepository($db), new AuditRepository($db));
    }

    /** Adresse de la liste avec la dernière recherche et les filtres de l'utilisateur (« Retour à la liste »). */
    private function listUrl(): string
    {
        $query = (string) ($_SESSION['orders_list_' . $this->type()] ?? '');
        return $this->kind()['base'] . ($query !== '' ? '?' . $query : '');
    }

    public function index(): void
    {
        $user = $this->requireUser();
        if (!$user) {
            return;
        }
        $kind = $this->kind();
        $filter = OrderFilter::fromQuery($this->type(), $this->app->request()->query->getData());
        $data = $this->service()->search($filter, $user);
        $_SESSION['orders_list_' . $this->type()] = http_build_query($filter->toQuery());
        $this->render('orders/index', ['title' => $kind['title'], 'kind' => $kind, 'breadcrumbs' => [[$kind['title'], null]]] + $data);
    }

    public function show(string $id): void
    {
        $user = $this->requireUser();
        if (!$user) {
            return;
        }
        $kind = $this->kind();
        try {
            $order = $this->service()->get($this->type(), (int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        $this->render('orders/show', [
            'title'       => $kind['label'] . ' ' . $order->reference(),
            'kind'        => $kind,
            'order'       => $order,
            'listUrl'     => $this->listUrl(),
            'breadcrumbs' => [[$kind['title'], $this->listUrl()], [$order->reference(), null]],
        ]);
    }

    public function createForm(): void
    {
        if (!$this->requireUser()) {
            return;
        }
        // /ventes/nouveau?produit=12 : la première ligne est déjà remplie (lien « Vendre » / « Réapprovisionner »).
        $old = ['party_name' => '', 'lines' => []];
        $product = (string) ($this->app->request()->query['produit'] ?? '');
        if (preg_match('/^[0-9]{1,12}$/', $product)) {
            $old['lines'][0] = ['product_id' => $product, 'quantity' => '1', 'unit_price' => ''];
        }
        $this->renderForm([], $old);
    }

    public function create(): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf()) {
            return;
        }
        $kind = $this->kind();
        $input = $this->input();

        // Formulaire déjà envoyé (double clic, retour arrière puis renvoi) : on ne crée pas une deuxième opération.
        if (!$this->tokenIsValid($input['_once'] ?? null)) {
            Session::flash('info', 'Ce formulaire a déjà été envoyé : aucune opération en double n\'a été créée.');
            $this->app->redirect($this->listUrl());
            return;
        }
        try {
            $result = $this->service()->create($this->type(), $input, $user);
        } catch (ValidationException $e) {
            $this->renderForm($e->errors(), $this->cleanOld($input));
            return;
        }
        $this->useToken((string) $input['_once']);

        Session::flash('success', $kind['label'] . ' ' . Order::referenceFor($this->type(), $result['id']) . ' ' . $kind['saved'] . '.');
        if ($result['alerts']) {
            Session::flash('info', 'Stock faible ou en rupture : ' . implode(', ', $result['alerts']) . '.');
        }
        $this->app->redirect($kind['base'] . '/' . $result['id']);
    }

    /** Page de confirmation (GET : n'annule rien, elle affiche seulement un formulaire POST). */
    public function cancelConfirm(string $id): void
    {
        $user = $this->requireUser();
        if (!$user) {
            return;
        }
        $kind = $this->kind();
        try {
            $order = $this->service()->get($this->type(), (int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        if ($order->isCancelled()) {
            Session::flash('info', 'Cette opération est déjà annulée.');
            $this->app->redirect($kind['base'] . '/' . $order->id);
            return;
        }
        $this->render('orders/cancel', [
            'title'       => 'Annuler ' . $order->reference(),
            'kind'        => $kind,
            'order'       => $order,
            'breadcrumbs' => [[$kind['title'], $this->listUrl()], [$order->reference(), $kind['base'] . '/' . $order->id], ['Annuler', null]],
        ]);
    }

    public function cancel(string $id): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf()) {
            return;
        }
        $kind = $this->kind();
        try {
            $this->service()->cancel($this->type(), (int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ValidationException $e) {
            $errors = $e->errors();
            Session::flash('error', (string) (reset($errors) ?: 'Annulation impossible.'));
            $this->app->redirect($kind['base'] . '/' . (int) $id);
            return;
        }
        Session::flash('success', $kind['label'] . ' ' . Order::referenceFor($this->type(), (int) $id) . ' ' . $kind['cancelled'] . ' : le stock a été corrigé.');
        $this->app->redirect($kind['base'] . '/' . (int) $id);
    }

    /** Formulaire de création (erreurs par champ + valeurs ressaisies). */
    private function renderForm(array $errors, array $old): void
    {
        $user = $this->currentUser();
        $kind = $this->kind();
        $token = (string) ($old['_once'] ?? '');
        if (!$this->tokenIsValid($token)) {
            $token = $this->issueToken();
        }
        $this->render('orders/form', [
            'title'       => $kind['new'],
            'kind'        => $kind,
            'errors'      => $errors,
            'old'         => $old,
            'token'       => $token,
            'products'    => $this->service()->selectableProducts($user),
            'listUrl'     => $this->listUrl(),
            'maxLines'    => Order::MAX_LINES,
            'breadcrumbs' => [[$kind['title'], $this->listUrl()], [$kind['new'], null]],
        ], $errors ? 422 : 200);
    }

    /** Valeurs à réafficher après une erreur : uniquement des textes (un champ falsifié ne casse pas la page). */
    private function cleanOld(array $input): array
    {
        $text = static function ($value): string {
            return is_scalar($value) ? (string) $value : '';
        };
        $old = ['party_name' => $text($input['party_name'] ?? ''), '_once' => $text($input['_once'] ?? ''), 'lines' => []];
        $lines = is_array($input['lines'] ?? null) ? array_slice($input['lines'], 0, Order::MAX_LINES, true) : [];
        foreach ($lines as $i => $row) {
            if (is_array($row) && (int) $i >= 0 && (int) $i < Order::MAX_LINES) {
                $old['lines'][(int) $i] = [
                    'product_id' => $text($row['product_id'] ?? ''),
                    'quantity'   => $text($row['quantity'] ?? ''),
                    'unit_price' => $text($row['unit_price'] ?? ''),
                ];
            }
        }
        ksort($old['lines']);
        return $old;
    }

    // ---- jeton « une seule fois » : protège contre le double envoi (les 20 derniers jetons sont gardés en session)

    private function issueToken(): string
    {
        $token = bin2hex(random_bytes(16));
        $tokens = $_SESSION['order_tokens'] ?? [];
        $tokens[$token] = time();
        $_SESSION['order_tokens'] = array_slice($tokens, -20, null, true);
        return $token;
    }

    private function tokenIsValid($token): bool
    {
        return is_string($token) && isset($_SESSION['order_tokens'][$token]);
    }

    private function useToken(string $token): void
    {
        unset($_SESSION['order_tokens'][$token]);
    }
}
