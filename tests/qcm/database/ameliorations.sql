USE qcm_platform;

-- OPTIONNEL : améliorations proposées au schéma du professeur. À lui soumettre avant de les appliquer.
-- L'application fonctionne sans ce fichier (les contrôles sont aussi faits en PHP).

-- 1. Une adresse e-mail dépasse souvent 20 caractères.
ALTER TABLE Utilisateurs MODIFY mail VARCHAR(190) NOT NULL;

-- 2. Empêcher les doublons directement dans la base.
ALTER TABLE Matieres      ADD UNIQUE (nomMatiere);
ALTER TABLE MotsClefs     ADD UNIQUE (libelle);
ALTER TABLE Classes       ADD UNIQUE (libelle, annee);
ALTER TABLE Enseignements ADD UNIQUE (IdClasse, idMatiere);   -- un seul formateur par matière et par classe
ALTER TABLE Copies        ADD UNIQUE (IdQcm, idEleve);        -- une seule copie par étudiant et par QCM

-- 3. La validation d'une copie doit garder l'heure, et rester vide tant que la copie n'est pas validée.
ALTER TABLE Copies MODIFY dateValidation DATETIME NULL;
