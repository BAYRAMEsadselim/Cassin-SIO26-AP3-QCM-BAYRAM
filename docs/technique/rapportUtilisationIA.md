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

### Session du 13/12/2026 : sécurité, index.php et Apache (remarques du professeur)
- Instruction : « le code n'est pas sécurisé car on a des informations sensibles du site web ; index.php contient trop
  d'informations (il devrait faire 6 à 10 lignes) ; lancer le site via Apache et non en local ».
- Constats vérifiés avant de corriger :
  - projet copié dans `/var/www/html` avec la configuration par défaut d'Ubuntu : `.env`, `.git/config`, `database/seed.sql`
    lisibles par le web (réponse 200) ;
  - mot de passe `admin123` des comptes de test écrit dans le README, la doc et `seed.sql` ;
  - `APP_DEBUG` à `true` par défaut (traces d'erreur avec chemins et requêtes affichées) ;
  - mot de passe `qcm_dev` de l'ancien utilisateur MariaDB `qcm` présent dans l'historique Git ;
  - `public/index.php` de 105 lignes.
- Produit :
  - `public/index.php` réduit à 8 lignes ; démarrage dans `app/Core/App.php`, chargement des classes dans `app/Core/Autoloader.php`,
    routes dans `config/routes.php` ;
  - Apache : hôte virtuel `config/apache/qcm.conf` (seul `public/` servi), `config/apache/securite.conf`, script `config/apache/installer.sh`,
    `.htaccess` de secours à la racine ;
  - `APP_DEBUG=false` par défaut et page d'erreur générique ; en-têtes de sécurité ; `X-Powered-By` et version d'Apache masqués ;
  - session : nom dédié, expiration après 30 minutes d'inactivité ; limitation à 5 tentatives de connexion en 15 minutes ;
    temps de réponse identique que l'e-mail existe ou non ;
  - `seed.sql` sans aucun compte ; `database/creer-compte.php` pour créer un compte avec saisie masquée du mot de passe ;
  - 4 tests (`tests/SecuriteTest.php`), 37 au total.
- Erreurs trouvées pendant la vérification et corrigées : requêtes `HEAD` en 404 ; version d'Apache encore visible
  (fichier de sécurité d'Ubuntu lu après le nôtre) ; accents abîmés à l'import de `seed.sql` (ajout de `SET NAMES utf8mb4`).
- Vérifié pour la première fois sur un vrai Apache 2.4 + MariaDB 10.11 (et non plus sur une copie SQLite) : installation par le script,
  création de compte, tous les CRUD, fichiers sensibles (403/404), en-têtes, blocage après 5 essais, page d'erreur avec la base arrêtée,
  expiration de session, installation en sous-dossier de `/var/www/html`.

### Session du 14/12/2026 : PHP-FPM et site sur http://localhost
- Instruction 1 (Esadselim) : le script d'installation refusait de continuer (« module PHP manque ») alors que PHP fonctionnait.
  Cause : sur ce PC, PHP est branché sur Apache par PHP-FPM, que le script ne reconnaissait pas. Script corrigé (PR #39),
  testé avec mod_php, PHP-FPM seul et aucun des deux.
- Instruction 2 (professeur) : le site doit s'ouvrir avec `localhost`, sans numéro de port.
  L'hôte virtuel passe du port 8080 au port 80 et remplace la page par défaut d'Apache (`000-default`) ;
  phpMyAdmin reste accessible sur http://localhost/phpmyadmin (sa configuration est commune à tous les sites).
  Le script retire l'ancien `Listen 8080` et accepte un autre port en option (`installer.sh 8080`) si le 80 est occupé.
- Vérifié sous Apache : passage depuis une installation 8080 existante, http://localhost → page de connexion, phpMyAdmin
  toujours accessible, `.env` et `.git/` en 403, port 8080 libéré, option de repli sur 8080.

### Session du 14/12/2026 : banque de questions (issue #24)
- Instruction : « tu peux faire la banque de questions (#24) ».
- Produit : `Models/Question.php`, `Controllers/QuestionController.php`, vues `questions/` (liste, fiche, formulaire),
  8 routes (permission `GERER_QUESTIONS`, formateurs et administrateurs), lien dans le menu, script du formulaire dans `main.js`,
  8 tests (`tests/QuestionTest.php`, 45 au total).
- Règles appliquées :
  - 4 types : réponse unique (1 bonne réponse), réponses multiples (au moins 1), réponse négative (1 proposition fausse à trouver),
    classement (l'ordre de saisie est l'ordre correct, enregistré dans `rangReponse`) ;
  - 2 à 8 propositions de 100 caractères maximum, sans doublon ; au moins un mot clef ;
  - une question utilisée par un QCM (`Compositions`) ne peut être ni modifiée ni supprimée, mais peut être dupliquée ;
  - les mots clefs d'une question sont verrouillés (règle déjà en place dans le CRUD des mots clefs).
- Vérifié sous Apache + MariaDB : les 4 types, messages d'erreur, filtres et pagination (28 questions), verrouillage par un QCM
  ajouté à la main, duplication (l'ordre d'un classement est conservé), modification, suppression, refus pour un étudiant (403),
  comportement du formulaire dans un navigateur (une seule case en réponse unique, cases masquées en classement).
- Erreur dans mon propre test corrigée : le script de test cliquait sur « Se déconnecter » au lieu du bouton du formulaire.

### Analyse de l'équipe
*(À compléter : ce qui a été relu et compris, ce qui a été modifié, ce qui a été appris, limites constatées.)*
