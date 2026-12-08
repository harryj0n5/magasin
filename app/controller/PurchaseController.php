<?php
declare(strict_types=1);

namespace app\controller;

use app\model\Order;

/** Achats : le stock augmente, le total est une dépense d'approvisionnement. */
class PurchaseController extends OrderController
{
    protected function kind(): array
    {
        return [
            'type'       => Order::TYPE_PURCHASE,
            'base'       => '/achats',
            'title'      => 'Achats',
            'label'      => 'Achat',
            'new'        => 'Nouvel achat',
            'party'      => 'Fournisseur',
            'priceLabel' => 'Coût unitaire',
            'totalLabel' => "Total des achats",
            'empty'      => 'Aucun achat pour le moment.',
            'saved'      => 'enregistré',
            'cancelled'  => 'annulé',
            'stockNote'  => 'Le stock de chaque produit augmente de la quantité reçue.',
            'cancelNote' => 'Le stock de chaque produit baisse de la quantité reçue (possible seulement s\'il en reste assez), et l\'achat sort du total des dépenses.',
        ];
    }
}
