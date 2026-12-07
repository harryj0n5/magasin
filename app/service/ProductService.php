<?php
declare(strict_types=1);

namespace app\service;

use app\model\Product;
use app\repository\CategoryRepository;
use app\repository\ProductRepository;
use app\utils\NotFoundException;
use app\utils\ValidationException;

/** Règles métier des produits : lecture paginée, validation, création, modification, suppression. */
class ProductService
{
    public const PER_PAGE = 10;

    private ProductRepository $products;
    private CategoryRepository $categories;

    public function __construct(ProductRepository $products, CategoryRepository $categories)
    {
        $this->products = $products;
        $this->categories = $categories;
    }

    /** Page courante de la liste + infos de pagination. */
    public function paginate(int $page): array
    {
        $total = $this->products->countActive();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);   // une page hors limites est ramenée dans [1, dernière page]

        return [
            'items' => $this->products->findPage(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    /** Un produit actif, sinon NotFoundException (page 404). */
    public function get(int $id): Product
    {
        $product = $this->products->findActive($id);
        if ($product === null) {
            throw new NotFoundException('Produit introuvable.');
        }
        return $product;
    }

    public function categories(): array
    {
        return $this->categories->all();
    }

    public function create(array $input, int $ownerId): int
    {
        $this->validate($input, null);
        return $this->products->create(Product::fromInput($input), $ownerId);
    }

    public function update(int $id, array $input): void
    {
        $this->get($id);                 // 404 si le produit n'existe pas
        $this->validate($input, $id);
        $this->products->update($id, Product::fromInput($input));
    }

    public function delete(int $id): void
    {
        $this->get($id);                 // 404 si le produit n'existe pas
        $this->products->softDelete($id);
    }

    /** Valide les données du formulaire (valeurs brutes). Lance ValidationException avec les erreurs par champ. */
    private function validate(array $input, ?int $exceptId): void
    {
        $name = trim((string) ($input['name'] ?? ''));
        $sku = Product::normalizeSku((string) ($input['sku'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));

        $errors = [];

        $len = mb_strlen($name);
        if ($len < Product::NAME_MIN || $len > Product::NAME_MAX) {
            $errors['name'] = 'Le nom doit contenir entre ' . Product::NAME_MIN . ' et ' . Product::NAME_MAX . ' caractères.';
        }

        $len = strlen($sku);
        if ($len < Product::SKU_MIN || $len > Product::SKU_MAX || !preg_match(Product::SKU_PATTERN, $sku)) {
            $errors['sku'] = 'Le SKU doit contenir de ' . Product::SKU_MIN . ' à ' . Product::SKU_MAX . ' caractères : lettres majuscules, chiffres, - ou _.';
        } elseif ($this->products->skuExists($sku, $exceptId)) {
            $errors['sku'] = 'Ce SKU est déjà utilisé.';
        }

        if (mb_strlen($description) > Product::DESCRIPTION_MAX) {
            $errors['description'] = 'La description est limitée à ' . Product::DESCRIPTION_MAX . ' caractères.';
        }

        // Prix, stock et seuil : entiers >= 0 (on vérifie le texte brut, car (int) "abc" vaudrait 0).
        $numbers = [
            'price'     => ['Le prix', Product::PRICE_MAX],
            'stock'     => ['Le stock', Product::STOCK_MAX],
            'min_stock' => ["Le seuil d'alerte", Product::STOCK_MAX],
        ];
        foreach ($numbers as $field => [$label, $max]) {
            $raw = trim((string) ($input[$field] ?? ''));
            if (!preg_match('/^[0-9]{1,12}$/', $raw) || (int) $raw > $max) {
                $errors[$field] = $label . ' doit être un entier compris entre 0 et ' . number_format($max, 0, ',', ' ') . '.';
            }
        }

        $categoryId = (int) ($input['category_id'] ?? 0);
        if ($categoryId <= 0 || !$this->categories->exists($categoryId)) {
            $errors['category_id'] = 'Choisissez une catégorie.';
        }

        if ($errors) {
            throw new ValidationException($errors);
        }
    }
}
