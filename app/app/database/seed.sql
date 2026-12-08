-- =====================================================================
--  DONNÉES DE DÉMO - Base App
--  Comptes de test :
--     admin@example.com  /  Admin123!   (rôle admin)
--     user@example.com   /  User1234!   (rôle user)
--  Les mots de passe ci-dessous sont des empreintes bcrypt, pas du clair.
-- =====================================================================
PRAGMA foreign_keys = ON;

INSERT INTO users (id, name, email, password_hash, role, email_verified_at, language, notifications) VALUES
 (1, 'Administrateur', 'admin@example.com', '$2y$10$eWl8VjJzq33azTEXXsJEVetzFk23CJkzFM1SNe5Q4UcAPG99rnZc2', 'admin', datetime('now'), 'fr', 1),
 (2, 'Utilisateur Démo', 'user@example.com', '$2y$10$ANn1aIgUPweBMa7G3PX2jOVLTPH/upuO6FVpU6GYv3NgFfUCXxc5C', 'user', datetime('now'), 'fr', 1);

INSERT INTO categories (id, name, description) VALUES
 (1, 'Informatique', 'Ordinateurs, périphériques et accessoires'),
 (2, 'Bureau', 'Fournitures et mobilier de bureau'),
 (3, 'Réseau', 'Câbles, routeurs et switchs'),
 (4, 'Audio', 'Casques, enceintes et micros');

INSERT INTO products (name, sku, description, price, stock, min_stock, category_id, owner_id, deleted_at, created_at, updated_at) VALUES
 ('Ordinateur portable 15"', 'PRD-001', 'Produit de démonstration : Ordinateur portable 15".', 150000, 3, 5, 1, 2, NULL, datetime('now','-6 days'), datetime('now','-6 days')),
 ('Souris sans fil', 'PRD-002', 'Produit de démonstration : Souris sans fil.', 12000, 2, 5, 1, 2, NULL, datetime('now','-74 days'), datetime('now','-74 days')),
 ('Clavier mécanique', 'PRD-003', 'Produit de démonstration : Clavier mécanique.', 5000, 8, 3, 1, 1, NULL, datetime('now','-11 days'), datetime('now','-11 days')),
 ('Écran 24 pouces', 'PRD-004', 'Produit de démonstration : Écran 24 pouces.', 320000, 40, 3, 1, 2, NULL, datetime('now','-30 days'), datetime('now','-30 days')),
 ('Clé USB 64 Go', 'PRD-005', 'Produit de démonstration : Clé USB 64 Go.', 12000, 40, 3, 1, 2, NULL, datetime('now','-72 days'), datetime('now','-72 days')),
 ('Disque SSD 512 Go', 'PRD-006', 'Produit de démonstration : Disque SSD 512 Go.', 12000, 8, 10, 1, 1, NULL, datetime('now','-80 days'), datetime('now','-80 days')),
 ('Webcam HD', 'PRD-007', 'Produit de démonstration : Webcam HD.', 5000, 40, 3, 1, 2, datetime('now','-0 days'), datetime('now','-28 days'), datetime('now','-28 days')),
 ('Chargeur USB-C', 'PRD-008', 'Produit de démonstration : Chargeur USB-C.', 25000, 15, 5, 1, 2, NULL, datetime('now','-18 days'), datetime('now','-18 days')),
 ('Hub USB 4 ports', 'PRD-009', 'Produit de démonstration : Hub USB 4 ports.', 12000, 15, 10, 1, 1, NULL, datetime('now','-23 days'), datetime('now','-23 days')),
 ('Tapis de souris', 'PRD-010', 'Produit de démonstration : Tapis de souris.', 12000, 8, 5, 1, 2, NULL, datetime('now','-12 days'), datetime('now','-12 days')),
 ('Ramette papier A4', 'PRD-011', 'Produit de démonstration : Ramette papier A4.', 12000, 0, 10, 2, 2, NULL, datetime('now','-26 days'), datetime('now','-26 days')),
 ('Stylos bleus (boîte)', 'PRD-012', 'Produit de démonstration : Stylos bleus (boîte).', 1200000, 40, 5, 2, 1, NULL, datetime('now','-59 days'), datetime('now','-59 days')),
 ('Classeur A4', 'PRD-013', 'Produit de démonstration : Classeur A4.', 1200000, 25, 5, 2, 2, NULL, datetime('now','-31 days'), datetime('now','-31 days')),
 ('Agrafeuse', 'PRD-014', 'Produit de démonstration : Agrafeuse.', 25000, 8, 3, 2, 2, NULL, datetime('now','-73 days'), datetime('now','-73 days')),
 ('Chaise de bureau', 'PRD-015', 'Produit de démonstration : Chaise de bureau.', 89000, 120, 5, 2, 1, NULL, datetime('now','-57 days'), datetime('now','-57 days')),
 ('Lampe de bureau', 'PRD-016', 'Produit de démonstration : Lampe de bureau.', 89000, 2, 3, 2, 2, NULL, datetime('now','-65 days'), datetime('now','-65 days')),
 ('Cahier 200 pages', 'PRD-017', 'Produit de démonstration : Cahier 200 pages.', 320000, 3, 5, 2, 2, NULL, datetime('now','-19 days'), datetime('now','-19 days')),
 ('Surligneurs (lot)', 'PRD-018', 'Produit de démonstration : Surligneurs (lot).', 1200000, 40, 3, 2, 1, NULL, datetime('now','-9 days'), datetime('now','-9 days')),
 ('Bureau 120 cm', 'PRD-019', 'Produit de démonstration : Bureau 120 cm.', 150000, 25, 10, 2, 2, datetime('now','-4 days'), datetime('now','-44 days'), datetime('now','-44 days')),
 ('Tableau blanc', 'PRD-020', 'Produit de démonstration : Tableau blanc.', 1200000, 120, 3, 2, 2, NULL, datetime('now','-11 days'), datetime('now','-11 days')),
 ('Câble Ethernet 5 m', 'PRD-021', 'Produit de démonstration : Câble Ethernet 5 m.', 89000, 120, 10, 3, 1, NULL, datetime('now','-8 days'), datetime('now','-8 days')),
 ('Routeur Wi-Fi 6', 'PRD-022', 'Produit de démonstration : Routeur Wi-Fi 6.', 5000, 15, 10, 3, 2, NULL, datetime('now','-73 days'), datetime('now','-73 days')),
 ('Switch 8 ports', 'PRD-023', 'Produit de démonstration : Switch 8 ports.', 1200000, 15, 10, 3, 2, NULL, datetime('now','-49 days'), datetime('now','-49 days')),
 ('Point d''accès Wi-Fi', 'PRD-024', 'Produit de démonstration : Point d''accès Wi-Fi.', 150000, 0, 5, 3, 1, NULL, datetime('now','-45 days'), datetime('now','-45 days')),
 ('Câble fibre 10 m', 'PRD-025', 'Produit de démonstration : Câble fibre 10 m.', 25000, 2, 5, 3, 2, NULL, datetime('now','-7 days'), datetime('now','-7 days')),
 ('Prise réseau murale', 'PRD-026', 'Produit de démonstration : Prise réseau murale.', 45000, 15, 3, 3, 2, NULL, datetime('now','-31 days'), datetime('now','-31 days')),
 ('Testeur de câble', 'PRD-027', 'Produit de démonstration : Testeur de câble.', 320000, 40, 5, 3, 1, NULL, datetime('now','-10 days'), datetime('now','-10 days')),
 ('Pince à sertir', 'PRD-028', 'Produit de démonstration : Pince à sertir.', 25000, 120, 5, 3, 2, NULL, datetime('now','-70 days'), datetime('now','-70 days')),
 ('Casque audio', 'PRD-029', 'Produit de démonstration : Casque audio.', 89000, 3, 5, 4, 2, NULL, datetime('now','-70 days'), datetime('now','-70 days')),
 ('Enceinte Bluetooth', 'PRD-030', 'Produit de démonstration : Enceinte Bluetooth.', 89000, 40, 5, 4, 1, NULL, datetime('now','-48 days'), datetime('now','-48 days')),
 ('Microphone USB', 'PRD-031', 'Produit de démonstration : Microphone USB.', 45000, 3, 3, 4, 2, datetime('now','-1 days'), datetime('now','-22 days'), datetime('now','-22 days')),
 ('Barre de son', 'PRD-032', 'Produit de démonstration : Barre de son.', 45000, 8, 3, 4, 2, NULL, datetime('now','-62 days'), datetime('now','-62 days')),
 ('Écouteurs filaires', 'PRD-033', 'Produit de démonstration : Écouteurs filaires.', 25000, 15, 5, 4, 1, NULL, datetime('now','-0 days'), datetime('now','-0 days')),
 ('Bras de micro', 'PRD-034', 'Produit de démonstration : Bras de micro.', 25000, 40, 10, 4, 2, NULL, datetime('now','-47 days'), datetime('now','-47 days'));

-- Historique de départ : une ligne « création » par produit
INSERT INTO audit_log (user_id, action, entity, entity_id, details, created_at)
SELECT owner_id, 'create', 'product', id, 'Produit créé (données de démo)', created_at FROM products;

-- Les produits déjà dans la corbeille ont aussi une ligne « suppression »
INSERT INTO audit_log (user_id, action, entity, entity_id, details, created_at)
SELECT owner_id, 'delete', 'product', id, 'Placé dans la corbeille', deleted_at FROM products WHERE deleted_at IS NOT NULL;
