# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | harryj0n5 |
| ETU 1 (numéro étudiant du membre 1) | ETU003922 |
| Membre 2 (nom, prénom) | zenoxys-k |
| ETU 2 (numéro étudiant du membre 2) | ETU004145 |
| Contexte choisi (gargote, papeterie, autre) | magasin |
| Nom du projet | Tsenako (dépôt : magasin) |
| Adresse du dépôt Git | https://github.com/harryj0n5/magasin.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 07/12/2026 |
| 6 | Première entité de bout en bout (produits) | Terminé | 07/12/2026 |
| 7 | Authentification et rôles | En cours | … |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** ETU 1 (harryj0n5) : création du dépôt et accès du second membre. ETU 2 (zenoxys-k) : `.gitignore` et règles de travail . Ensemble : choix du contexte « magasin » et du nom **Tsenako**.

**Difficultés rencontrées :** difficulté à trouver un nom pour le projet.

---

## Étape 2 : Environnement

- [x] PHP installé (version : …)
- [x] Composer installé (version : …)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie une requête HTTP (méthode + URL) au serveur PHP, qui exécute `public/index.php` et démarre FlightPHP.Flight compare l'URL et la méthode aux routes déclarées (`app/config/routes.php`), applique les middlewares puis appelle le contrôleur, qui s'appuie sur le service et le repository (PDO/SQLite) pour lire ou écrire les données.
Le contrôleur choisit une vue PHP, la rend dans le layout commun et renvoie la réponse HTML (ou une redirection) au navigateur.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**


| Action | Visiteur | Utilisateur | Administrateur |
|---|---|---|---|
| Voir la page d'accueil, s'inscrire, se connecter | Oui | Oui | Oui |
| Consulter le tableau de bord et son profil | Non | Oui | Oui |
| Consulter le catalogue de produits | Non | Oui | Oui |
| Créer / modifier / supprimer ses produits (corbeille personnelle) | Non | Oui | Oui |
| Modifier ou supprimer les produits de tous | Non | Non | Oui |
| Gérer les catégories | Non | Non | Oui |
| Purger définitivement (corbeille de tous) | Non | Non | Oui |

Le rôle est limité par `CHECK` à `user` / `admin` : il est attribué côté serveur (défaut `user` à l'inscription) et n'est jamais lu depuis un formulaire. Pas de rôle « gestionnaire » ni de gestion de clients dans le modèle retenu (voir `schema.sql`).


**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| … | … | … |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Entités : `users` (e-mail unique, mot de passe haché, rôle limité par `CHECK` à user / admin, langue, notifications), `categories` (nom unique), `products` (SKU unique, prix/stock/seuil ≥ 0, catégorie et propriétaire en clé étrangère `ON DELETE RESTRICT`, suppression logique par `deleted_at`), `audit_log` (`user_id` mis à NULL si l'utilisateur est supprimé), `user_tokens` (empreinte SHA-256, expiration), `login_attempts` (e-mail, IP, date, succès).
Clés étrangères activées par `PRAGMA foreign_keys = ON` à chaque connexion ; suppression logique pour les produits. Pas de table `clients` : le périmètre est le catalogue et le stock.
Répartition : ETU 1 : tables `users`, `categories`, `products`, `audit_log`, script `init_db.php` et connexion PDO. ETU 2 : tables `user_tokens`, `login_attempts`, schéma dessiné et `seed.sql`.

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (produits)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 07/12/2026 | ETU 1 |
| Pagination | [x] | 07/12/2026 | ETU 1 |
| Détail | [x] | 07/12/2026 | ETU 1 |
| Page 404 pour un identifiant inexistant | [x] | 07/12/2026 | ETU 1 |
| Formulaire de création avec validation côté serveur | [x] | 07/12/2026 | ETU 2 |
| Modification | [x] | 07/12/2026 | ETU 2 |
| Suppression avec confirmation | [x] | 07/12/2026 | ETU 2 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Organisation en couches modèle → repository → service → contrôleur → vue : le SQL reste dans le repository (`ProductRepository`), les règles métier et la validation dans le service (`ProductService`), ce qui permet de se répartir le travail sans conflit. Requêtes PDO préparées partout ; la liste lit le nom de la catégorie et celui du propriétaire par jointure (une seule requête, pas de N+1).
Pagination SQL (`LIMIT` / `OFFSET`, 10 produits par page, paramètre `page`) : une page hors limites est ramenée à la dernière page.
Validation faite côté serveur (nom 2 à 120 caractères, SKU 2 à 40 en majuscules et unique, description 1000 caractères maximum, prix / stock / seuil entiers ≥ 0, catégorie existante), erreurs renvoyées par champ avec réaffichage des valeurs saisies.
Identifiant inexistant ou non numérique : exception applicative (`NotFoundException`) convertie en page 404 personnalisée.
Suppression en POST après une page de confirmation (le GET n'efface rien) et avec jeton CSRF ; c'est une suppression logique (`deleted_at`), la corbeille viendra ensuite.
Limite connue : la création, la modification et la suppression exigent d'être connecté (le produit a un propriétaire), mais la liste et le détail restent pour l'instant accessibles aux visiteurs, et les droits par rôle et par propriétaire ne sont pas encore appliqués : ils seront traités avec « Protection des pages » et « Contrôle des droits » (fin de l'étape 7).


---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 07/12/2026 | ETU 2 |
| Connexion avec mot de passe haché | [x] | 07/12/2026 | ETU 2 |
| Déconnexion | [x] | 07/12/2026 | ETU 2 |
| Protection des pages selon le rôle | [ ] | … | ETU 1 |
| Contrôle des droits sur chaque route | [ ] | … | ETU 1 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des produits affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/26 | 1h30 | etapes 1 a 5 | etapes 6 a 9 | difficultes a trouver un nom |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Dépôt Git, installation de Flight, schéma cœur métier (users, categories, products, audit_log), `init_db.php`, connexion PDO, entité produits (repository, service, liste, pagination, détail, 404), middlewares d'authentification et de rôle, contrôle des droits, CSRF, messages flash, état « liste vide », README. Suite : catégories, recherche/filtres/tri des produits, corbeille, audit, en-têtes de sécurité. |
| Membre 2 | `.gitignore` et règles de travail, arborescence des dossiers, tableau des droits, tables jetons/tentatives, schéma dessiné, `seed.sql`, formulaires produits (création, modification, suppression avec confirmation), inscription, connexion, déconnexion, limite de tentatives, maquettes, CSS, indicateur de chargement, vérification finale. Suite : vues catégories et corbeille, tableau de bord, profil, mot de passe oublié, accessibilité. |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
