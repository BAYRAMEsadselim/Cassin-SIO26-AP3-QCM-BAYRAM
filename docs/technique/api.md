---
title: Routes de l'application
author: LE Raphaël, BAYRAM Esadselim, MEYER Mattéo
subject: Documentation technique
---
# Routes de l'application

**Date de création** : 30/11/2026

Toutes les routes sont déclarées dans `public/index.php`. Les requêtes autres que GET doivent porter le jeton CSRF
(champ `_csrf` du formulaire, ou en-tête `X-CSRF-Token` pour un appel `fetch`), sinon la réponse est **419**.

| Méthode | URL | Contrôleur::méthode | Accès | Rôle |
|---|---|---|---|---|
| GET | `/connexion` | `AuthController::showLogin` | public | Formulaire de connexion |
| POST | `/connexion` | `AuthController::login` | public | Vérifie e-mail / mot de passe, ouvre la session |
| POST | `/deconnexion` | `AuthController::logout` | public | Ferme la session |
| GET | `/` | `HomeController::index` | connecté | Redirige vers l'accueil du rôle |
| GET | `/tableau-de-bord` | `HomeController::dashboard` | connecté | Accueil formateur / élève (provisoire) |
| GET | `/profil` | `UserController::profile` | connecté | Informations du compte |
| GET | `/admin/matieres` | `MatiereController::index` | `GERER_MATIERES` | Liste (recherche : `?q=`) + formulaire d'ajout |
| POST | `/admin/matieres` | `MatiereController::store` | `GERER_MATIERES` | Création |
| GET | `/admin/matieres/{id}/modifier` | `MatiereController::edit` | `GERER_MATIERES` | Formulaire de modification |
| POST | `/admin/matieres/{id}` | `MatiereController::update` | `GERER_MATIERES` | Modification (refusée si la matière est affectée) |
| POST | `/admin/matieres/{id}/supprimer` | `MatiereController::destroy` | `GERER_MATIERES` | Suppression (refusée si la matière est affectée) |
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
| 404 | Route ou enregistrement inexistant |
| 419 | Jeton CSRF absent ou invalide |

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
