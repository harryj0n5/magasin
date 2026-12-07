# Tsenako — Tâches et répartition du binôme

> **Tsenako** (« mon marché ») : application web de gestion de commerce (clients, produits, stock) en PHP / FlightPHP v3 / SQLite (PDO).
> Source : `description_projet.md` (architecture modèle → repository → service → contrôleur → vue) et `Flightphp-Avancement-20260712.md` (9 étapes de suivi).

| Sigle | Membre | Identifiant | Dominante |
|---|---|---|---|
| **M1** | ETU 1 (ETU003922) | harryj0n5 | Données, logique métier, droits d'accès |
| **M2** | ETU 2 (ETU004145) | zenoxys-k | Authentification, vues, interface |

Règle commune : chaque tâche = une branche `feature/<id-tâche>-<sujet>`, un commit lisible, une relecture par l'autre membre avant fusion dans `main`. Cocher la tâche ici et dans le fichier d'avancement quand elle est terminée.

---

## Partie A — Liste globale des tâches (jalon de séance, étapes 1 à 9)

### Étape 1 — Organisation du binôme

| ID | Tâche | Détail / livrable | Resp. |
|---|---|---|---|
| T1.1 | Valider contexte et nom | Contexte « magasin », nom du projet **Tsenako** ; reporter dans le fichier d'avancement | M1 + M2 |
| T1.2 | Créer le dépôt Git partagé | Dépôt `harryj0n5/magasin`, ajouter `zenoxys-k` comme collaborateur, premier commit | M1 |
| T1.3 | Écrire le `.gitignore` | Au minimum `vendor/`, plus `app/config/config.php`, `*.sqlite`, `*.log` | M2 |
| T1.4 | Écrire les règles de travail | Fichier `CONTRIBUTING.md` : branches, format des messages de commit (`feat:`, `fix:`, `docs:`), relecture croisée | M2 |

### Étape 2 — Environnement

| ID | Tâche | Détail / livrable | Resp. |
|---|---|---|---|
| T2.1 | Installer PHP et Composer | PHP ≥ 7.4 ; noter les versions (`php -v`, `composer -V`) | M1 + M2 |
| T2.2 | Vérifier `pdo_sqlite` | `php -m` doit lister `pdo_sqlite` et `sqlite3` ; activer dans `php.ini` sinon | M1 + M2 |
| T2.3 | Comparer les environnements | Tableau des versions des deux postes dans le journal ; corriger les écarts | M1 |
| T2.4 | Documenter les problèmes rencontrés | Difficultés et solutions dans le fichier d'avancement | M2 |

### Étape 3 — Premier « Hello » avec Flight

| ID | Tâche | Détail / livrable | Resp. |
|---|---|---|---|
| T3.1 | Installer FlightPHP | `composer require flightphp/core` ; choisir minimal ou squelette | M1 |
| T3.2 | Première route | `GET /` renvoie « Hello Tsenako » via `public/index.php` ; test avec `php -S localhost:8000 -t public` | M1 |
| T3.3 | Créer l'arborescence en couches | `app/model`, `repository`, `service`, `controller`, `middlewares`, `views`, `utils`, `config`, `database`, `public/assets` | M2 |
| T3.4 | Expliquer le chemin d'une requête | 3 lignes : navigateur → `index.php` → routes → contrôleur → vue → réponse | M2 |

### Étape 4 — Cahier des charges et recherche

| ID | Tâche | Détail / livrable | Resp. |
|---|---|---|---|
| T4.1 | Lire le cahier des charges | Lecture par les deux ; lister les questions pour l'enseignant | M1 + M2 |
| T4.2 | Définir rôles et droits | Tableau Visiteur / Utilisateur / Gestionnaire / Administrateur | M2 |
| T4.3 | Pistes de recherche (1re moitié) | Réponses en 3 à 5 lignes avec source, pistes impaires | M1 |
| T4.4 | Pistes de recherche (2e moitié) | Idem, pistes paires | M2 |

### Étape 5 — Modèle de données et base SQLite

| ID | Tâche | Détail / livrable | Resp. |
|---|---|---|---|
| T5.1 | Définir attributs, types, clés, contraintes | Pour chaque entité : `users`, `clients`, `categories`, `products`, `audit_log`, `user_tokens`, `login_attempts` | M1 + M2 |
| T5.2 | `schema.sql` — cœur métier | Tables `users`, `categories`, `products` (SKU unique, prix/stock/seuil ≥ 0, `deleted_at`, FK `ON DELETE RESTRICT`), `audit_log` | M1 |
| T5.3 | `schema.sql` — clients et sécurité | Tables `clients`, `user_tokens`, `login_attempts`, index utiles, rôles autorisés par `CHECK` | M2 |
| T5.4 | Schéma du modèle | Image ou fichier (`docs/modele.png` ou Mermaid) ajouté au dépôt | M2 |
| T5.5 | `seed.sql` | 1 admin, 1 gestionnaire, 1 utilisateur, 4 catégories, ~20 clients, ~30 produits (cas normal, faible, nul, corbeille) | M2 |
| T5.6 | Script `init_db.php` | Crée la base depuis `schema.sql` + `seed.sql`, active `PRAGMA foreign_keys`, option `--fresh` | M1 |
| T5.7 | Connexion PDO | Classe/fonction de connexion, mode d'erreur exception, fetch assoc ; test de lecture | M1 |

### Étape 6 — Première entité de bout en bout : clients

| ID | Tâche | Détail / livrable | Resp. |
|---|---|---|---|
| T6.1 | Modèle `Client` + `ClientRepository` | Requêtes préparées : find, list, count, insert, update, delete | M1 |
| T6.2 | `ClientService` | Règles métier, validation, exceptions applicatives | M1 |
| T6.3 | Liste + pagination | Route `GET /clients`, paramètres `page` et `per_page`, SQL `LIMIT/OFFSET`, liens de pagination | M1 |
| T6.4 | Détail + page 404 | `GET /clients/{id}` ; identifiant inexistant → 404 personnalisée | M1 |
| T6.5 | Création avec validation serveur | `GET/POST /clients/new` ; erreurs par champ, valeurs ressaisies, e-mail/téléphone valides | M2 |
| T6.6 | Modification | `GET/POST /clients/{id}/edit` préremplie, mêmes validations | M2 |
| T6.7 | Suppression avec confirmation | Page ou modale de confirmation, suppression en POST | M2 |
| T6.8 | Vues et layout commun | `layout.php`, vues `clients/index`, `show`, `form`, `404` | M2 |

### Étape 7 — Authentification et rôles

| ID | Tâche | Détail / livrable | Resp. |
|---|---|---|---|
| T7.1 | Inscription | `GET/POST /register` ; politique : 8 caractères min., 1 lettre, 1 chiffre ; rôle attribué côté serveur (jamais lu depuis le formulaire) | M2 |
| T7.2 | Connexion avec mot de passe haché | `password_hash` / `password_verify`, message d'échec neutre, régénération de session | M2 |
| T7.3 | Déconnexion | `POST /logout`, destruction de session | M2 |
| T7.4 | Limitation des tentatives | 5 échecs / 15 min par e-mail et IP via `login_attempts` | M2 |
| T7.5 | Middleware d'authentification | Groupes de routes protégés, redirection vers `/login` en mémorisant l'URL interne demandée | M1 |
| T7.6 | Middleware de rôle | Contrôle admin / gestionnaire ; erreur 403 | M1 |
| T7.7 | Droits sur chaque route | Tableau route → rôle autorisé ; vérification côté service, pas seulement côté vue | M1 |
| T7.8 | Protection CSRF | Jeton en session, champ caché dans chaque formulaire, contrôle avant toute mutation | M1 |
| T7.9 | Test de sécurité | Ex. : changer l'identifiant dans l'URL, accéder à `/clients/new` sans connexion ; consigner le résultat | M1 + M2 |

### Étape 8 — Maquettes et retours visuels

| ID | Tâche | Détail / livrable | Resp. |
|---|---|---|---|
| T8.1 | Croquis des écrans principaux | Accueil, connexion, liste clients, formulaire, détail ; fichiers dans `docs/maquettes/` | M2 |
| T8.2 | Messages flash | Succès / erreur / information avec libellé et icône | M1 |
| T8.3 | État « liste vide » | Message et bouton d'action quand aucun client | M1 |
| T8.4 | Feuille CSS | `public/assets/css/app.css` : palette, polices, cartes, tableaux défilants, formulaires, responsive | M2 |
| T8.5 | Indicateur de chargement | `public/assets/js/app.js` : bouton désactivé + libellé « Envoi… » après soumission (anti double envoi) | M2 |

### Étape 9 — Jalon de fin de séance

| ID | Tâche | Détail / livrable | Resp. |
|---|---|---|---|
| T9.1 | Nettoyer le dépôt | Historique lisible, pas de fichiers parasites | M1 |
| T9.2 | `README` | Installation et lancement (`php app/database/init_db.php --fresh`, `composer install`, `php -S localhost:8000 -t public`), comptes de démonstration | M1 |
| T9.3 | Vérification finale | Cloner le dépôt dans un dossier neuf, suivre le README, vérifier base créée par script et liste des clients affichée | M2 |
| T9.4 | Compléter le suivi | Bilan, adresse du dernier commit, journal de séance | M1 + M2 |

---

## Partie B — Suite du projet (après le jalon : application commerce complète)

| ID | Tâche | Détail | Resp. |
|---|---|---|---|
| T10.1 | Catégories (admin) | CRUD ; suppression refusée si la catégorie contient des produits | M1 |
| T10.2 | Produits : modèle, repository, service | Validation : nom 2–120, SKU 2–40 en majuscules unique, description ≤ 1000, prix/quantité/seuil entiers ≥ 0, catégorie obligatoire | M1 |
| T10.3 | Produits : liste | Recherche, filtres, tri, pagination SQL (`ProductFilter`), jointure catégorie | M1 |
| T10.4 | Produits : vues | Formulaire, détail, badges de stock (Rupture / Stock faible / Disponible) | M2 |
| T10.5 | Suppression logique et corbeille | `deleted_at`, restauration, purge réservée à l'admin | M1 |
| T10.6 | Journal d'audit | Enregistrer création, modification, suppression, restauration, purge dans une transaction ; historique sur le détail produit | M1 |
| T10.7 | Tableau de bord | Indicateurs, répartition par catégorie, alertes stock faible/nul, raccourcis | M2 |
| T10.8 | Profil et préférences | Changement de mot de passe (ancien requis), langue fr/en, notifications | M2 |
| T10.9 | Mot de passe oublié et vérification e-mail | Jetons aléatoires, seule l'empreinte SHA-256 stockée, expiration 1 h / 24 h, e-mails simulés dans `app/log/mail.log` | M2 |
| T10.10 | En-têtes de sécurité | Middleware CSP avec nonce, `X-Frame-Options`, `X-Content-Type-Options` | M1 |
| T10.11 | Accessibilité | Lien d'évitement, libellés de tableau, attributs ARIA, focus visible | M2 |
| T10.12 | Tests manuels et page d'accueil publique | Parcours complet, page d'accueil avec accès inscription/connexion | M1 + M2 |

---

## Partie C — Récapitulatif par personne

### M1 — harryj0n5 (ETU003922) : données, logique métier, droits

1. **Étape 1** : T1.2 dépôt Git
2. **Étape 2** : T2.1, T2.2 (installation), T2.3 comparaison des environnements
3. **Étape 3** : T3.1 Flight, T3.2 première route
4. **Étape 4** : T4.1 lecture, T4.3 pistes impaires
5. **Étape 5** : T5.1, T5.2 schéma cœur métier, T5.6 `init_db.php`, T5.7 PDO
6. **Étape 6** : T6.1 à T6.4 (repository, service, liste, pagination, détail, 404)
7. **Étape 7** : T7.5 à T7.8 (middlewares, droits, CSRF), T7.9 test
8. **Étape 8** : T8.2 messages flash, T8.3 liste vide
9. **Étape 9** : T9.1, T9.2, T9.4
10. **Suite** : T10.1, T10.2, T10.3, T10.5, T10.6, T10.10, T10.12

### M2 — zenoxys-k (ETU004145) : authentification, vues, interface

1. **Étape 1** : T1.3 `.gitignore`, T1.4 règles de travail
2. **Étape 2** : T2.1, T2.2 (installation), T2.4 difficultés
3. **Étape 3** : T3.3 arborescence, T3.4 explication de la requête
4. **Étape 4** : T4.1 lecture, T4.2 droits par rôle, T4.4 pistes paires
5. **Étape 5** : T5.1, T5.3 tables clients/sécurité, T5.4 schéma, T5.5 `seed.sql`
6. **Étape 6** : T6.5 à T6.8 (création, modification, suppression, vues)
7. **Étape 7** : T7.1 à T7.4 (inscription, connexion, déconnexion, limite de tentatives), T7.9 test
8. **Étape 8** : T8.1 maquettes, T8.4 CSS, T8.5 indicateur de chargement
9. **Étape 9** : T9.3 vérification finale, T9.4
10. **Suite** : T10.4, T10.7, T10.8, T10.9, T10.11, T10.12

---

## Partie D — Ordre de travail conseillé et dépendances

1. **Ensemble** : T1.1, T2.1/T2.2, T4.1 (une séance de lancement).
2. **M1** fait T1.2, T3.1, T3.2 en premier ; **M2** attend le dépôt pour T1.3, T1.4, T3.3.
3. **Schéma d'abord** : T5.1 à T5.3 avant tout code métier ; T5.6 et T5.7 (M1) débloquent T6.1.
4. **Étape 6** : M2 peut préparer les vues (T6.8) avec des données factices pendant que M1 écrit le repository (T6.1), puis ils branchent.
5. **Étape 7** : T7.1 à T7.3 (M2) et T7.5 (M1) en parallèle ; T7.7 et T7.9 seulement une fois les routes clients protégées.
6. **Étape 8 et 9** : CSS (M2) et messages (M1) en parallèle, puis nettoyage et vérification croisée.

## Partie E — Définition de « terminé »

- Le code fonctionne chez les **deux** membres après `git pull`.
- Aucune route de mutation n'est accessible en GET ni sans CSRF.
- Chaque requête SQL est préparée ; chaque sortie dans une vue est échappée.
- La tâche est cochée ici **et** reportée dans `Flightphp-Avancement-20260712.md` (statut, date, « réalisé par »).
