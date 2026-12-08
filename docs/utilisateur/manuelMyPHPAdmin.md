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

### Comptes de test créés par `seed.sql`

À utiliser uniquement en développement :

| E-mail | Rôle | Mot de passe |
|---|---|---|
| `admin@example.test` | administrateur | `admin123` |
| `formateur@example.test` | formateur | `admin123` |
| `eleve@example.test` | élève | `admin123` |

### Vérifier que tout est créé
```bash
sudo mariadb -e "SHOW DATABASES;"
sudo mariadb qcm_db -e "SHOW TABLES;"
sudo mariadb qcm_db -e "SELECT idUtilisateur, mail FROM Utilisateurs;"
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
APP_DEBUG=true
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
> Hors développement, mettre `APP_DEBUG=false`.

---

## 8. Lancer et tester le projet

L'application a un point d'entrée unique : `public/index.php`. Il ne faut **pas** ouvrir ce fichier directement dans l'URL, mais le dossier `public/`. Le routeur s'occupe du reste.

### Option 1 : serveur PHP intégré (la plus simple)

Depuis la racine du projet :

```bash
php -S localhost:8000 -t public
```

Puis ouvrir :

```
http://localhost:8000/
```

Garder le terminal ouvert : les erreurs et les requêtes s'y affichent.

**Sous WSL**, le serveur tourne avec ton utilisateur et ne peut pas écrire dans `/var/lib/php/sessions` (erreur `session_start(): Permission denied`). Utiliser un dossier de sessions personnel :

```bash
mkdir -p ~/php-sessions
php -d session.save_path="$HOME/php-sessions" -S localhost:8000 -t public
```

Pour éviter de retaper la commande, ajouter un alias :

```bash
echo "alias qcm='php -d session.save_path=\$HOME/php-sessions -S localhost:8000 -t public'" >> ~/.bashrc
source ~/.bashrc
```

Ensuite, `qcm` suffit, depuis la racine du projet.

### Option 2 : avec Apache

Le projet doit être dans le dossier servi par Apache (`/var/www/html/` sous Linux). Activer la réécriture d'URL, nécessaire au fichier `public/.htaccess` :

```bash
sudo a2enmod rewrite
sudo nano /etc/apache2/apache2.conf
```

Dans le bloc `<Directory /var/www/>`, mettre `AllowOverride All`, puis :

```bash
sudo service apache2 restart
```

Donner à Apache le droit d'écrire dans les logs et les uploads :

```bash
sudo chown -R www-data:www-data storage uploads
```

Ouvrir ensuite :

```
http://localhost/Cassin-SIO26-AP3-QCM-BAYRAM/public/
```

Le routeur détecte tout seul le préfixe `/Cassin-SIO26-AP3-QCM-BAYRAM/public`. Adapter le nom du dossier si le projet a été cloné sous un autre nom.

> Apache (port 80) et le serveur PHP intégré (port 8000) peuvent tourner en même temps, mais ce sont deux adresses différentes.

### Se connecter

Sur la page de connexion, utiliser un des comptes de test de l'étape 6, par exemple `admin@example.test` / `admin123`.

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
| `session_start(): Permission denied` sur `/var/lib/php/sessions` | Lancer `php -S` avec `-d session.save_path="$HOME/php-sessions"` (étape 8, option 1) |
| Les liens ou les pages renvoient une 404 sous Apache | Activer `rewrite` et mettre `AllowOverride All` (étape 8, option 2) |
| `Access denied for user 'root'` | Créer un utilisateur dédié (étape 5) |
| `Access denied for user 'qcm_user'` | Le mot de passe de `.env` ne correspond pas à celui choisi à l'étape 5, ou l'utilisateur n'existe pas |
| `No such file or directory` (PDO) | Utiliser `127.0.0.1` au lieu de `localhost` dans `DB_HOST` |
| `Unknown database` | Le script `database/create_database.sql` n'a pas été exécuté, ou `DB_NAME` dans `.env` ne vaut pas `qcm_db` (étapes 6 et 7) |
| `Table '...' doesn't exist` | `create_database.sql` n'a pas été importé avant `seed.sql`, ou il a été importé dans une autre base |
| `Duplicate entry ... for key 'PRIMARY'` à l'import de `seed.sql` | Le seed a déjà été importé : rejouer les trois commandes de l'étape 6 pour repartir de zéro |
| Connexion impossible avec les comptes de test | `seed.sql` n'a pas été importé |
| Caractères accentués cassés | Importer avec `sudo mariadb --default-character-set=utf8mb4 < database/seed.sql` |
| Page blanche / erreur 500 | Regarder le terminal du `php -S`, ou les logs Apache : `sudo tail /var/log/apache2/error.log`. Le fichier `storage/logs/app.log` contient aussi les erreurs de l'application |
| Erreur `mbstring` | `sudo apt install php-mbstring` puis redémarrer Apache |
| Port 80, 8000 ou 3306 déjà utilisé | Fermer l'autre service (Skype, IIS, autre MySQL), ou changer le port (`php -S localhost:8080 -t public`) |
