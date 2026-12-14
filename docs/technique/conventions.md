---
title: Conventions de développement
author: LE Raphaël, BAYRAM Esadselim, MEYER Mattéo
subject: Documentation technique
---
# Conventions de développement

**Date de création** : 30/11/2026

## 1. Organisation du code (MVC)

| Dossier | Contenu | Règle |
|---|---|---|
| `app/Core/` | Démarrage (`App`, `Autoloader`), routeur, connexion PDO, classe `Controller`, rendu des vues, fonctions `e()` / `url()` | Pas de code métier ici |
| `app/Models/` | Une classe par table principale (`Matiere`, `Utilisateur`…) | Seul endroit où l'on écrit du SQL |
| `app/Controllers/` | Une classe par ressource (`MatiereController`…) | Lit la requête, appelle le modèle, choisit la vue |
| `app/Views/` | Gabarits PHP, un sous-dossier par ressource (`admin/matieres/index.php`) | Aucun SQL, uniquement de l'affichage |
| `app/Middleware/` | Contrôles exécutés avant le contrôleur (connexion, droits, CSRF) | Déclarés sur la route dans `config/routes.php` |
| `app/Security/` | Session utilisateur (`Auth`), jeton CSRF, permissions | |

## 2. Nommage

- Classes en `PascalCase`, une classe par fichier, fichier au même nom (PSR-4 : `App\Models\Matiere` → `app/Models/Matiere.php`).
- Méthodes et variables en `camelCase`, en français (`nomMatiere`, `estConnecte()`).
- Noms de tables et colonnes : ceux du MLD (`Matieres.nomMatiere`, `Utilisateurs.mail`), sans les renommer dans le code.
- Méthodes des contrôleurs CRUD : `index`, `store`, `edit`, `update`, `destroy`.
- URL en minuscules, en français : `/admin/matieres/{id}/modifier`.

## 3. Règles de sécurité à respecter partout

- **Point d'entrée** : `public/index.php` reste court (moins de 10 lignes, vérifié par `tests/SecuriteTest.php`) ; le démarrage est dans `app/Core/App.php` et les routes dans `config/routes.php`.
- **Secrets** : aucun mot de passe, clé ou identifiant réel dans le code, la doc, `seed.sql` ou un commit. Ils vont dans `.env` (non versionné). Les comptes se créent avec `php database/creer-compte.php` ou dans l'application.
- **Erreurs** : `APP_DEBUG=false` par défaut ; ne jamais afficher un message d'exception au visiteur. On écrit le détail avec `error_log()` (il va dans `storage/logs/app.log`).
- **Fichiers exposés** : rien d'autre que des CSS, JS et images dans `public/`. Un nouveau script (import, maintenance…) va hors de `public/`, comme `database/creer-compte.php`.

- **Requêtes SQL** : toujours `prepare()` + `execute([...])`, jamais de concaténation de valeur saisie.
- **Affichage** : toute donnée affichée passe par `e()` (échappement HTML, protection XSS).
- **Formulaires POST** : toujours `<?= csrf_field() ?>`. Le routeur refuse (419) un POST sans jeton valide.
- **Droits** : chaque route protégée déclare ses middlewares, par exemple
  `[new AuthMiddleware(), new AuthorizationMiddleware(Permission::GERER_MATIERES)]`.
  Une nouvelle action se déclare dans l'énumération `Permission`.
- **Mots de passe** : `password_hash()` / `password_verify()`, jamais stockés en clair.
- **Règles de verrouillage** (matière, mot clef ou question déjà affecté) : vérifiées côté serveur, pas seulement en grisant un bouton.

## 4. Ajouter un CRUD (exemple : classes)

1. Modèle `app/Models/Classe.php` sur le modèle de `Matiere.php` ou `MotClef.php` (`all`, `find`, `create`, `update`, `delete`, `valider`).
2. Contrôleur `app/Controllers/ClasseController.php` sur le modèle de `MatiereController.php`.
3. Vues `app/Views/admin/classes/index.php` et `edit.php`.
4. Routes dans `config/routes.php` avec la permission `GERER_CLASSES`.
5. Lien dans le menu (`app/Views/layout.php`) et tests dans `tests/`.

## 5. Commits

Voir `installations.md` § 6 (Conventional Commits : `feat:`, `fix:`, `docs:`, `test:`…). Une branche `feature/...` par fonctionnalité, fusionnée dans `developV2` par pull request, puis `developV2` dans `main` une fois testée.
