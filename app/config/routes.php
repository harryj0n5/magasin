<?php

use app\controller\AuthController;
use app\controller\CategoryController;
use app\controller\DashboardController;
use app\controller\ErrorController;
use app\controller\HomeController;
use app\controller\ProductController;
use app\controller\ProfileController;
use app\controller\PurchaseController;
use app\controller\SaleController;
use app\controller\TrashController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * Toutes les routes de l'application.
 * Règle : une route qui modifie des données est toujours en POST (jamais en GET).
 *
 * @var Router $router
 * @var Engine $app
 */

// Adresse inconnue -> page 404 personnalisée
$app->map('notFound', function () use ($app) {
	(new ErrorController($app))->notFound();
});

// Ce groupe applique les en-têtes de sécurité à toutes les routes
$router->group('', function (Router $router) {

	// Accueil
	$router->get('/', [ HomeController::class, 'index' ]);

	// Inscription, connexion, déconnexion
	$router->get('/register', [ AuthController::class, 'registerForm' ]);
	$router->post('/register', [ AuthController::class, 'register' ]);
	$router->get('/login', [ AuthController::class, 'loginForm' ]);
	$router->post('/login', [ AuthController::class, 'login' ]);
	$router->post('/logout', [ AuthController::class, 'logout' ]);

	// Mot de passe oublié et vérification de l'e-mail (les jetons sont 64 caractères hexadécimaux)
	$router->get('/mot-de-passe-oublie', [ AuthController::class, 'forgotForm' ]);
	$router->post('/mot-de-passe-oublie', [ AuthController::class, 'forgot' ]);
	$router->get('/reinitialiser/@token:[a-f0-9]{64}', [ AuthController::class, 'resetForm' ]);
	$router->post('/reinitialiser/@token:[a-f0-9]{64}', [ AuthController::class, 'reset' ]);
	$router->get('/verification/@token:[a-f0-9]{64}', [ AuthController::class, 'verifyForm' ]);
	$router->post('/verification/@token:[a-f0-9]{64}', [ AuthController::class, 'verify' ]);
	$router->post('/verification/renvoyer', [ AuthController::class, 'resendVerification' ]);

	// Tableau de bord et profil (utilisateur connecté)
	$router->get('/dashboard', [ DashboardController::class, 'index' ]);
	$router->get('/profil', [ ProfileController::class, 'show' ]);
	$router->post('/profil', [ ProfileController::class, 'update' ]);
	$router->post('/profil/mot-de-passe', [ ProfileController::class, 'changePassword' ]);

	// Produits (l'identifiant doit être un nombre, sinon c'est une 404)
	$router->get('/produits', [ ProductController::class, 'index' ]);
	$router->get('/produits/nouveau', [ ProductController::class, 'createForm' ]);
	$router->post('/produits', [ ProductController::class, 'create' ]);
	$router->get('/produits/@id:[0-9]+', [ ProductController::class, 'show' ]);
	$router->get('/produits/@id:[0-9]+/modifier', [ ProductController::class, 'editForm' ]);
	$router->post('/produits/@id:[0-9]+/modifier', [ ProductController::class, 'update' ]);
	$router->get('/produits/@id:[0-9]+/supprimer', [ ProductController::class, 'deleteConfirm' ]);
	$router->post('/produits/@id:[0-9]+/supprimer', [ ProductController::class, 'delete' ]);

	// Ventes (le stock diminue) et achats (le stock augmente). On n'efface jamais : on annule (confirmation puis POST).
	foreach ([ '/ventes' => SaleController::class, '/achats' => PurchaseController::class ] as $path => $controller) {
		$router->get($path, [ $controller, 'index' ]);
		$router->get($path . '/nouveau', [ $controller, 'createForm' ]);
		$router->post($path, [ $controller, 'create' ]);
		$router->get($path . '/@id:[0-9]+', [ $controller, 'show' ]);
		$router->get($path . '/@id:[0-9]+/annuler', [ $controller, 'cancelConfirm' ]);
		$router->post($path . '/@id:[0-9]+/annuler', [ $controller, 'cancel' ]);
	}

	// Corbeille : celle de l'utilisateur (admin : celle de tous). La purge est réservée à l'admin.
	$router->get('/corbeille', [ TrashController::class, 'index' ]);
	$router->post('/corbeille/@id:[0-9]+/restaurer', [ TrashController::class, 'restore' ]);
	$router->get('/corbeille/@id:[0-9]+/purger', [ TrashController::class, 'purgeConfirm' ]);
	$router->post('/corbeille/@id:[0-9]+/purger', [ TrashController::class, 'purge' ]);

	// Catégories : administrateur uniquement
	$router->get('/categories', [ CategoryController::class, 'index' ]);
	$router->get('/categories/nouveau', [ CategoryController::class, 'createForm' ]);
	$router->post('/categories', [ CategoryController::class, 'create' ]);
	$router->get('/categories/@id:[0-9]+/modifier', [ CategoryController::class, 'editForm' ]);
	$router->post('/categories/@id:[0-9]+/modifier', [ CategoryController::class, 'update' ]);
	$router->get('/categories/@id:[0-9]+/supprimer', [ CategoryController::class, 'deleteConfirm' ]);
	$router->post('/categories/@id:[0-9]+/supprimer', [ CategoryController::class, 'delete' ]);

}, [ SecurityHeadersMiddleware::class ]);
