-- ============================================================
-- Données de départ - Plateforme de QCM en ligne
-- À exécuter après create_database.sql :
--   sudo mariadb < database/create_database.sql
--   sudo mariadb < database/seed.sql
--
-- Ce fichier ne contient AUCUN compte utilisateur : un mot de passe écrit ici
-- (même haché) serait connu de tous ceux qui lisent le dépôt.
-- Le premier administrateur se crée ensuite avec :
--   php database/creer-compte.php
-- puis les autres comptes depuis la page Administration › Comptes.
-- ============================================================

USE qcm_db;
-- Les accents (é, è…) sont envoyés en UTF-8, quel que soit le réglage du terminal
SET NAMES utf8mb4;

-- Rôles (les intitulés sont utilisés par le code : App\Security\Auth) - obligatoires
INSERT INTO TypesRoles (idRole, intitule) VALUES
    (1, 'administrateur'),
    (2, 'formateur'),
    (3, 'eleve');

-- Types de question (réponse unique, réponses multiples, réponse négative, classement) - obligatoires
INSERT INTO TypesQuestion (IdTypeQuestion, typeQuestion) VALUES
    (1, 'unique'),
    (2, 'multiple'),
    (3, 'negative'),
    (4, 'classement');

-- Exemples pour tester l'administration (modifiables / supprimables depuis l'application)
INSERT INTO Matieres (idMatiere, nomMatiere) VALUES
    (1, 'Algorithmique'),
    (2, 'Bases de données'),
    (3, 'Programmation PHP objet');

INSERT INTO Classes (IdClasse, libelle, annee) VALUES
    (1, 'BTS SIO SLAM 2', 2026);

INSERT INTO MotsClefs (IdMotClef, libelle) VALUES
    (1, 'POO'),
    (2, 'Héritage'),
    (3, 'MVC'),
    (4, 'SQL');
