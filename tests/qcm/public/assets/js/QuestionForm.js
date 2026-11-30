/**
 * Formulaire de question : ajouter, supprimer et réordonner les propositions,
 * adapter l'affichage au type choisi.
 *
 * Le serveur reçoit les lignes dans l'ordre où elles sont affichées : pour un classement,
 * cet ordre est l'ordre correct.
 */
export class QuestionForm {
    static MIN = 2;
    static MAX = 10;

    /** @param {HTMLFormElement} form */
    constructor(form) {
        this.form = form;
        this.liste = form.querySelector('#propositions');
        this.modele = form.querySelector('#modele-proposition');
        this.selectType = form.querySelector('select[name="type"]');
        this.prochainIndex = this.liste.children.length;
    }

    init() {
        this.form.querySelector('#ajouter-proposition').addEventListener('click', () => this.#ajouter());
        this.liste.addEventListener('click', (event) => this.#surClic(event));
        this.liste.addEventListener('change', (event) => this.#surCase(event));
        this.selectType.addEventListener('change', () => this.#appliquerType());
        this.#appliquerType();
    }

    #ajouter() {
        if (this.liste.children.length >= QuestionForm.MAX) {
            return;
        }
        // Le modèle ne contient aucune donnée saisie : on peut le copier tel quel
        const html = this.modele.innerHTML.replaceAll('__INDEX__', String(this.prochainIndex++));
        this.liste.insertAdjacentHTML('beforeend', html);
        this.#majBoutons();
    }

    #surClic(event) {
        const bouton = event.target.closest('button[data-action]');
        if (!bouton) {
            return;
        }
        const ligne = bouton.closest('li');
        switch (bouton.dataset.action) {
            case 'monter':
                ligne.previousElementSibling?.before(ligne);
                break;
            case 'descendre':
                ligne.nextElementSibling?.after(ligne);
                break;
            case 'supprimer':
                if (this.liste.children.length > QuestionForm.MIN) {
                    ligne.remove();
                }
                break;
        }
        this.#majBoutons();
    }

    /** Réponse unique : cocher une case décoche les autres. */
    #surCase(event) {
        if (this.selectType.value !== 'unique' || event.target.type !== 'checkbox' || !event.target.checked) {
            return;
        }
        for (const autre of this.liste.querySelectorAll('input[type="checkbox"]')) {
            if (autre !== event.target) {
                autre.checked = false;
            }
        }
    }

    #appliquerType() {
        const type = this.selectType.value;
        this.form.classList.toggle('mode-classement', type === 'classement');
        for (const aide of this.form.querySelectorAll('.aide')) {
            aide.hidden = aide.dataset.type !== type;
        }
        if (type === 'unique') { // garder une seule case cochée
            const cochees = [...this.liste.querySelectorAll('input[type="checkbox"]:checked')];
            cochees.slice(1).forEach((c) => (c.checked = false));
        }
        this.#majBoutons();
    }

    #majBoutons() {
        const nb = this.liste.children.length;
        this.form.querySelector('#ajouter-proposition').disabled = nb >= QuestionForm.MAX;
        for (const b of this.liste.querySelectorAll('button[data-action="supprimer"]')) {
            b.disabled = nb <= QuestionForm.MIN;
        }
    }
}
