---
title: Configuration de l'environnement de travail
author: LE Raphaël, BAYRAM Esadselim, MEYER Mattéo
creator: Typora inc.
subject: Documentation technique
header:
footer: ${title} - ${author} - Page ${pageNo} / ${totalPages}
---
# Configuration de l'environnement de travail

------

**Date de création** : 19/11/2026
**Date de modification** : 30/11/2026
**Sommaire :**

> [TOC]

<div style="page-break-after:always"></div>

## 1. Logiciels et versions

| Logiciel | Rôle | Version |
|---|---|---|
| Ubuntu (via WSL 2) | Système d'exploitation | 22.04 LTS |
| Apache | Serveur web | 2.4.52 |
| PHP | Langage backend | 8.1.x (extensions : pdo, pdo_mysql, mbstring, xml) |
| MariaDB | Système de gestion de base de données | 10.6.x |
| Composer | Gestionnaire de dépendances PHP | 2.x |
| Doxygen / PHPDoc | Génération de documentation technique | - |
| Visual Studio Code | Éditeur de code (extension WSL Remote) | - |
| VS Code Integrated Terminal / Windows Terminal | Terminal SSH / CLI | - |
| VS Code Remote / FileZilla | Client SFTP / transfert de fichiers | 3.x (FileZilla) |
| Git | Gestionnaire de version | 2.34.x |

## 2. Procédure d'installation

Environnement local Linux (WSL), projet dans le dossier personnel, servi par Apache sur http://localhost (seul `public/` est exposé).

```bash
# Serveur web + PHP + modules nécessaires
sudo apt update
sudo apt install apache2 php libapache2-mod-php php-mysql php-intl \
    php-mbstring php-xml php-curl php-gd php-cli unzip -y

# Base de données
sudo apt install mariadb-server -y

# Gestionnaire de dépendances PHP
sudo apt install composer -y
```

Création de la base de données :

```bash
sudo mariadb
```
```sql
CREATE DATABASE qcm_db CHARACTER SET utf8mb4;
CREATE USER 'qcm_user'@'localhost' IDENTIFIED BY 'un_mot_de_passe';
GRANT ALL PRIVILEGES ON qcm_db.* TO 'qcm_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Récupération du projet, **dans son dossier personnel** (pas dans `/var/www/html`, voir l'encadré ci-dessous) :

```bash
cd ~
git clone git@github.com:BAYRAMEsadselim/Cassin-SIO26-AP3-QCM-BAYRAM.git
cd Cassin-SIO26-AP3-QCM-BAYRAM
composer install                 # facultatif : sans Composer, les classes sont chargées par app/Core/Autoloader.php
```

Base de données et configuration :

```bash
sudo mariadb < database/create_database.sql
sudo mariadb < database/seed.sql          # rôles, types de question et quelques exemples, AUCUN compte
cp env.example .env                       # puis renseigner DB_PASSWORD (mot de passe de qcm_user)
php database/creer-compte.php             # crée le premier administrateur (mot de passe saisi masqué)
```

Installation dans Apache (le site n'est plus lancé avec `php -S`) :

```bash
sudo apt install apache2 libapache2-mod-php php-mysql php-mbstring   # si ce n'est pas déjà fait
sudo bash config/apache/installer.sh
```

Le site est alors servi par Apache sur **http://localhost**, sans numéro de port (phpMyAdmin reste sur http://localhost/phpmyadmin).
Le script `config/apache/installer.sh` :

1. remplace la page par défaut d'Apache (site `000-default`) par le site QCM sur le port 80 ; phpMyAdmin n'est pas touché ;
2. installe l'hôte virtuel `config/apache/qcm.conf` (DocumentRoot = `public/`, tout le reste du projet interdit) et les réglages `config/apache/securite.conf` (version d'Apache masquée, méthode TRACE désactivée) ;
3. donne à Apache (`www-data`) le droit de traverser le dossier personnel, d'écrire dans `storage/` et `uploads/`, et de lire `.env` (droits `640`, illisible par les autres utilisateurs) ;
4. vérifie la configuration (`apache2ctl configtest`) et redémarre Apache.

Il peut être relancé sans risque, par exemple après avoir déplacé le projet. Le port 80 doit être libre côté Windows
(XAMPP arrêté, service IIS « World Wide Web Publishing » désactivé). S'il ne peut pas l'être, le site peut utiliser un autre port :
`sudo bash config/apache/installer.sh 8080`, puis http://localhost:8080.

Après un redémarrage du PC ou de WSL :

```bash
sudo service mariadb start && sudo service apache2 start
sudo service php8.5-fpm start     # seulement si installer.sh a affiché « PHP : PHP-FPM » (adapter la version)
```

> **Ne pas cloner le projet dans `/var/www/html`.** Avec la configuration par défaut d'Ubuntu, Apache sert alors
> tout le dossier : `http://localhost/Cassin-SIO26-AP3-QCM-BAYRAM/.env` affiche le mot de passe de la base,
> et `.git/` ou `database/` sont lisibles aussi (vérifié : réponse 200). Le fichier `.htaccess` placé à la racine du projet
> bloque ces accès (réponse 403) seulement si Apache autorise les `.htaccess` (`AllowOverride All`), ce qui n'est pas le cas par défaut.
> L'hôte virtuel, lui, ne sert que `public/` dans tous les cas.

Erreurs : rien n'est affiché aux visiteurs (`APP_DEBUG=false`). Le détail est dans `storage/logs/app.log`
et dans le journal d'Apache : `sudo tail -f /var/log/apache2/qcm-error.log`. Sur son propre PC seulement,
on peut mettre `APP_DEBUG=true` dans `.env` pour voir les erreurs dans la page.

Tests unitaires : `php tests/run.php` (ou `composer test`).

## 3. Procédure de déploiement vers l'environnement de tests

```bash
# Sur l'environnement de tests (hors de /var/www/html) :
cd ~
git clone git@github.com:BAYRAMEsadselim/Cassin-SIO26-AP3-QCM-BAYRAM.git
cd Cassin-SIO26-AP3-QCM-BAYRAM
git checkout developV2      # branche d'intégration et de tests, pas main
cp env.example .env         # identifiants propres à cet environnement, APP_DEBUG=false
sudo mariadb < database/create_database.sql
sudo mariadb < database/seed.sql
php database/creer-compte.php
sudo bash config/apache/installer.sh
```

Le détail (mise à jour, sauvegarde, liste de contrôle de sécurité) est dans `docs/technique/déploiement.md`.

## 4. Éléments spécifiques de configuration

- **Variables d'environnement** : les identifiants de connexion à la base de données (hôte, nom, utilisateur, mot de passe) sont stockés dans un fichier `.env` à la racine du projet, lu par `config/database.php`. Un fichier `env.example` (sans les vraies valeurs) est versionné pour que chaque développeur sache quelles variables renseigner.
- **Proxy réseau de l'établissement** : le réseau du lycée Cassin impose un proxy (`10.129.254.254:3128`) pour les connexions sortantes (`apt`, SSH). Hors de ce réseau, ce proxy est injoignable et bloque les installations/connexions :
    - pour `apt`, le proxy est déclaré dans `/etc/apt/apt.conf.d/05proxyCassin.conf` et dans `/etc/environment` (variables `http_proxy`/`https_proxy`) ;
    - pour SSH/Git, il était déclaré via un `ProxyCommand` dans `~/.ssh/config` ;
    - en dehors du réseau de l'établissement, ces lignes doivent être commentées (`#`) pour permettre les installations et les `git pull`/`push` ; elles sont à réactiver en étant connecté au réseau du lycée.
    - astuce : le port SSH 22 étant parfois filtré, GitHub permet de passer par le port 443 (`Hostname ssh.github.com`, `Port 443`) pour contourner un pare-feu restrictif.

## 5. Architecture des répertoires du projet (points de sécurité)

```
monProjet/
├── app/            # Code applicatif (MVC) : Controllers, Models, Views, Middleware, Security, Core
├── public/         # SEUL dossier exposé publiquement par Apache (DocumentRoot)
├── uploads/        # Fichiers déposés par les utilisateurs (hors de public/, non exécutable)
├── storage/        # Logs, cache (hors de public/)
├── config/         # Fichiers de configuration (hors de public/)
├── docs/           # Documentation du projet
├── tests/          # Tests unitaires
├── vendor/         # Dépendances Composer (généré, non versionné)
├── .env            # Identifiants réels (non versionné)
└── env.example     # Modèle de .env (versionné, sans valeurs sensibles)
```

**Points de sécurité pris en compte :**
- Seul le dossier `public/` est servi par Apache (hôte virtuel `config/apache/qcm.conf`) : le code métier (`app/`), la configuration (`config/`), `.env`, `.git/` et les uploads ne sont jamais accessibles par URL. Un `.htaccess` à la racine interdit aussi tout, au cas où le projet serait copié dans `/var/www/html`.
- Aucun mot de passe connu dans le dépôt : `seed.sql` ne crée aucun compte, le premier administrateur est créé avec `php database/creer-compte.php`.
- Erreurs jamais affichées aux visiteurs (`APP_DEBUG=false` par défaut), version de PHP et d'Apache masquées.
- Le fichier `.env` contenant les identifiants de connexion à la base de données est exclu du suivi de version via `.gitignore`, pour ne jamais exposer de secrets sur GitHub.
- Le dossier `vendor/` (dépendances tierces) est lui aussi exclu du suivi de version : il est régénéré par `composer install`, évitant de committer du code externe.
- Séparation claire entre documentation (`docs/`) et code à mettre en ligne (`app/`, `public/`).

## 6. Conventions de nommage des commits

Le projet suit le formalisme **Conventional Commits** :

```
<type>: <description courte>
```

Types utilisés :
- `feat:` ajout d'une fonctionnalité
- `fix:` correction d'un bug
- `docs:` modification de la documentation
- `chore:` tâche technique sans impact fonctionnel (config, dépendances...)
- `refactor:` réécriture de code sans changement de comportement
- `test:` ajout ou modification de tests

Exemples : `feat: ajout du CRUD matières`, `fix: correction validation formulaire de connexion`, `docs: mise à jour du cahier des charges`.
