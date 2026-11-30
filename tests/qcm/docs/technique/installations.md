# Installation pour le développement (WSL Ubuntu)

## Prérequis

PHP 8.1 ou plus, MariaDB (ou MySQL 8), extensions `pdo_mysql` et `mbstring`.

## Étapes

1. Installer les paquets :
   ```bash
   sudo apt update
   sudo apt install -y php-cli php-mysql php-mbstring mariadb-server unzip
   ```
2. Démarrer MariaDB (à refaire après chaque redémarrage de WSL sans `systemd`) :
   ```bash
   sudo service mariadb start
   ```
3. Créer la base à partir du schéma du professeur, puis ajouter les données de départ, depuis la racine du projet. Attention : la première commande efface une éventuelle ancienne base `qcm_platform`.
   ```bash
   sudo mariadb -e "DROP DATABASE IF EXISTS qcm_platform; CREATE DATABASE qcm_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   sudo mariadb qcm_platform < database/QCM.sql
   sudo mariadb qcm_platform < database/seed.sql
   ```
   `QCM.sql` est le fichier du professeur, utilisé tel quel. `seed.sql` crée les trois rôles (`admin`, `formateur`, `etudiant`), les types de questions et le compte administrateur.
4. Créer l'utilisateur de l'application (le compte `root` de MariaDB ne s'utilise pas depuis PHP sur Ubuntu) :
   ```bash
   sudo mariadb -e "CREATE USER 'qcm'@'localhost' IDENTIFIED BY 'qcm_dev'; GRANT ALL ON qcm_platform.* TO 'qcm'@'localhost';"
   ```
5. Renseigner la connexion :
   ```bash
   cp config/database.php config/database.local.php
   nano config/database.local.php
   ```
   Mettre `'user' => 'qcm'` et `'pass' => 'qcm_dev'`.
6. Lancer le serveur : `php -S localhost:8000 -t public`, puis ouvrir http://localhost:8000.
7. Compte de départ (développement uniquement) : `admin@example.test` / `admin123`.

## Lancer les tests

```bash
php tests/run.php
```

## Problèmes fréquents

| Message | Cause | Solution |
| --- | --- | --- |
| `could not find driver` | Extension manquante | `sudo apt install php-mysql` |
| `Access denied for user` | Mauvais identifiants | Vérifier `config/database.local.php` et l'étape 4 |
| `Connection refused` | MariaDB arrêté | `sudo service mariadb start` |
| Page blanche « Erreur interne » | Exception PHP | Lire `storage/logs/app.log` |
