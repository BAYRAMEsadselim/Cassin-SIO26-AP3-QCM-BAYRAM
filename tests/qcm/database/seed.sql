-- Données de départ pour le schéma du professeur (database/QCM.sql). À importer APRÈS QCM.sql.

-- Les trois rôles attendus par l'application (orthographe exacte, en minuscules)
INSERT INTO TypesRoles (intitule) VALUES ('admin'), ('formateur'), ('etudiant');

-- Les quatre types de questions
INSERT INTO TypesQuestion (typeQuestion) VALUES ('unique'), ('multiple'), ('negative'), ('classement');

-- Compte de DÉVELOPPEMENT uniquement : admin@example.test / admin123 (à changer ou supprimer en production)
INSERT INTO Utilisateurs (nom, prenom, mail, motDePasse)
VALUES ('Admin', 'Premier', 'admin@example.test', '$2y$10$KpjKNblIC..zjlrKTINCie/9luxa3mwbCgIKUv1l/cKO1kXoEEnr2');

INSERT INTO Roles (idUtilisateur, idRole)
SELECT u.idUtilisateur, t.idRole
FROM Utilisateurs u, TypesRoles t
WHERE u.mail = 'admin@example.test' AND t.intitule = 'admin';

INSERT INTO Matieres (nomMatiere) VALUES ('Algorithmique'), ('Bases de données');
