---
title: Étude technique - Conception de l'application
author: LE Raphaël, BAYRAM Esadselim, MEYER Mattéo
creator: Typora inc.
subject: Documentation technique
header:
footer: ${title} - ${author} - Page ${pageNo} / ${totalPages}
---
# Étude technique - Conception de l'application

------

**Date de création** : 23/11/2026
**Date de modification** : 23/11/2026
**Sommaire :**

> [TOC]

<div style="page-break-after:always"></div>

## 1. Charte graphique

### 1.1. Identité visuelle

| Élément | Choix |
|---|---|
| Couleur principale | Bleu `#2563EB` (actions, liens, boutons) |
| Couleur secondaire | Gris `#64748B` (texte secondaire, bordures) |
| Couleur succès | Vert `#16A34A` (bonne réponse, validation) |
| Couleur erreur | Rouge `#DC2626` (mauvaise réponse, suppression) |
| Police | Système (Segoe UI / Arial) |
| Style | Interface sobre, orientée formulaire et tableaux |

### 1.2. Logique de navigation

```mermaid
flowchart TD
    A[Page de connexion] -->|Formateur| B[Tableau de bord Formateur]
    A -->|Eleve| C[Tableau de bord Eleve]
    A -->|Administrateur| D[Tableau de bord Administrateur]

    B --> B1[Mes matieres / classes]
    B --> B2[Gestion des questions]
    B --> B3[Configurer un QCM]
    B --> B4[Resultats des eleves]

    C --> C1[Liste des QCM de ma classe]
    C1 -->|QCM passe| C2[Voir mes resultats]
    C1 -->|QCM en cours| C3[Repondre au QCM]

    D --> D1[Gestion des comptes]
    D --> D2[Gestion des matieres]
    D --> D3[Gestion des classes]
    D --> D4[Gestion des mots cles]
```

### 1.3. Maquettes des écrans (wireframes)

**Écran de connexion**
```
┌──────────────────────────────┐
│   Plateforme QCM              │
│                                │
│   Email      [______________] │
│   Mot de passe [____________] │
│                                │
│          [ Se connecter ]      │
└──────────────────────────────┘
```

**Tableau de bord Élève (liste des QCM)**
```
┌───────────────────────────────────────────┐
│  Mes QCM - Classe BTS SIO2                 │
│  Filtres : [Matière ▾] [Date ▾]            │
│ ─────────────────────────────────────────  │
│  Mathématiques - QCM n°3   (à venir)        │
│  Anglais - QCM n°2         [Répondre]       │
│  PHP - QCM n°1             [Voir résultat]  │
└───────────────────────────────────────────┘
```

**Tableau de bord Formateur (configurer un QCM)**
```
┌───────────────────────────────────────────┐
│  Nouveau QCM                                │
│  Titre          [_________________]         │
│  Matière        [Choisir ▾]                 │
│  Classe         [Choisir ▾]                 │
│  Nb questions   [___]                       │
│  Mots clés      [x] Boucles [x] Fonctions   │
│  Date début     [__/__/____]                │
│  Date fin       [__/__/____]                │
│                     [ Générer le QCM ]      │
└───────────────────────────────────────────┘
```

**Administration des comptes**
```
┌───────────────────────────────────────────┐
│  Comptes utilisateurs          [+ Ajouter]  │
│ ─────────────────────────────────────────  │
│  Nom         Rôle        Actions            │
│  Dupont J.   Formateur   [Modifier][Suppr.] │
│  Martin L.   Élève       [Modifier][Suppr.] │
└───────────────────────────────────────────┘
```

<div style="page-break-after:always"></div>

## 2. Diagramme de contexte statique

```mermaid
graph TD
    Admin((Administrateur))
    Formateur((Formateur))
    Eleve((Eleve))
    Plateforme[Plateforme de QCM en ligne]
    BDD[(Base de donnees MariaDB)]

    Admin -->|Gere comptes, matieres, classes, mots cles| Plateforme
    Formateur -->|Gere questions, configure QCM, consulte resultats| Plateforme
    Eleve -->|Consulte et repond aux QCM| Plateforme
    Plateforme -->|Lit / ecrit| BDD
```

<div style="page-break-after:always"></div>

## 3. Diagramme de cas d'utilisation

```mermaid
flowchart LR
    Admin((Administrateur))
    Formateur((Formateur))
    Eleve((Eleve))

    subgraph Plateforme QCM
        UC1[Gerer les comptes utilisateurs]
        UC2[Gerer les matieres]
        UC3[Gerer les classes]
        UC4[Gerer les mots cles]
        UC5[Gerer les questions]
        UC6[Configurer un QCM]
        UC7[Generer automatiquement les questions du QCM]
        UC8[Consulter la liste des QCM de sa classe]
        UC9[Repondre a un QCM]
        UC10[Consulter ses resultats]
        UC11[Se connecter]
    end

    Admin --> UC1
    Admin --> UC2
    Admin --> UC3
    Admin --> UC4

    Formateur --> UC5
    Formateur --> UC6
    UC6 --> UC7

    Eleve --> UC8
    Eleve --> UC9
    Eleve --> UC10

    Admin --> UC11
    Formateur --> UC11
    Eleve --> UC11
```

### Description textuelle - cas d'utilisation « Répondre à un QCM »

- **Acteur** : Élève
- **Préconditions** : l'élève est connecté, le QCM est dans l'intervalle de dates prévu, l'élève n'a pas déjà validé ce QCM.
- **Scénario nominal** :
    1. L'élève sélectionne un QCM « en cours » dans sa liste.
    2. Le système affiche les questions associées au QCM.
    3. L'élève répond à chaque question.
    4. L'élève valide le QCM.
    5. Le système enregistre les réponses (table `reponse_eleve`) et calcule le résultat.
- **Enchaînement alternatif** : l'élève quitte sans valider → ses réponses ne sont pas enregistrées, le QCM reste accessible en « à faire ».
- **Postconditions** : le QCM est marqué comme validé pour cet élève, il peut uniquement en consulter le résultat.

### Description textuelle - cas d'utilisation « Configurer un QCM »

- **Acteur** : Formateur
- **Préconditions** : le formateur est connecté et affecté à au moins une matière/classe (table `affectation`).
- **Scénario nominal** :
    1. Le formateur crée un QCM (titre, matière, classe, dates).
    2. Il indique le nombre de questions souhaité et les mots clés thématiques.
    3. Le système sélectionne aléatoirement les questions correspondantes parmi celles disponibles.
    4. Le système enregistre l'association QCM-questions (table `qcm_question`).
- **Enchaînement d'erreur** : nombre de questions disponibles insuffisant pour les mots clés choisis → le système affiche un message d'erreur et ne crée pas le QCM.
- **Postconditions** : le QCM est créé et visible par les élèves de la classe concernée dès sa date de début.

<div style="page-break-after:always"></div>

## 4. Modèle conceptuel de données (MCD)

> Modèle fourni par le professeur (réalisé sous Looping), repris tel quel.

**Entités** : `Utilisateurs`, `TypesRoles`, `Matieres`, `Classes`, `MotsClefs`, `TypesQuestion`, `Qcms`, `Questions`, `ReponsesPossibles`, `Enseignements`, `Copies`.

**Associations** :

| Association | Entités liées | Cardinalités | Table issue |
|---|---|---|---|
| avoir (rôle) | Utilisateurs ↔ TypesRoles | Utilisateurs (0,n) — TypesRoles (0,n) | `Roles` |
| inscrire | Utilisateurs (élève) ↔ Classes | Utilisateurs (0,n) — Classes (0,n) | `Inscriptions` |
| enseigner (ternaire) | Utilisateurs (formateur) ↔ Matieres ↔ Classes | chacun (0,n) — Enseignements (1,1,1) | `Enseignements` (entité propre) |
| rediger | Utilisateurs (formateur) ↔ Questions | Utilisateurs (0,n) — Questions (1,1) | FK `idFormateur` sur `Questions` |
| typer | TypesQuestion ↔ Questions | TypesQuestion (0,n) — Questions (1,1) | FK `IdTypeQuestion` sur `Questions` |
| proposer | Questions ↔ ReponsesPossibles | Questions (1,1) — ReponsesPossibles (0,n) | FK `idQuestion` sur `ReponsesPossibles` |
| qualifier | Questions ↔ MotsClefs | Questions (0,n) — MotsClefs (0,n) | `Qualifications` |
| concerner | Matieres ↔ Qcms | Matieres (0,n) — Qcms (1,1) | FK `idMatiere` sur `Qcms` |
| composer | Questions ↔ Qcms | Questions (0,n) — Qcms (0,n) | `Compositions` |
| cibler | MotsClefs ↔ Qcms | MotsClefs (0,n) — Qcms (0,n) | `Cibles` |
| evaluer | Qcms ↔ Enseignements | Qcms (0,n) — Enseignements (0,n) | `Evaluations` |
| rendre (copie, ternaire) | Utilisateurs (élève) ↔ Qcms → Copies | chacun (0,n) — Copies (1,1,1) | `Copies` (entité propre, porte `note`, `dateValidation`) |
| choisir | ReponsesPossibles ↔ Copies | ReponsesPossibles (0,n) — Copies (0,n) | `ChoixReponses` (porte `rangChoisi`) |

**Points notables de ce modèle (différents de notre première version) :**
- Un seul type d'utilisateur (`Utilisateurs`), le rôle n'est plus une entité séparée mais un **attribut multivalué** via `Roles` : un utilisateur peut cumuler plusieurs rôles.
- Les réponses d'un élève ne sont plus enregistrées question par question directement : chaque tentative de QCM crée une **Copie** (avec une note calculée), et chaque réponse cochée est un **ChoixReponses** lié à cette copie.
- Les mots-clés servent à **deux usages** : qualifier une question (`Qualifications`) et cibler un QCM (`Cibles`), ce qui permet au système de sélectionner les bonnes questions lors de la génération automatique.

![MCD de la plateforme QCM](./media/QCM.png)

<div style="page-break-after:always"></div>

## 5. Modèle logique / relationnel (MLD)

```
Matieres (idMatiere, nomMatiere)

Utilisateurs (idUtilisateur, nom, prenom, mail, motDePasse)

TypesRoles (idRole, intitule)

Roles (#idUtilisateur, #idRole)

Classes (IdClasse, libelle, annee)

Inscriptions (#idEleve, #IdClasse)

MotsClefs (IdMotClef, libelle)

TypesQuestion (IdTypeQuestion, typeQuestion)

Qcms (IdQcm, titre, dateDebut, dateFin, nbQuestions, #idMatiere)

Enseignements (IdEnseignement, #idFormateur, #idMatiere, #IdClasse)

Evaluations (#IdQcm, #IdEnseignement)

Questions (idQuestion, titreQuestion, commentaire, #idFormateur, #IdTypeQuestion)

ReponsesPossibles (IdReponsePossible, libelle, estCorrect, rangReponse, #idQuestion)

Compositions (#idQuestion, #IdQcm)

Qualifications (#idQuestion, #IdMotClef)

Cibles (#IdMotClef, #IdQcm)

Copies (IdCopie, dateValidation, note, #IdQcm, #idEleve)

ChoixReponses (#IdReponsePossible, #IdCopie, rangChoisi)
```

*(`#` = clé étrangère)*

**Règles de gestion :**
- Le rôle d'un utilisateur se détermine en consultant `Roles` : un `idUtilisateur` peut apparaître plusieurs fois (ex. quelqu'un à la fois formateur et administrateur).
- `Enseignements` est une **entité à part entière** (pas une simple table de jonction) : elle a son propre identifiant `IdEnseignement`, utilisé ensuite par `Evaluations` pour relier un QCM à l'enseignement concerné (donc indirectement à une classe et un formateur).
- La note d'un élève à un QCM se calcule à partir de `ChoixReponses` (ce qu'il a coché) comparé à `estCorrect` dans `ReponsesPossibles`, puis stockée dans `Copies.note` une fois la copie validée.
- Un mot-clé peut qualifier une question (`Qualifications`) et/ou cibler un QCM (`Cibles`) : ce sont deux usages distincts, pas redondants.

<div style="page-break-after:always"></div>

## 6. Architecture des répertoires du projet

```
monProjet/
├── app/            # Code applicatif (MVC) : Controllers, Models, Views, Middleware, Security, Core
├── public/         # SEUL dossier exposé publiquement par Apache (DocumentRoot)
├── uploads/        # Fichiers déposés par les utilisateurs (hors de public/, non exécutable)
├── storage/        # Logs, cache (hors de public/)
├── config/         # Fichiers de configuration (hors de public/)
├── docs/           # Documentation du projet
├── tests/          # Tests unitaires
├── vendor/         # Dépendances Composer (généré, non versionné)
├── .env            # Identifiants réels (non versionné)
└── env.example     # Modèle de .env (versionné, sans valeurs sensibles)
```

**Points de sécurité pris en compte :**
- Seul `public/` est accessible depuis le web : le code métier, la configuration et les fichiers uploadés ne sont jamais exécutables ou listables directement par URL.
- Les identifiants de connexion à la base de données sont externalisés dans `.env`, exclu du suivi de version.
- Les mots de passe des comptes (`administrateur`, `formateur`, `eleve`) sont stockés hachés (`password_hash()` en PHP), jamais en clair.
- Les droits d'accès aux fonctionnalités sont contrôlés par le rôle de l'utilisateur (déduit de la table dans laquelle son compte existe) via le `Middleware` d'autorisation, à chaque requête.
- Une question ou un mot clé déjà `affectee`/utilisé est protégé contre la modification/suppression au niveau applicatif, pour garantir l'intégrité des QCM déjà passés par des élèves.
