---
title: Routes de l'application
author: LE Raphaël, BAYRAM Esadselim, MEYER Mattéo
subject: Documentation technique
---
# Routes de l'application

**Date de création** : 30/11/2026

Toutes les routes sont déclarées dans `config/routes.php` (chargé par `app/Core/App.php`). Une requête `HEAD` suit la même route que `GET`. Les requêtes autres que GET doivent porter le jeton CSRF
(champ `_csrf` du formulaire, ou en-tête `X-CSRF-Token` pour un appel `fetch`), sinon la réponse est **419**.

| Méthode | URL | Contrôleur::méthode | Accès | Rôle |
|---|---|---|---|---|
| GET | `/connexion` | `AuthController::showLogin` | public | Formulaire de connexion |
| POST | `/connexion` | `AuthController::login` | public | Vérifie e-mail / mot de passe, ouvre la session ; refuse pendant 15 min après 5 échecs pour le même couple (IP, e-mail) |
| POST | `/deconnexion` | `AuthController::logout` | public | Ferme la session |
| GET | `/` | `HomeController::index` | connecté | Redirige vers l'accueil du rôle |
| GET | `/tableau-de-bord` | `HomeController::dashboard` | connecté | Accueil formateur / élève (provisoire) |
| GET | `/profil` | `UserController::profile` | connecté | Informations du compte |
| GET | `/admin/matieres` | `MatiereController::index` | `GERER_MATIERES` | Liste (recherche : `?q=`) + formulaire d'ajout |
| POST | `/admin/matieres` | `MatiereController::store` | `GERER_MATIERES` | Création |
| GET | `/admin/matieres/{id}/modifier` | `MatiereController::edit` | `GERER_MATIERES` | Formulaire de modification |
| POST | `/admin/matieres/{id}` | `MatiereController::update` | `GERER_MATIERES` | Modification (refusée si la matière est affectée) |
| POST | `/admin/matieres/{id}/supprimer` | `MatiereController::destroy` | `GERER_MATIERES` | Suppression (refusée si la matière est affectée) |
| GET | `/admin/comptes` | `CompteController::index` | `GERER_COMPTES` | Liste (filtre `?role=formateur\|eleve\|administrateur`, recherche `?q=`) |
| GET | `/admin/comptes/nouveau` | `CompteController::create` | `GERER_COMPTES` | Formulaire de création |
| POST | `/admin/comptes` | `CompteController::store` | `GERER_COMPTES` | Création (mot de passe haché, rôles, matières du formateur) |
| GET | `/admin/comptes/{id}/modifier` | `CompteController::edit` | `GERER_COMPTES` | Formulaire de modification |
| POST | `/admin/comptes/{id}` | `CompteController::update` | `GERER_COMPTES` | Modification (mot de passe vide = inchangé) |
| POST | `/admin/comptes/{id}/supprimer` | `CompteController::destroy` | `GERER_COMPTES` | Suppression (refusée pour son propre compte ou un compte qui a des questions, des copies ou des classes) |
| GET | `/admin/classes` | `ClasseController::index` | `GERER_CLASSES` | Liste (filtre `?annee=2026`) + formulaire de création |
| POST | `/admin/classes` | `ClasseController::store` | `GERER_CLASSES` | Création (nom unique pour une même année) |
| GET | `/admin/classes/{id}` | `ClasseController::show` | `GERER_CLASSES` | Fiche : nom, année, étudiants, matières et formateurs |
| POST | `/admin/classes/{id}` | `ClasseController::update` | `GERER_CLASSES` | Renommer / changer d'année |
| POST | `/admin/classes/{id}/supprimer` | `ClasseController::destroy` | `GERER_CLASSES` | Suppression (refusée si un QCM a été programmé pour la classe) |
| POST | `/admin/classes/{id}/etudiants` | `ClasseController::inscrire` | `GERER_CLASSES` | Inscrire des étudiants (champ `eleves[]`) |
| POST | `/admin/classes/{id}/etudiants/{idEleve}/retirer` | `ClasseController::desinscrire` | `GERER_CLASSES` | Retirer un étudiant (refusé s'il a une copie dans la classe) |
| POST | `/admin/classes/{id}/enseignements` | `ClasseController::ajouterEnseignement` | `GERER_CLASSES` | Ajouter une matière et son formateur (champ `association` = `idMatiere-idFormateur`) |
| POST | `/admin/classes/{id}/enseignements/{idEnseignement}/retirer` | `ClasseController::retirerEnseignement` | `GERER_CLASSES` | Retirer une matière (refusé si un QCM l'utilise) |
| GET | `/questions` | `QuestionController::index` | `GERER_QUESTIONS` | Banque de questions : filtres `?q=`, `?type=`, `?mot_clef=`, `?statut=libre\|utilisee`, pages `?page=` (20 par page) |
| GET | `/questions/nouvelle` | `QuestionController::create` | `GERER_QUESTIONS` | Formulaire de création |
| POST | `/questions` | `QuestionController::store` | `GERER_QUESTIONS` | Création (`type`, `titre`, `propositions[]`, `correctes[]`, `commentaire`, `mots_clefs[]`) |
| GET | `/questions/{id}` | `QuestionController::show` | `GERER_QUESTIONS` | Fiche de la question (bonnes réponses, ordre, mots clefs) |
| GET | `/questions/{id}/modifier` | `QuestionController::edit` | `GERER_QUESTIONS` | Formulaire de modification (refusé si un QCM utilise la question) |
| POST | `/questions/{id}` | `QuestionController::update` | `GERER_QUESTIONS` | Modification (refusée si un QCM utilise la question) |
| POST | `/questions/{id}/supprimer` | `QuestionController::destroy` | `GERER_QUESTIONS` | Suppression (refusée si un QCM utilise la question) |
| POST | `/questions/{id}/dupliquer` | `QuestionController::duplicate` | `GERER_QUESTIONS` | Copie modifiable, puis redirection vers son formulaire |
| GET | `/admin/mots-clefs` | `MotClefController::index` | `GERER_MOTS_CLEFS` | Liste (recherche : `?q=`) + formulaire d'ajout |
| POST | `/admin/mots-clefs` | `MotClefController::store` | `GERER_MOTS_CLEFS` | Création |
| GET | `/admin/mots-clefs/{id}/modifier` | `MotClefController::edit` | `GERER_MOTS_CLEFS` | Formulaire de modification |
| POST | `/admin/mots-clefs/{id}` | `MotClefController::update` | `GERER_MOTS_CLEFS` | Modification (refusée si le mot clef est utilisé) |
| POST | `/admin/mots-clefs/{id}/supprimer` | `MotClefController::destroy` | `GERER_MOTS_CLEFS` | Suppression (refusée si le mot clef est utilisé) |

## Codes de réponse

| Code | Cas |
|---|---|
| 302 | Redirection (après un enregistrement, ou vers `/connexion` si l'utilisateur n'est pas connecté) |
| 403 | Utilisateur connecté sans la permission requise |
| 404 | Route ou enregistrement inexistant (un paramètre `{id}`, `{idEleve}`… non numérique donne aussi 404) |
| 419 | Jeton CSRF absent ou invalide |
| 500 | Erreur interne : page générique, détail dans `storage/logs/app.log` (jamais affiché si `APP_DEBUG=false`) |

## Permissions par rôle (`app/Security/Permission.php`)

| Permission | administrateur | formateur | eleve |
|---|:-:|:-:|:-:|
| `GERER_MATIERES`, `GERER_COMPTES`, `GERER_CLASSES`, `GERER_MOTS_CLEFS` | ✓ | | |
| `GERER_QUESTIONS` | ✓ | ✓ | |
| `CONFIGURER_QCM` | | ✓ | |
| `PASSER_QCM` | | | ✓ |

## Prévu (appels JavaScript du passage de QCM)

`public/assets/js/QuizPlayer.js` appelle déjà `POST /api/tentatives/{id}/reponse` et `POST /api/tentatives/{id}/valider`.
Ces routes restent à créer côté PHP (elles enregistreront `ChoixReponses` et valideront la `Copie`).
