-- ============================================================
-- Script de création de la base de données
-- Plateforme de QCM en ligne - Atelier de professionnalisation
-- ============================================================

CREATE DATABASE IF NOT EXISTS qcm_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE qcm_db;

CREATE TABLE Matieres(
   idMatiere INT AUTO_INCREMENT,
   nomMatiere VARCHAR(50),
   PRIMARY KEY(idMatiere)
) ENGINE=InnoDB;

CREATE TABLE Utilisateurs(
   idUtilisateur INT AUTO_INCREMENT,
   nom VARCHAR(50),
   prenom VARCHAR(50),
   mail VARCHAR(100),
   motDePasse VARCHAR(255),
   PRIMARY KEY(idUtilisateur),
   UNIQUE(mail)
) ENGINE=InnoDB;

CREATE TABLE TypesRoles(
   idRole INT AUTO_INCREMENT,
   intitule VARCHAR(50),
   PRIMARY KEY(idRole)
) ENGINE=InnoDB;

CREATE TABLE Classes(
   IdClasse INT AUTO_INCREMENT,
   libelle VARCHAR(50),
   annee SMALLINT,
   PRIMARY KEY(IdClasse)
) ENGINE=InnoDB;

CREATE TABLE MotsClefs(
   IdMotClef INT AUTO_INCREMENT,
   libelle VARCHAR(50),
   PRIMARY KEY(IdMotClef)
) ENGINE=InnoDB;

CREATE TABLE TypesQuestion(
   IdTypeQuestion INT AUTO_INCREMENT,
   typeQuestion VARCHAR(50),
   PRIMARY KEY(IdTypeQuestion)
) ENGINE=InnoDB;

CREATE TABLE Qcms(
   IdQcm INT AUTO_INCREMENT,
   titre VARCHAR(50),
   dateDebut DATETIME,
   dateFin DATETIME,
   nbQuestions INT,
   idMatiere INT NOT NULL,
   PRIMARY KEY(IdQcm),
   FOREIGN KEY(idMatiere) REFERENCES Matieres(idMatiere)
) ENGINE=InnoDB;

CREATE TABLE Enseignements(
   IdEnseignement INT AUTO_INCREMENT,
   idFormateur INT,
   idMatiere INT,
   IdClasse INT,
   PRIMARY KEY(IdEnseignement),
   FOREIGN KEY(idFormateur) REFERENCES Utilisateurs(idUtilisateur),
   FOREIGN KEY(idMatiere) REFERENCES Matieres(idMatiere),
   FOREIGN KEY(IdClasse) REFERENCES Classes(IdClasse)
) ENGINE=InnoDB;

CREATE TABLE Copies(
   IdCopie INT AUTO_INCREMENT,
   dateValidation DATE,
   note INT,
   IdQcm INT NOT NULL,
   idEleve INT NOT NULL,
   PRIMARY KEY(IdCopie),
   FOREIGN KEY(IdQcm) REFERENCES Qcms(IdQcm),
   FOREIGN KEY(idEleve) REFERENCES Utilisateurs(idUtilisateur)
) ENGINE=InnoDB;

CREATE TABLE Questions(
   idQuestion INT AUTO_INCREMENT,
   titreQuestion TEXT,
   commentaire TEXT,
   idFormateur INT NOT NULL,
   IdTypeQuestion INT NOT NULL,
   PRIMARY KEY(idQuestion),
   FOREIGN KEY(idFormateur) REFERENCES Utilisateurs(idUtilisateur),
   FOREIGN KEY(IdTypeQuestion) REFERENCES TypesQuestion(IdTypeQuestion)
) ENGINE=InnoDB;

CREATE TABLE ReponsesPossibles(
   IdReponsePossible INT AUTO_INCREMENT,
   libelle VARCHAR(100),
   estCorrect BOOLEAN,
   rangReponse INT,
   idQuestion INT NOT NULL,
   PRIMARY KEY(IdReponsePossible),
   FOREIGN KEY(idQuestion) REFERENCES Questions(idQuestion)
) ENGINE=InnoDB;

CREATE TABLE Roles(
   idUtilisateur INT,
   idRole INT,
   PRIMARY KEY(idUtilisateur, idRole),
   FOREIGN KEY(idUtilisateur) REFERENCES Utilisateurs(idUtilisateur),
   FOREIGN KEY(idRole) REFERENCES TypesRoles(idRole)
) ENGINE=InnoDB;

CREATE TABLE Inscriptions(
   idEleve INT,
   IdClasse INT,
   PRIMARY KEY(idEleve, IdClasse),
   FOREIGN KEY(idEleve) REFERENCES Utilisateurs(idUtilisateur),
   FOREIGN KEY(IdClasse) REFERENCES Classes(IdClasse)
) ENGINE=InnoDB;

CREATE TABLE Cibles(
   IdMotClef INT,
   IdQcm INT,
   PRIMARY KEY(IdMotClef, IdQcm),
   FOREIGN KEY(IdMotClef) REFERENCES MotsClefs(IdMotClef),
   FOREIGN KEY(IdQcm) REFERENCES Qcms(IdQcm)
) ENGINE=InnoDB;

CREATE TABLE Compositions(
   idQuestion INT,
   IdQcm INT,
   PRIMARY KEY(idQuestion, IdQcm),
   FOREIGN KEY(idQuestion) REFERENCES Questions(idQuestion),
   FOREIGN KEY(IdQcm) REFERENCES Qcms(IdQcm)
) ENGINE=InnoDB;

CREATE TABLE Evaluations(
   IdQcm INT,
   IdEnseignement INT,
   PRIMARY KEY(IdQcm, IdEnseignement),
   FOREIGN KEY(IdQcm) REFERENCES Qcms(IdQcm),
   FOREIGN KEY(IdEnseignement) REFERENCES Enseignements(IdEnseignement)
) ENGINE=InnoDB;

CREATE TABLE Qualifications(
   idQuestion INT,
   IdMotClef INT,
   PRIMARY KEY(idQuestion, IdMotClef),
   FOREIGN KEY(idQuestion) REFERENCES Questions(idQuestion),
   FOREIGN KEY(IdMotClef) REFERENCES MotsClefs(IdMotClef)
) ENGINE=InnoDB;

CREATE TABLE ChoixReponses(
   IdReponsePossible INT,
   IdCopie INT,
   rangChoisi INT,
   PRIMARY KEY(IdReponsePossible, IdCopie),
   FOREIGN KEY(IdReponsePossible) REFERENCES ReponsesPossibles(IdReponsePossible),
   FOREIGN KEY(IdCopie) REFERENCES Copies(IdCopie)
) ENGINE=InnoDB;

-- ============================================================
-- Jeu de données de test
-- ============================================================

INSERT INTO TypesRoles (intitule) VALUES ('administrateur'), ('formateur'), ('eleve');
INSERT INTO TypesQuestion (typeQuestion) VALUES ('unique'), ('multiple'), ('negative'), ('classement');

INSERT INTO Classes (libelle, annee) VALUES ('BTS SIO2 SLAM', 2026), ('BTS SIO1 SLAM', 2026);

INSERT INTO Matieres (nomMatiere) VALUES ('PHP / Developpement web'), ('Anglais');

-- Mots de passe à hasher avec password_hash() en PHP (valeur 'a_faire' en attendant)
INSERT INTO Utilisateurs (nom, prenom, mail, motDePasse) VALUES
('SCHOSSIG', 'Frederic', 'schossig@cassin.fr', 'a_faire'),
('ARMAND', 'Armand', 'kreyder@cassin.fr', 'a_faire'),
('LE', 'Raphael', 'le.raphael67@gmail.com', 'a_faire'),
('BAYRAM', 'Esad', 'bayramesadselim@gmail.com', 'a_faire'),
('MEYER', 'Matteo', 'lyonmatteo@gmail.com', 'a_faire');

-- Attribution des rôles (idUtilisateur, idRole) : 1=admin, 2=formateur, 3=eleve
INSERT INTO Roles (idUtilisateur, idRole) VALUES
(1, 1),  -- SCHOSSIG = administrateur
(2, 2),  -- KREYDER = formateur
(3, 3),  -- LE = eleve
(4, 3),  -- BAYRAM = eleve
(5, 3);  -- MEYER = eleve

INSERT INTO Inscriptions (idEleve, IdClasse) VALUES
(3, 1), (4, 1), (5, 1);

INSERT INTO Enseignements (idFormateur, idMatiere, IdClasse) VALUES
(2, 1, 1);  -- KREYDER enseigne PHP a BTS SIO2

INSERT INTO MotsClefs (libelle) VALUES ('Boucles'), ('Fonctions'), ('POO');

INSERT INTO Questions (titreQuestion, commentaire, idFormateur, IdTypeQuestion) VALUES
('Quelle fonction permet de hacher un mot de passe en PHP ?', 'password_hash() est recommandee depuis PHP 5.5', 2, 1),
('Quels mots-cles permettent de declarer une boucle en PHP ?', 'for, foreach et while sont les 3 boucles principales', 2, 2);

INSERT INTO ReponsesPossibles (libelle, estCorrect, rangReponse, idQuestion) VALUES
('password_hash()', TRUE, 1, 1),
('md5()', FALSE, 2, 1),
('for', TRUE, 1, 2),
('foreach', TRUE, 2, 2),
('while', TRUE, 3, 2),
('repeat', FALSE, 4, 2);

INSERT INTO Qualifications (idQuestion, IdMotClef) VALUES (1, 3), (2, 1);

INSERT INTO Qcms (titre, dateDebut, dateFin, nbQuestions, idMatiere) VALUES
('QCM n1 - Bases PHP', '2026-11-20 00:00:00', '2026-11-30 23:59:59', 1, 1);

INSERT INTO Compositions (idQuestion, IdQcm) VALUES (1, 1);
INSERT INTO Cibles (IdMotClef, IdQcm) VALUES (3, 1);
INSERT INTO Evaluations (IdQcm, IdEnseignement) VALUES (1, 1);
