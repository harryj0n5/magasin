<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\CategoryRepository;
use app\repository\ProductRepository;
use app\repository\UserRepository;

/** Tableau de bord : chiffres de l'utilisateur connecté, et chiffres globaux en plus pour un administrateur. */
class DashboardController extends BaseController
{
    private const ALERT_LIMIT = 5;

    public function index(): void
    {
        $user = $this->requireUser();
        if (!$user) {
            return;
        }
        $products = new ProductRepository($this->db());

        $data = [
            'title'  => 'Tableau de bord',
            'mine'   => $products->stats((int) $user->id),
            'alerts' => $products->findAlerts($user->isAdmin() ? null : (int) $user->id, self::ALERT_LIMIT),
        ];
        if ($user->isAdmin()) {
            $data['global']     = $products->stats(null);
            $data['userCount']  = (new UserRepository($this->db()))->count();
            $data['categoryCount'] = (new CategoryRepository($this->db()))->count();
        }
        $this->render('dashboard/index', $data);
    }
}
