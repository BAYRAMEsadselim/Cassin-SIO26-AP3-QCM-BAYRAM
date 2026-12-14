---
title: Déploiement et sécurité du serveur
author: LE Raphaël, BAYRAM Esadselim, MEYER Mattéo
subject: Documentation technique
---
# Déploiement et sécurité du serveur

**Date de création** : 13/12/2026

## 1. Principe

Le site est servi par **Apache** (plus par le serveur intégré `php -S`), sur **http://localhost** (port 80, sans numéro dans l'adresse). phpMyAdmin reste sur http://localhost/phpmyadmin.
Apache ne sert que le dossier **`public/`** : c'est la principale protection des informations sensibles.

```
Cassin-SIO26-AP3-QCM-BAYRAM/      ← interdit au web (Require all denied)
├── .env                          ← mot de passe de la base : jamais servi
├── .git/  app/  config/  database/  docs/  storage/  tests/  uploads/
└── public/                       ← DocumentRoot : seul dossier servi
    ├── index.php                 ← point d'entrée unique (8 lignes)
    └── assets/ (css, js, images)
```

Une requête vers une URL qui n'est pas un fichier de `public/` (par exemple `/admin/matieres`) est confiée à
`public/index.php` (`FallbackResource`), qui démarre l'application (`app/Core/App.php`) puis le routeur (`config/routes.php`).

## 2. Fichiers de configuration Apache (dans le dépôt)

| Fichier | Installé dans | Rôle |
|---|---|---|
| `config/apache/qcm.conf` | `/etc/apache2/sites-available/qcm.conf` | Hôte virtuel sur le port 80 (remplace la page par défaut `000-default`) : DocumentRoot = `public/`, reste du projet interdit, fichiers cachés interdits, journaux dédiés |
| `config/apache/securite.conf` | `/etc/apache2/conf-available/zz-qcm-securite.conf` | Version d'Apache masquée (`ServerTokens Prod`, `ServerSignature Off`), méthode `TRACE` désactivée |
| `config/apache/installer.sh` | — | Vérifie que PHP est branché sur Apache (`mod_php` ou PHP-FPM), installe les deux fichiers, désactive `000-default` (ou ajoute `Listen` si un autre port est demandé : `installer.sh 8080`), règle les droits, vérifie la configuration et redémarre Apache |
| `.htaccess` (racine) et `public/.htaccess` | — | Filet de sécurité si le projet est copié dans `/var/www/html` avec `AllowOverride All` : tout est interdit sauf `public/` |

## 3. Installation

```bash
cd ~/Cassin-SIO26-AP3-QCM-BAYRAM
sudo apt install apache2 libapache2-mod-php php-mysql php-mbstring
cp env.example .env                       # renseigner DB_PASSWORD, laisser APP_DEBUG=false
sudo mariadb < database/create_database.sql
sudo mariadb < database/seed.sql
php database/creer-compte.php             # premier administrateur
sudo bash config/apache/installer.sh
```

Droits appliqués par le script :

| Élément | Droits | Pourquoi |
|---|---|---|
| Dossiers parents (`/home/utilisateur`) | `o+x` (traverser, sans lister) | Apache doit atteindre le projet |
| `storage/`, `uploads/` | groupe `www-data`, écriture pour le groupe | journaux, cache, limiteur de connexion, fichiers déposés |
| `.env` | `640`, groupe `www-data` | lisible par le propriétaire et Apache, par personne d'autre |

## 4. Mise à jour du site

```bash
cd ~/Cassin-SIO26-AP3-QCM-BAYRAM
git checkout developV2 && git pull
php tests/run.php
sudo service apache2 reload               # seulement si config/apache/ a changé : sudo bash config/apache/installer.sh
```

## 5. Ce qui protège les informations sensibles

| Menace | Protection | Où |
|---|---|---|
| Lecture de `.env`, `.git/`, `seed.sql`, du code | Apache ne sert que `public/` ; fichiers cachés interdits | `config/apache/qcm.conf`, `.htaccess` |
| Mot de passe connu de tous | Aucun compte ni mot de passe dans le dépôt ; création avec saisie masquée | `database/seed.sql`, `database/creer-compte.php` |
| Message d'erreur révélant chemins, requêtes SQL, identifiants | `APP_DEBUG=false` par défaut, page d'erreur générique, détail dans les journaux | `config/config.php`, `app/Core/App.php` |
| Version des logiciels (recherche de failles connues) | `X-Powered-By` retiré, `ServerTokens Prod` | `app/Core/App.php`, `config/apache/securite.conf` |
| Deviner un mot de passe par essais | 5 échecs en 15 minutes pour un couple (IP, e-mail) → refus ; même temps de réponse que l'e-mail existe ou non | `app/Security/LimiteurConnexion.php`, `Utilisateur::verifierIdentifiants()` |
| Vol ou réutilisation de session | Cookie `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS, identifiant régénéré à la connexion, expiration après 30 minutes d'inactivité | `app/Core/App.php`, `app/Security/Auth.php` |
| Injection SQL | Requêtes préparées PDO uniquement | `app/Models/` |
| XSS | Échappement `e()` de tout affichage + en-tête `Content-Security-Policy` (pas de script externe ni en ligne) | vues, `app/Core/App.php` |
| CSRF | Jeton sur chaque formulaire POST, vérifié par le routeur (419 sinon) | `app/Security/Csrf.php`, `app/Core/Router.php` |
| Clickjacking | `X-Frame-Options: DENY`, `frame-ancestors 'none'` | `app/Core/App.php` |
| Accès à une page sans le droit | Permission vérifiée côté serveur avant le contrôleur (403) | `app/Security/Permission.php`, `config/routes.php` |
| Page privée réaffichée après déconnexion (bouton Retour) | `Cache-Control: no-store` | `app/Core/App.php` |

## 6. Liste de contrôle avant une démonstration ou une mise en ligne

- [ ] `APP_DEBUG=false` dans `.env`.
- [ ] `curl --noproxy '*' -I http://localhost/.env` répond `403` ou `404`, jamais `200`.
- [ ] Aucune copie du projet dans `/var/www/html` (sinon : `sudo rm -r /var/www/html/Cassin-SIO26-AP3-QCM-BAYRAM`).
- [ ] Les anciens comptes de test (`admin@example.test`…, mot de passe connu) sont supprimés de la base.
- [ ] L'ancien utilisateur MariaDB `qcm` (mot de passe `qcm_dev` resté dans l'historique Git) est supprimé : `sudo mariadb -e "DROP USER IF EXISTS 'qcm'@'localhost';"`.
- [ ] `php tests/run.php` : tous les tests réussis.

## 7. Limites connues

- Le site est en HTTP : en production, il faudrait HTTPS (certificat Let's Encrypt avec `certbot --apache`). Le cookie de session passe alors automatiquement en `Secure`.
- Le limiteur de connexion stocke les échecs dans des fichiers (`storage/cache/connexions/`) : suffisant pour un serveur, à remplacer par une table si plusieurs serveurs se partagent le site.
