# Architecture

## Principe

Application PHP 8.1+ sans framework, en modèle MVC. Un point d'entrée unique (`public/index.php`) reçoit toutes les requêtes.

## Parcours d'une requête

1. `public/index.php` charge l'autoloader, la configuration, démarre la session et charge `config/routes.php`.
2. Le `Router` cherche la route qui correspond à la méthode et à l'URL, et en extrait les paramètres (`{id}`).
3. Les **middlewares** de la route s'exécutent dans l'ordre : `AuthMiddleware` (connecté ?), `AuthorizationMiddleware` (permission ?), puis `CsrfMiddleware` (ajouté automatiquement pour les requêtes autres que GET).
4. Le **contrôleur** valide les données, appelle les **modèles** (requêtes PDO préparées) et choisit une **vue**.
5. La vue est insérée dans le gabarit `app/Views/layouts/main.php`.

## Dossiers

| Dossier | Rôle |
| --- | --- |
| `app/Core` | `Router`, `Database` (PDO), `Controller` (classe mère), `helpers.php` (fonction `e()`) |
| `app/Middleware` | `MiddlewareInterface` et les trois middlewares |
| `app/Security` | `Auth` (connexion), `Authorization` (droit ?), `Permission` (liste des droits par rôle), `Csrf` |
| `app/Models` | Accès aux données : `Utilisateur`, `Matiere`, `MotCle`, `Classe` |
| `app/Controllers` | Un contrôleur par ressource, dossier `Admin/` pour l'administration |
| `app/Views` | Pages PHP, un dossier par ressource |
| `config` | `config.php` (général), `database.php` (base), `routes.php` (routes) |
| `database` | `QCM.sql` (schéma du professeur, non modifié), `seed.sql` (rôles, types de questions, compte de départ) |
| `storage` | Journaux (`logs/app.log`) et cache |
| `uploads` | Fichiers déposés, hors du dossier web |
| `tests` | Tests sans dépendance : `php tests/run.php` |

## Rôles et permissions

Les droits sont définis à un seul endroit : `Permission::pourRole()`. Une route demande une permission, pas un rôle.

| Permission | Administrateur | Formateur | Étudiant |
| --- | --- | --- | --- |
| `GERER_COMPTES` (comptes, affectation formateur-matières) | oui | | |
| `GERER_MATIERES`, `GERER_CLASSES`, `GERER_MOTS_CLES` | oui | | |
| `GERER_QUESTIONS` | oui | oui | |
| `GERER_QCM` | | oui | |
| `PASSER_QCM` | | | oui |

## Base de données du professeur et conventions

La base suit `database/QCM.sql` : 18 tables, sans déclencheur ni contrainte d'unicité en dehors de `Utilisateurs.mail`. Les règles de gestion sont donc contrôlées dans les modèles PHP :

- **Verrous** : matière affectée (présente dans `Enseignements` ou `Qcms`), mot-clé utilisé (`Qualifications`), question utilisée (`Compositions`).
- **Unicité** : nom de matière, mot-clé, couple (classe, année), et « un étudiant par classe et par année » (`Inscriptions`).
- **Rôles** : table `Roles` (un utilisateur peut en avoir plusieurs) ; les permissions sont cumulées. Les intitulés attendus dans `TypesRoles` sont `admin`, `formateur`, `etudiant`.
- **Matières d'un formateur** : une ligne de `Enseignements` sans classe (`IdClasse` NULL) signifie « ce formateur assure cette matière » ; une ligne avec classe signifie « il l'enseigne dans cette classe » et exige la première.
- **Limites du schéma** : `Utilisateurs.mail` fait 20 caractères au maximum, les noms 50.

## Sécurité

Mots de passe hachés (`password_hash`), requêtes préparées, échappement des sorties (`e()`), jeton CSRF sur tous les `POST`, régénération de l'identifiant de session à la connexion, erreurs détaillées écrites dans `storage/logs/app.log` et jamais affichées.
