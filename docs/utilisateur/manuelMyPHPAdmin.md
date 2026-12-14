# Guide : installer le projet et se connecter à phpMyAdmin sur un autre PC

Ce guide explique comment récupérer le projet **Cassin-SIO26-AP3-QCM-BAYRAM**, recréer la base de données, la remplir avec des données de test, lancer le site et se connecter à phpMyAdmin.

---

## 1. Prérequis

Il faut un serveur web (ou le serveur intégré de PHP), PHP et MariaDB/MySQL. Deux options :

### Option A : Windows (le plus simple)
Installer **XAMPP**, **WAMP** ou **Laragon**. Ils fournissent Apache, PHP, MariaDB et phpMyAdmin.

- XAMPP : https://www.apachefriends.org
- Laragon : https://laragon.org

Placer le projet dans :
- XAMPP : `C:\xampp\htdocs\`
- WAMP : `C:\wamp64\www\`
- Laragon : `C:\laragon\www\`

### Option B : Linux / WSL (Ubuntu)
```bash
sudo apt update
sudo apt install apache2 php php-mysql php-mbstring php-xml mariadb-server phpmyadmin
```
Pendant l'installation de phpMyAdmin : cocher `apache2` (barre d'espace), puis accepter la configuration de la base avec dbconfig-common.

Si l'URL `/phpmyadmin` donne une 404 :
```bash
sudo ln -s /usr/share/phpmyadmin /var/www/html/phpmyadmin
```

Placer le projet dans `/var/www/html/`.

---

## 2. Récupérer le projet

```bash
cd ~                        # dans le dossier personnel, PAS dans /var/www/html
git clone <url_du_depot>
cd Cassin-SIO26-AP3-QCM-BAYRAM
git checkout developV2      # branche d'intégration utilisée pour les tests
git branch                  # vérifier : * developV2
```

---

## 3. Démarrer les services

### XAMPP / WAMP / Laragon
Lancer **Apache** et **MySQL/MariaDB** depuis le panneau de contrôle.

### Linux / WSL
```bash
sudo service apache2 start
sudo service mariadb start
```

> Si tu utilises uniquement le serveur intégré de PHP (étape 8, option 1), Apache n'est pas nécessaire. Il reste utile pour phpMyAdmin.

---

## 4. Ouvrir phpMyAdmin

Dans le navigateur :

```
http://localhost/phpmyadmin
```

Si ça ne fonctionne pas, essayer `http://127.0.0.1/phpmyadmin`.

### Identifiants par défaut

| Environnement | Utilisateur | Mot de passe |
|---|---|---|
| XAMPP / WAMP / Laragon | `root` | *(vide)* |
| Linux / WSL | `root` refusé en général | voir étape 5 |

---

## 5. Créer un utilisateur MySQL (Linux / WSL)

Sur Linux, `root` utilise l'authentification par socket et phpMyAdmin le refuse souvent. De plus, l'application se connecte avec l'utilisateur `qcm_user` (voir étape 7). Créer cet utilisateur :

```bash
sudo mariadb
```
```sql
CREATE USER 'qcm_user'@'localhost' IDENTIFIED BY 'un_mot_de_passe';
GRANT ALL PRIVILEGES ON qcm_db.* TO 'qcm_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Les droits sont limités à la base `qcm_db`, ce qui suffit pour l'application et pour voir la base dans phpMyAdmin.

> Si tu veux aussi pouvoir créer ou supprimer d'autres bases depuis phpMyAdmin, remplace `qcm_db.*` par `*.*` et ajoute `WITH GRANT OPTION`. À éviter en dehors d'un poste de développement.

Se connecter ensuite à phpMyAdmin avec `qcm_user` et le mot de passe choisi.

---

## 6. Créer la base de données en local

Le projet contient deux scripts dans le dossier `database/` :

| Script | Rôle |
|---|---|
| `create_database.sql` | Crée la base `qcm_db` et ses tables (la structure) |
| `seed.sql` | Insère les données de test (rôles, comptes, matières, classes, questions...) |

**L'ordre compte** : toujours `create_database.sql` d'abord, puis `seed.sql`.

### Via le terminal (méthode recommandée sous WSL)

Depuis la racine du projet :

```bash
sudo mariadb -e "DROP DATABASE IF EXISTS qcm_db;"
sudo mariadb < database/create_database.sql
sudo mariadb < database/seed.sql
```

- La première commande supprime l'ancienne base `qcm_db` si elle existe (**les données sont perdues**), ce qui permet de repartir de zéro à chaque fois.
- La deuxième exécute le script de structure, qui recrée la base et ses tables.
- La troisième remplit les tables avec les données de test.
- `sudo mariadb` utilise l'authentification par socket : pas besoin de mot de passe root.

Pour tout réinitialiser plus tard, il suffit de rejouer ces trois commandes.

### Aucun compte de test

`seed.sql` ne crée **aucun compte** : un mot de passe écrit dans le dépôt (même haché) serait connu de tous.
Le premier administrateur se crée à l'étape 8, avec `php database/creer-compte.php`.

### Vérifier que tout est créé
```bash
sudo mariadb -e "SHOW DATABASES;"
sudo mariadb qcm_db -e "SHOW TABLES;"
sudo mariadb qcm_db -e "SELECT * FROM TypesRoles;"
```

### Via phpMyAdmin (alternative)
1. Ouvrir `http://localhost/phpmyadmin` et se connecter.
2. Cliquer sur l'onglet **Importer** (en haut, sans sélectionner de base).
3. **Choisir un fichier** : sélectionner `database/create_database.sql`.
4. Laisser le format **SQL** et cliquer sur **Importer** en bas de page.
5. La base `qcm_db` apparaît dans la colonne de gauche.
6. Sélectionner `qcm_db`, puis refaire l'import avec `database/seed.sql`.

> Si le script ne contient pas de ligne `CREATE DATABASE`, créer d'abord la base `qcm_db` à la main (interclassement `utf8mb4_unicode_ci`) et la sélectionner **avant** d'aller dans l'onglet **Importer**.

---

## 7. Configurer la connexion dans le code PHP

Chaque PC a ses propres identifiants. Ils ne sont pas écrits dans le code mais dans un fichier `.env` à la racine du projet, lu par `config/database.php` :

```bash
cp env.example .env
nano .env
```

Puis renseigner dans `.env` :

```
APP_DEBUG=false
DB_HOST=127.0.0.1
DB_NAME=qcm_db
DB_USER=qcm_user      # ou root sous XAMPP
DB_PASSWORD=          # le mot de passe choisi à l'étape 5 (vide par défaut sous XAMPP)
DB_CHARSET=utf8mb4
```

> Si le mot de passe contient `#` ou des espaces, le mettre entre guillemets : `DB_PASSWORD="mon#motdepasse"`.
>
> Le fichier `.env` est listé dans `.gitignore` : il n'est jamais publié sur Git. Seul `env.example` (sans mot de passe) est versionné.
>
> `APP_DEBUG=false` : les erreurs ne s'affichent jamais dans la page (seulement dans les journaux, voir étape 8).
> Mettre `true` uniquement sur son propre PC, le temps de déboguer.
>
> Ne jamais copier le contenu de `.env` dans un message, une capture d'écran partagée ou la documentation.

---

## 8. Lancer et tester le projet (avec Apache)

Le site est servi par **Apache**, plus par le serveur intégré `php -S`. Apache ne sert que le dossier `public/` :
`.env`, `config/`, `database/`, `.git/`… ne sont jamais accessibles par le web.

> Ne pas cloner le projet dans `/var/www/html` : avec la configuration par défaut d'Ubuntu, Apache y sert tout le dossier
> et `http://localhost/Cassin-SIO26-AP3-QCM-BAYRAM/.env` afficherait le mot de passe de la base. Le projet reste dans le dossier personnel.

### Installer le site dans Apache (une seule fois)

Depuis la racine du projet (XAMPP doit être arrêté sous Windows) :

```bash
sudo apt install apache2 libapache2-mod-php php-mysql php-mbstring   # si ce n'est pas déjà fait
sudo bash config/apache/installer.sh
```

Le script crée l'hôte virtuel, règle les droits (`storage/`, `uploads/`, `.env`) et redémarre Apache.
Il affiche à la fin `Site installé : http://localhost`.

### Créer le premier administrateur

```bash
php database/creer-compte.php
```

Le script demande le rôle (Entrée = administrateur), le prénom, le nom, l'e-mail et le mot de passe (8 caractères minimum, il ne s'affiche pas pendant la saisie).
Les autres comptes (formateurs, étudiants) se créent ensuite dans l'application : **Administration › Comptes**.

### Ouvrir le site

```
http://localhost/
```

Le site s'ouvre en tapant simplement `localhost` dans la barre d'adresse. phpMyAdmin reste à son adresse habituelle : http://localhost/phpmyadmin.

Après chaque redémarrage du PC ou de WSL :

```bash
sudo service mariadb start && sudo service apache2 start
```

### En cas d'erreur

Aucune erreur n'est affichée dans la page (`APP_DEBUG=false`) : c'est voulu, pour ne pas montrer d'informations aux visiteurs. Pour voir le détail :

```bash
sudo tail -f /var/log/apache2/qcm-error.log
tail -f storage/logs/app.log
```

Sur son propre PC uniquement, mettre `APP_DEBUG=true` dans `.env` affiche les erreurs dans la page.

---

## 9. Pour la personne qui partage le projet

Les scripts `database/create_database.sql` et `database/seed.sql` doivent être **à jour et versionnés** dans le dépôt : ce sont eux que l'autre personne utilisera pour recréer la base.

Si ta base locale contient des données supplémentaires à transmettre, génère un export :

```bash
sudo mariadb-dump qcm_db > database/dump_data.sql
```

Ou dans phpMyAdmin : sélectionner la base, onglet **Exporter**, méthode **Rapide**, format **SQL**, puis **Exécuter**.

L'autre personne l'importe ensuite après `create_database.sql` (et à la place de `seed.sql` si le dump contient déjà les mêmes données, pour éviter les doublons).

---

## Problèmes fréquents

| Problème | Solution |
|---|---|
| `Not Found` d'Apache en ouvrant `public/index.php` | Ouvrir le dossier `http://localhost/NOM_DU_DOSSIER/public/` (pas le fichier), ou utiliser le serveur PHP intégré (étape 8). Vérifier que le projet est bien dans `/var/www/html/` |
| `Permission denied` dans `qcm-error.log` | Relancer `sudo bash config/apache/installer.sh`, qui remet les droits de `storage/`, `uploads/` et `.env` |
| « Trop de tentatives de connexion » | 5 mots de passe faux de suite pour ce compte : attendre 15 minutes (ou supprimer `storage/cache/connexions/`) |
| Les liens ou les pages renvoient une 404 sous Apache | Activer `rewrite` et mettre `AllowOverride All` (étape 8, option 2) |
| `Access denied for user 'root'` | Créer un utilisateur dédié (étape 5) |
| `Access denied for user 'qcm_user'` | Le mot de passe de `.env` ne correspond pas à celui choisi à l'étape 5, ou l'utilisateur n'existe pas |
| `No such file or directory` (PDO) | Utiliser `127.0.0.1` au lieu de `localhost` dans `DB_HOST` |
| `Unknown database` | Le script `database/create_database.sql` n'a pas été exécuté, ou `DB_NAME` dans `.env` ne vaut pas `qcm_db` (étapes 6 et 7) |
| `Table '...' doesn't exist` | `create_database.sql` n'a pas été importé avant `seed.sql`, ou il a été importé dans une autre base |
| `Duplicate entry ... for key 'PRIMARY'` à l'import de `seed.sql` | Le seed a déjà été importé : rejouer les trois commandes de l'étape 6 pour repartir de zéro |
| Connexion impossible avec les comptes de test | `seed.sql` n'a pas été importé |
| Caractères accentués cassés | Importer avec `sudo mariadb --default-character-set=utf8mb4 < database/seed.sql` |
| « Une erreur est survenue » / erreur 500 | Lire `sudo tail /var/log/apache2/qcm-error.log` et `storage/logs/app.log` (le plus souvent : MariaDB arrêté ou mot de passe de `.env` faux) |
| Erreur `mbstring` | `sudo apt install php-mbstring` puis redémarrer Apache |
| « Service Unavailable » (erreur 503) | PHP-FPM est arrêté (PC où `installer.sh` affiche `PHP : PHP-FPM`) : `sudo service php8.5-fpm start` (mettre la version affichée par le script) |
| Port 80 ou 3306 déjà utilisé | Fermer l'autre service (XAMPP, Skype, IIS, autre MySQL). Si le port 80 ne peut pas être libéré : `sudo bash config/apache/installer.sh 8080`, puis http://localhost:8080 |
