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

## 6. Créer la base de données en local

Le projet contient un script qui crée la base et ses tables :

```
database/create_database.sql
```

### Via le terminal (méthode recommandée sous WSL)

Depuis la racine du projet :

```bash
sudo mariadb -e "DROP DATABASE IF EXISTS qcm_db;"
sudo mariadb < database/create_database.sql
```

- La première commande supprime l'ancienne base `qcm_db` si elle existe (**les données sont perdues**), ce qui permet de repartir de zéro à chaque fois.
- La seconde exécute le script, qui recrée la base et ses tables.
- `sudo mariadb` utilise l'authentification par socket : pas besoin de mot de passe root.

Pour relancer la création plus tard, il suffit de rejouer ces deux commandes.

### Vérifier que tout est créé
```bash
sudo mariadb -e "SHOW DATABASES;"
sudo mariadb qcm_db -e "SHOW TABLES;"
```

### Via phpMyAdmin (alternative)
1. Ouvrir `http://localhost/phpmyadmin` et se connecter.
2. Cliquer sur l'onglet **Importer** (en haut, sans sélectionner de base).
3. **Choisir un fichier** : sélectionner `database/create_database.sql`.
4. Laisser le format **SQL** et cliquer sur **Importer** en bas de page.
5. La base `qcm_db` apparaît dans la colonne de gauche.

> Si le script ne contient pas de ligne `CREATE DATABASE`, créer d'abord la base `qcm_db` à la main (interclassement `utf8mb4_general_ci`) et la sélectionner **avant** d'aller dans l'onglet **Importer**.

---

## 7. Configurer la connexion dans le code PHP

Chaque PC a ses propres identifiants. Adapter le fichier de configuration du projet (nom de la base, utilisateur, mot de passe) :

```php
$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=qcm_db;charset=utf8mb4',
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

## 9. Pour la personne qui partage le projet

Le script `database/create_database.sql` doit être **à jour et versionné** dans le dépôt : c'est lui que l'autre personne utilisera pour recréer la base.

Si ta base locale contient des données de test à transmettre en plus de la structure, génère un export :

```bash
sudo mariadb-dump qcm_db > database/dump_data.sql
```

Ou dans phpMyAdmin : sélectionner la base, onglet **Exporter**, méthode **Rapide**, format **SQL**, puis **Exécuter**.

L'autre personne l'importe ensuite après `create_database.sql`.

---

## Problèmes fréquents

| Problème | Solution |
|---|---|
| `Access denied for user 'root'` | Créer un utilisateur dédié (étape 5) |
| `No such file or directory` (PDO) | Utiliser `127.0.0.1` au lieu de `localhost` |
| `Unknown database` | Le script `database/create_database.sql` n'a pas été exécuté, ou le nom de la base dans le code PHP ne correspond pas (étapes 6 et 7) |
| Page blanche / erreur 500 | Voir les logs : `sudo tail /var/log/apache2/error.log` |
| Erreur `mbstring` | `sudo apt install php-mbstring` puis redémarrer Apache |
| Port 80 ou 3306 déjà utilisé | Fermer l'autre service (Skype, IIS, autre MySQL) ou changer le port |
