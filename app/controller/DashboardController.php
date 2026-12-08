<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\AuditRepository;
use app\repository\CategoryRepository;
use app\repository\OrderRepository;
use app\repository\ProductRepository;
use app\repository\StockMovementRepository;
use app\repository\UserRepository;
use app\service\OrderService;

/** Tableau de bord : chiffres de l'utilisateur connecté, et chiffres globaux en plus pour un administrateur. */
class DashboardController extends BaseController
{
    private const ALERT_LIMIT = 5;
    /** Périodes proposées pour l'activité (en jours). */
    public const PERIODS = [7, 30, 90];
    private const DEFAULT_PERIOD = 30;

    public function index(): void
    {
        $user = $this->requireUser();
        if (!$user) {
            return;
        }
        $products = new ProductRepository($this->db());

        // Période choisie : seule une valeur de la liste est acceptée.
        $period = (int) ($this->app->request()->query['periode'] ?? self::DEFAULT_PERIOD);
        if (!in_array($period, self::PERIODS, true)) {
            $period = self::DEFAULT_PERIOD;
        }

        $data = [
            'title'    => 'Tableau de bord',
            'mine'     => $products->stats((int) $user->id),
            'alerts'   => $products->findAlerts($user->isAdmin() ? null : (int) $user->id, self::ALERT_LIMIT),
            'alertTotal' => $products->countAlerts($user->isAdmin() ? null : (int) $user->id),
            'period'   => $period,
            'periods'  => self::PERIODS,
            'activity' => (new AuditRepository($this->db()))->productActivity($user->isAdmin() ? null : (int) $user->id, $period),
            'trade'    => (new OrderService(new OrderRepository($this->db()), $products, new StockMovementRepository($this->db()), new AuditRepository($this->db())))
                ->dashboard($user, $period),
            'asOf'     => gmdate('d/m/Y H:i') . ' UTC',
            'breadcrumbs' => [['Tableau de bord', null]],
        ];
        if ($user->isAdmin()) {
            $data['global']        = $products->stats(null);
            $data['userCount']     = (new UserRepository($this->db()))->count();
            $data['categoryCount'] = (new CategoryRepository($this->db()))->count();
        }
        $this->render('dashboard/index', $data);
    }
}
