<?php
declare(strict_types=1);

namespace app\controller;

use app\model\Order;

/** Ventes : le stock diminue, le total alimente le chiffre d'affaires. */
class SaleController extends OrderController
{
    protected function kind(): array
    {
        return [
            'type'       => Order::TYPE_SALE,
            'base'       => '/ventes',
            'title'      => 'Ventes',
            'label'      => 'Vente',
            'new'        => 'Nouvelle vente',
            'party'      => 'Client',
            'priceLabel' => 'Prix unitaire',
            'totalLabel' => "Chiffre d'affaires",
            'empty'      => 'Aucune vente pour le moment.',
            'saved'      => 'enregistrée',
            'cancelled'  => 'annulée',
            'stockNote'  => 'Le stock de chaque produit diminue de la quantité vendue.',
            'cancelNote' => 'Le stock de chaque produit remonte de la quantité vendue, et la vente sort du chiffre d\'affaires.',
        ];
    }
}
