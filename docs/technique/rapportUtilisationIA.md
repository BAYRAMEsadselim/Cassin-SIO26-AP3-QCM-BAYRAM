---
title: Rapport d'utilisation de l'IA
author: LE Raphaël, BAYRAM Esadselim, MEYER Mattéo
subject: Documentation technique
---
# Rapport d'utilisation de l'IA

**Date de création** : 30/11/2026

> Ce rapport trace chaque utilisation d'un outil d'IA sur le projet : ce qui a été demandé,
> ce qui a été produit, et comment l'équipe l'a vérifié. Compléter une entrée par session.

## Session du 30/11/2026 — Claude (Anthropic)

### Instructions données
1. Réaliser les maquettes de la plateforme à partir du sujet (espaces administrateur, formateur, étudiant).
2. À partir de l'arborescence MVC imposée et des fichiers existants du dépôt (`composer.json`, `create_database.sql`, `seed.sql`…),
   rendre le socle fonctionnel et réaliser un CRUD complet (Matières) servant de modèle.

### Problèmes relevés par l'IA dans le code existant
| Problème | Correction |
|---|---|
| `public/index.php` chargeait `vendor/autoload.php` sans repli (erreur fatale sans `composer install`) | Chargeur PSR-4 de secours dans `index.php` |
| Le routeur attendait `add(méthode, chemin, classe, action)` mais `index.php` appelait `get(chemin, [objet, méthode])` | `index.php` réécrit, ajout de `get()` / `post()` |
| `Utilisateur` appelait `Database::getInstance()`, méthode inexistante (`pdo()`) | Appel corrigé |
| Classes utilisées mais absentes ou vides : `Controller`, `Auth`, `Csrf`, `Permission`, `Authorization` | Classes écrites |
| `seed.sql` ciblait la base `qcm_platform` et des tables `utilisateur` / `matiere` inexistantes | Réécrit selon `create_database.sql` (`qcm_db`, MLD du professeur) |
| Noms de rôles incohérents (`admin` / `administrateur`) | Constantes `Auth::ADMIN`, `FORMATEUR`, `ELEVE` |
| `config/config.php` et `config/database.php` vides alors que la doc prévoit un `.env` | Lecture du `.env` |
| `.htaccess` vide (pas de réécriture d'URL) | Règles de réécriture vers `index.php` |

### Fichiers produits ou modifiés
Voir le commit `feat: socle MVC fonctionnel et CRUD des matières` sur la branche `feature/socle-mvc`, créée depuis `developV2` (liste complète : `git show --stat`).

### Vérifications effectuées
- `php -l` sur tous les fichiers PHP.
- `php tests/run.php` : 17 tests (session, permissions, routeur, CSRF, contrôles de saisie).
- Essai de bout en bout avec le serveur PHP intégré : connexion, mauvais mot de passe, POST sans jeton (419),
  création / modification / suppression d'une matière, refus sur une matière affectée, accès refusé (403) pour formateur et élève,
  échappement d'une saisie `<script>`.
- Limite : cet essai a été fait sur une copie SQLite du schéma, pas sur MariaDB. **À refaire par l'équipe sur MariaDB (WSL).**

### Session du 01/12/2026 : CRUD des mots clefs (issue #23)
- Instruction : « on peut passer au CRUD des mots clefs ».
- Produit : `Models/MotClef.php`, `Controllers/MotClefController.php`, vues `admin/mots-clefs/`, routes, lien du menu,
  5 tests (`tests/MotClefTest.php`), une question d'exemple dans `seed.sql` pour avoir des mots clefs verrouillés.
- Règle appliquée : un mot clef qualifiant une question (`Qualifications`) ou ciblé par un QCM (`Cibles`) ne peut être ni modifié ni supprimé.
- Vérifié : 22 tests, essai complet sur copie SQLite (création, doublon, virgule refusée, refus sur mot clef verrouillé, 419 sans jeton, 403 pour un formateur).
  **À vérifier par l'équipe sur MariaDB.**

### Session du 01/12/2026 : CRUD des comptes (issue #20)
- Instruction : « faire les comptes ».
- Produit : `Models/Utilisateur.php` complété, `Controllers/CompteController.php`, vues `admin/comptes/` (liste + formulaire commun),
  routes, lien du menu, 6 tests (`tests/CompteTest.php`).
- Règles appliquées :
  - mot de passe haché (`password_hash`), 8 caractères minimum, confirmation ; vide en modification = inchangé ;
  - un étudiant n'a que ce rôle ; un formateur peut aussi être administrateur ;
  - associer une matière à un formateur crée une ligne `Enseignements` sans classe, ce qui verrouille la matière ;
  - un administrateur ne peut ni se supprimer ni retirer son propre rôle Administrateur ;
  - un compte qui a des questions, des copies ou des classes ne peut pas être supprimé (ni perdre le rôle concerné).
- Bogue trouvé et corrigé pendant la vérification : `View` ignorait une donnée nommée `donnees` (même nom que sa variable interne).
- Vérifié : 28 tests, essai complet sur copie SQLite, captures d'écran des pages. **À vérifier par l'équipe sur MariaDB.**

### Session du 01/12/2026 : CRUD des classes (issue #22)
- Instruction : « on peut passer aux classes ».
- Produit : `Models/Classe.php`, `Controllers/ClasseController.php`, vues `admin/classes/` (liste + fiche), 9 routes,
  lien du menu, 5 tests (`tests/ClasseTest.php`).
- Règles appliquées :
  - une classe = un nom + une année de rentrée (2026 = 2026-2027), nom unique pour une même année ;
  - un étudiant n'est inscrit que dans une classe par année ;
  - une matière n'a qu'un formateur par classe, choisi parmi ceux qui ont la matière dans leur fiche (CRUD des comptes) ;
  - ce qui a servi à un QCM n'est jamais retiré : étudiant ayant rendu une copie, matière évaluée, classe avec des QCM.
- Erreurs relevées pendant la vérification : trois messages trompeurs ou mal accordés (corrigés) ; une erreur dans mon propre script de test (adresses incomplètes), corrigée avant de conclure.
- Vérifié : 33 tests, essai complet sur copie SQLite avec un QCM et une copie ajoutés, captures d'écran. **À vérifier par l'équipe sur MariaDB.**

### Analyse de l'équipe
*(À compléter : ce qui a été relu et compris, ce qui a été modifié, ce qui a été appris, limites constatées.)*
