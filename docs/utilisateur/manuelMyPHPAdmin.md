# Guide : installer le projet et se connecter à phpMyAdmin sur un autre PC

Ce guide explique comment récupérer le projet **Cassin-SIO26-AP3-QCM-BAYRAM**, recréer la base de données et se connecter à phpMyAdmin.

---

## 1. Prérequis

Il faut un serveur web, PHP et MariaDB/MySQL. Deux options :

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
sudo apt install apache2 php php-mysql php-mbstring mariadb-server phpmyadmin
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

Sur Linux, `root` utilise l'authentification par socket et phpMyAdmin le refuse souvent. Créer un utilisateur dédié :

```bash
sudo mariadb
```
```sql
CREATE USER 'qcm_user'@'localhost' IDENTIFIED BY 'un_mot_de_passe';
GRANT ALL PRIVILEGES ON *.* TO 'qcm_user'@'localhost' WITH GRANT OPTION;
FLUSH PRIVILEGES;
EXIT;
```

Se connecter ensuite à phpMyAdmin avec `qcm_user` et le mot de passe choisi.

---

## 6. Importer la base de données

Le code seul ne contient **pas** les données. Il faut importer le fichier SQL fourni avec le projet (par exemple `database.sql` ou `dump.sql`).

### Via phpMyAdmin
1. Cliquer sur **Nouvelle base de données**, saisir le nom (ex. `qcm`), interclassement `utf8mb4_general_ci`, puis **Créer**.
2. Sélectionner la base, onglet **Importer**.
3. Choisir le fichier `.sql`, puis **Exécuter**.

### Via le terminal
```bash
mysql -u root -p -e "CREATE DATABASE qcm CHARACTER SET utf8mb4;"
mysql -u root -p qcm < database.sql
```

---

## 7. Configurer la connexion dans le code PHP

Chaque PC a ses propres identifiants. Adapter le fichier de configuration du projet (nom de la base, utilisateur, mot de passe) :

```php
$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=qcm;charset=utf8mb4',
    'root',          // ou qcm_user sous Linux/WSL
    '',              // mot de passe (vide par défaut sous XAMPP)
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
```

> Ne jamais publier ses vrais mots de passe sur Git. Utiliser un fichier `config.example.php` versionné et un `config.php` local listé dans `.gitignore`.

---

## 8. Tester le projet

```
http://localhost/Cassin-SIO26-AP3-QCM-BAYRAM/public/
```

---

## 9. Pour la personne qui partage le projet : exporter sa base

Avant d'envoyer le code, générer un fichier SQL à joindre :

```bash
mysqldump -u root -p qcm > database.sql
```

Ou dans phpMyAdmin : sélectionner la base, onglet **Exporter**, méthode **Rapide**, format **SQL**, puis **Exécuter**.

Ajouter `database.sql` au dépôt, ou l'envoyer séparément.

---

## Problèmes fréquents

| Problème | Solution |
|---|---|
| `Access denied for user 'root'` | Créer un utilisateur dédié (étape 5) |
| `No such file or directory` (PDO) | Utiliser `127.0.0.1` au lieu de `localhost` |
| `Unknown database` | La base n'a pas été créée ou importée (étape 6) |
| Page blanche / erreur 500 | Voir les logs : `sudo tail /var/log/apache2/error.log` |
| Erreur `mbstring` | `sudo apt install php-mbstring` puis redémarrer Apache |
| Port 80 ou 3306 déjà utilisé | Fermer l'autre service (Skype, IIS, autre MySQL) ou changer le port |
