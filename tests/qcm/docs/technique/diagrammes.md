# Diagrammes

Les blocs ci-dessous sont en Mermaid : ils s'affichent sur GitHub, GitLab et dans VS Code avec l'extension « Markdown Preview Mermaid Support ».

## Modèle de données (schéma du professeur)

```mermaid
erDiagram
    Utilisateurs ||--o{ Roles : possède
    TypesRoles ||--o{ Roles : définit
    Utilisateurs ||--o{ Inscriptions : "élève inscrit"
    Classes ||--o{ Inscriptions : regroupe
    Utilisateurs ||--o{ Enseignements : "formateur"
    Matieres ||--o{ Enseignements : "enseignée"
    Classes ||--o{ Enseignements : "reçoit"
    Matieres ||--o{ Qcms : concerne
    Qcms ||--o{ Evaluations : "évalue"
    Enseignements ||--o{ Evaluations : "est évalué par"
    Qcms ||--o{ Cibles : cible
    MotsClefs ||--o{ Cibles : "demandé dans"
    Qcms ||--o{ Compositions : contient
    Questions ||--o{ Compositions : "tirée dans"
    Questions ||--o{ Qualifications : "caractérisée par"
    MotsClefs ||--o{ Qualifications : qualifie
    Utilisateurs ||--o{ Questions : "rédige"
    TypesQuestion ||--o{ Questions : "type de"
    Questions ||--o{ ReponsesPossibles : propose
    Qcms ||--o{ Copies : "passé dans"
    Utilisateurs ||--o{ Copies : "rend"
    Copies ||--o{ ChoixReponses : contient
    ReponsesPossibles ||--o{ ChoixReponses : "choisie dans"
```

## Parcours d'une requête

```mermaid
sequenceDiagram
    participant N as Navigateur
    participant I as index.php
    participant R as Router
    participant M as Middlewares
    participant C as Contrôleur
    participant D as Modèle (PDO)
    participant V as Vue
    N->>I: requête HTTP
    I->>R: dispatch(méthode, URL)
    R->>M: Auth, Authorization, Csrf
    alt refus
        M-->>N: 302 /login, 403 ou 419
    else accepté
        R->>C: action(paramètres)
        C->>D: requêtes préparées
        D-->>C: données
        C->>V: render(vue, données)
        V-->>N: page HTML
    end
```

## Règles de verrouillage

```mermaid
flowchart LR
    A[Matière affectée à un formateur ou une classe] --> X[Modification et suppression refusées]
    B[Mot-clé rattaché à une question] --> X
    C[Question utilisée dans un QCM] --> Y[Modification refusée, duplication permise]
    D[Copie validée] --> Z[Réponses figées]
```
