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

Détails dans [docs/technique/installations.md](docs/technique/installations.md). Le projet se clone dans le dossier
personnel (`~`), **pas** dans `/var/www/html`.

```bash
sudo service mariadb start
sudo mariadb < database/create_database.sql
sudo mariadb < database/seed.sql          # aucun compte n'est créé ici
cp env.example .env                       # puis renseigner DB_USER et DB_PASSWORD
php database/creer-compte.php             # crée le premier administrateur
sudo bash config/apache/installer.sh      # installe le site dans Apache
```

Puis ouvrir **http://localhost** (sans numéro de port). Le site est servi par Apache, qui n'expose que le dossier `public/` ; phpMyAdmin reste sur http://localhost/phpmyadmin.

## Sécurité

- Seul `public/` est accessible par le web (hôte virtuel `config/apache/qcm.conf`) : `.env`, `config/`, `database/`, `.git/`… ne le sont jamais.
- Aucun mot de passe dans le dépôt : `.env` n'est pas versionné, `seed.sql` ne crée aucun compte.
- Mots de passe hachés (`password_hash`), requêtes préparées (PDO), échappement de tout affichage (`e()`), jeton CSRF sur chaque formulaire.
- Droits vérifiés côté serveur par rôle (`Permission`), blocage après 5 mots de passe faux en 15 minutes, déconnexion après 30 minutes d'inactivité.
- Erreurs jamais affichées aux visiteurs (`APP_DEBUG=false`), en-têtes de sécurité (CSP, X-Frame-Options…), versions de PHP et d'Apache masquées.

## État d'avancement

| Fonctionnalité | État |
|---|---|
| Connexion / déconnexion, rôles, protection CSRF | fait |
| Administration des matières (CRUD + verrouillage des matières affectées) | fait |
| Administration des mots clefs (CRUD + verrouillage des mots clefs utilisés) | fait |
| Administration des comptes (CRUD, rôles, matières des formateurs) | fait |
| Administration des classes (étudiants inscrits, matières et formateurs) | fait |
| Banque de questions : 4 types, mots clefs, verrouillage des questions utilisées, duplication | fait |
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
