-- ============================================================
-- Jeu de données de DÉVELOPPEMENT - Plateforme de QCM en ligne
-- À exécuter après create_database.sql :
--   sudo mariadb < database/create_database.sql
--   sudo mariadb < database/seed.sql
--
-- Comptes de test (mot de passe : admin123 pour les trois)
--   admin@example.test      administrateur
--   formateur@example.test  formateur
--   eleve@example.test      élève
-- À SUPPRIMER ou changer avant toute mise en production.
-- ============================================================

USE qcm_db;

-- Rôles (les intitulés sont utilisés par le code : App\Security\Auth)
INSERT INTO TypesRoles (idRole, intitule) VALUES
    (1, 'administrateur'),
    (2, 'formateur'),
    (3, 'eleve');

-- Types de question (réponse unique, réponses multiples, réponse négative, classement)
INSERT INTO TypesQuestion (IdTypeQuestion, typeQuestion) VALUES
    (1, 'unique'),
    (2, 'multiple'),
    (3, 'negative'),
    (4, 'classement');

-- Utilisateurs : mot de passe « admin123 » haché avec password_hash()
INSERT INTO Utilisateurs (idUtilisateur, nom, prenom, mail, motDePasse) VALUES
    (1, 'Admin',  'Premier', 'admin@example.test',     '$2y$10$ujI1SCqCNx9Nmdt5O4vNT..jsMHJiKJymYlf.BBrvBjYTg9RNkPdG'),
    (2, 'Durand', 'Paul',    'formateur@example.test', '$2y$10$ujI1SCqCNx9Nmdt5O4vNT..jsMHJiKJymYlf.BBrvBjYTg9RNkPdG'),
    (3, 'Benali', 'Amina',   'eleve@example.test',     '$2y$10$ujI1SCqCNx9Nmdt5O4vNT..jsMHJiKJymYlf.BBrvBjYTg9RNkPdG');

INSERT INTO Roles (idUtilisateur, idRole) VALUES
    (1, 1),
    (2, 2),
    (3, 3);

-- Matières : « Programmation PHP objet » sera affectée (donc verrouillée), les deux autres restent libres
INSERT INTO Matieres (idMatiere, nomMatiere) VALUES
    (1, 'Algorithmique'),
    (2, 'Bases de données'),
    (3, 'Programmation PHP objet');

INSERT INTO Classes (IdClasse, libelle, annee) VALUES
    (1, 'BTS SIO SLAM 2', 2026);

INSERT INTO Inscriptions (idEleve, IdClasse) VALUES
    (3, 1);

-- Le formateur Paul Durand assure « Programmation PHP objet » pour la classe BTS SIO SLAM 2
INSERT INTO Enseignements (IdEnseignement, idFormateur, idMatiere, IdClasse) VALUES
    (1, 2, 3, 1);

INSERT INTO MotsClefs (IdMotClef, libelle) VALUES
    (1, 'POO'),
    (2, 'Héritage'),
    (3, 'MVC'),
    (4, 'SQL');
