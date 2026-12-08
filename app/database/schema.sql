-- =====================================================================
--  SCHEMA SQLITE3 - Base App
--  Ce fichier crée toutes les tables, contraintes et index.
--  Exécution :  php app/database/init_db.php          (crée / complète)
--               php app/database/init_db.php --fresh  (repart de zéro)
--  Ou à la main : sqlite3 app/database.sqlite < app/database/schema.sql
-- =====================================================================
-- SQLite n'active pas les clés étrangères par défaut : à répéter à
-- chaque connexion (c'est fait aussi dans app/config/wiring.php).
PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------------
-- BESOIN 1 & 2 & 9 : AUTHENTIFICATION / AUTORISATION / PROFIL
-- ---------------------------------------------------------------------
CREATE TABLE
    IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE COLLATE NOCASE,
        password_hash TEXT NOT NULL, -- jamais de mot de passe en clair
        role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('admin', 'user')), -- rôle décidé côté serveur
        email_verified_at TEXT, -- NULL = adresse non vérifiée
        language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
        notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
        created_at TEXT NOT NULL DEFAULT (datetime ('now')),
        updated_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

-- Jetons à usage unique (réinitialisation du mot de passe, vérification e-mail).
-- On ne stocke que l'empreinte SHA-256 du jeton, jamais le jeton lui-même.
CREATE TABLE
    IF NOT EXISTS user_tokens (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
        type TEXT NOT NULL CHECK (type IN ('password_reset', 'email_verify')),
        token_hash TEXT NOT NULL UNIQUE,
        expires_at TEXT NOT NULL, -- tout jeton expire
        used_at TEXT,
        created_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

CREATE INDEX IF NOT EXISTS idx_user_tokens_user ON user_tokens (user_id, type);

-- Limite de tentatives de connexion.
CREATE TABLE
    IF NOT EXISTS login_attempts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL COLLATE NOCASE,
        ip_address TEXT NOT NULL,
        success INTEGER NOT NULL DEFAULT 0 CHECK (success IN (0, 1)),
        attempted_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

CREATE INDEX IF NOT EXISTS idx_login_attempts ON login_attempts (email, ip_address, attempted_at);

-- ---------------------------------------------------------------------
-- DONNÉES MÉTIER : catégories et produits
-- ---------------------------------------------------------------------
CREATE TABLE
    IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE COLLATE NOCASE,
        description TEXT,
        created_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

CREATE TABLE
    IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        sku TEXT NOT NULL UNIQUE COLLATE NOCASE, -- référence unique
        description TEXT,
        price INTEGER NOT NULL DEFAULT 0 CHECK (price >= 0), -- en Ariary (entier)
        stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
        min_stock INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0), -- seuil d'alerte
        -- RESTRICT : impossible de supprimer une catégorie ou un utilisateur
        -- encore référencé -> pas de données orphelines, pas de cascade surprise.
        category_id INTEGER NOT NULL REFERENCES categories (id) ON DELETE RESTRICT,
        owner_id INTEGER NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
        -- BESOIN 7 : suppression logique. NULL = actif, date = dans la corbeille.
        deleted_at TEXT,
        created_at TEXT NOT NULL DEFAULT (datetime ('now')),
        updated_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

-- BESOIN 4 : index pour que liste, tri, filtre et recherche restent rapides.
CREATE INDEX IF NOT EXISTS idx_products_deleted ON products (deleted_at);

CREATE INDEX IF NOT EXISTS idx_products_category ON products (category_id);

CREATE INDEX IF NOT EXISTS idx_products_owner ON products (owner_id);

CREATE INDEX IF NOT EXISTS idx_products_name ON products (name);

CREATE INDEX IF NOT EXISTS idx_products_created ON products (created_at);

-- ---------------------------------------------------------------------
-- BESOIN 5 & 7 : historique (détail) et journal des actions (suppression)
-- ---------------------------------------------------------------------
CREATE TABLE
    IF NOT EXISTS audit_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER REFERENCES users (id) ON DELETE SET NULL,
        action TEXT NOT NULL, -- create, update, delete, restore, purge...
        entity TEXT NOT NULL, -- product, category...
        entity_id INTEGER NOT NULL,
        details TEXT,
        created_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

CREATE INDEX IF NOT EXISTS idx_audit_entity ON audit_log (entity, entity_id, created_at);

-- ---------------------------------------------------------------------
-- VENTES ET ACHATS : une table d'en-têtes (orders) + une table de lignes.
--   type = 'sale'     : vente  (le stock DIMINUE, le total alimente le chiffre d'affaires)
--   type = 'purchase' : achat  (le stock AUGMENTE, le total est une dépense)
-- Une commande n'est jamais effacée : on l'ANNULE (cancelled_at), ce qui
-- remet le stock en place et la retire du chiffre d'affaires (BESOIN 7).
-- ---------------------------------------------------------------------
CREATE TABLE
    IF NOT EXISTS orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        type TEXT NOT NULL CHECK (type IN ('sale', 'purchase')),
        party_name TEXT, -- client (vente) ou fournisseur (achat), facultatif
        total INTEGER NOT NULL DEFAULT 0 CHECK (total >= 0), -- en Ariary, somme des lignes
        user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
        cancelled_at TEXT, -- NULL = valide, date = annulée
        cancelled_by INTEGER REFERENCES users (id) ON DELETE SET NULL,
        created_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

CREATE INDEX IF NOT EXISTS idx_orders_type_date ON orders (type, created_at);

CREATE INDEX IF NOT EXISTS idx_orders_user ON orders (user_id, type, created_at);

-- Les lignes gardent le NOM, le SKU et le PRIX du moment : l'historique reste lisible
-- même si le produit change de prix, est renommé ou supprimé définitivement
-- (SET NULL : pas de ligne orpheline qui bloque la purge, pas de cascade qui efface des ventes).
CREATE TABLE
    IF NOT EXISTS order_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id INTEGER NOT NULL REFERENCES orders (id) ON DELETE CASCADE,
        product_id INTEGER REFERENCES products (id) ON DELETE SET NULL,
        product_name TEXT NOT NULL,
        sku TEXT NOT NULL,
        quantity INTEGER NOT NULL CHECK (quantity > 0),
        unit_price INTEGER NOT NULL CHECK (unit_price >= 0), -- prix de vente ou coût d'achat
        line_total INTEGER NOT NULL CHECK (line_total >= 0)
    );

CREATE INDEX IF NOT EXISTS idx_order_items_order ON order_items (order_id);

CREATE INDEX IF NOT EXISTS idx_order_items_product ON order_items (product_id);

-- Journal des mouvements de stock : chaque variation est expliquée (qui, quand, pourquoi)
-- et garde le stock obtenu, pour pouvoir vérifier les chiffres a posteriori.
CREATE TABLE
    IF NOT EXISTS stock_movements (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        product_id INTEGER NOT NULL REFERENCES products (id) ON DELETE CASCADE,
        type TEXT NOT NULL CHECK (type IN ('initial', 'sale', 'purchase', 'sale_cancel', 'purchase_cancel', 'adjustment')),
        quantity INTEGER NOT NULL, -- variation signée : -3 = trois unités sorties
        stock_after INTEGER NOT NULL CHECK (stock_after >= 0),
        order_id INTEGER REFERENCES orders (id) ON DELETE SET NULL,
        user_id INTEGER REFERENCES users (id) ON DELETE SET NULL,
        created_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

CREATE INDEX IF NOT EXISTS idx_stock_movements_product ON stock_movements (product_id, created_at);
