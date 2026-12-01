# Plateforme de QCM en ligne

Projet réalisé dans le cadre de l'Atelier de professionnalisation 3 (BTS SIO SLAM, 2e année).

## Présentation
Application web PHP (MVC) permettant aux formateurs de configurer des QCM et d'évaluer leurs étudiants.

## Équipe
- LE Raphaël
- BAYRAM Esadselim
- MEYER Mattéo

## Organisation Git
- `main` : version stable, référence pour l'évaluation
- `developV2` : intégration et tests des fonctionnalités (les `feature/...` y sont fusionnées avant `main`)
- `feature/...` : une branche par fonctionnalité

## Démarrage rapide (WSL Ubuntu)

Détails dans [docs/technique/installations.md](docs/technique/installations.md).

```bash
sudo service mariadb start
sudo mariadb < database/create_database.sql
sudo mariadb < database/seed.sql
cp env.example .env          # puis renseigner DB_USER et DB_PASSWORD
php -S localhost:8000 -t public
```

Puis ouvrir http://localhost:8000.

Comptes de départ (développement uniquement, mot de passe `admin123`) :
`admin@example.test` (administrateur), `formateur@example.test` (formateur), `eleve@example.test` (élève).

## État d'avancement

| Fonctionnalité | État |
|---|---|
| Connexion / déconnexion, rôles, protection CSRF | fait |
| Administration des matières (CRUD + verrouillage des matières affectées) | fait |
| Administration des mots clefs (CRUD + verrouillage des mots clefs utilisés) | fait |
| Administration des comptes (CRUD, rôles, matières des formateurs) | fait |
| Administration des classes (étudiants inscrits, matières et formateurs) | fait |
| Banque de questions (formateur / administrateur) | à faire |
| Configuration d'un QCM et tirage aléatoire des questions | à faire |
| Passage d'un QCM et résultats (étudiant) | à faire |

Le CRUD des matières (`MatiereController`, `Models/Matiere.php`, `Views/admin/matieres/`) sert de modèle pour les CRUD suivants.

## Tests

```bash
php tests/run.php
```

## Documentation
Voir le dossier `docs/` (gestion de projet, technique, utilisateur).

## Installation
Voir `docs/technique/installations.md`.
