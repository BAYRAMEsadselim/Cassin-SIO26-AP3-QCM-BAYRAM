import { ApiClient } from './ApiClient.js';
import { QuizPlayer } from './QuizPlayer.js';

// Confirmation avant une action irréversible :
// <form data-confirm="Supprimer cette matière ?"> demande confirmation avant l'envoi.
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// Une page qui contient <div id="quiz" data-tentative="12" data-questions='[...]'> lance le lecteur de QCM.
const quiz = document.getElementById('quiz');
if (quiz) {
    const questions = JSON.parse(quiz.dataset.questions);
    new QuizPlayer(quiz, questions, new ApiClient(), Number(quiz.dataset.tentative)).start();
}

// Affiche un bloc seulement si une case est cochée :
// <fieldset data-visible-si="role-formateur"> n'est visible que si #role-formateur est coché.
document.querySelectorAll('[data-visible-si]').forEach((bloc) => {
    const caseACocher = document.getElementById(bloc.dataset.visibleSi);
    if (!caseACocher) {
        return;
    }
    const maj = () => { bloc.hidden = !caseACocher.checked; };
    caseACocher.addEventListener('change', maj);
    maj();
});

// Formulaire d'une question (app/Views/questions/form.php) :
// lignes vides masquées, libellés adaptés au type, une seule case cochée pour « unique » et « négative ».
const formQuestion = document.getElementById('form-question');
if (formQuestion) {
    const lignes = [...formQuestion.querySelectorAll('.ligne-proposition')];
    const boutonAjouter = document.getElementById('ajouter-proposition');
    const aide = document.getElementById('aide-propositions');
    const libelleCase = { unique: 'Bonne réponse', multiple: 'Bonne réponse', negative: 'Proposition fausse', classement: '' };
    const typeChoisi = () => formQuestion.querySelector('input[name="type"]:checked')?.value ?? 'unique';
    const uneSeuleCase = () => ['unique', 'negative'].includes(typeChoisi());

    // Afficher au moins 4 lignes, et toutes celles déjà remplies
    const derniereRemplie = lignes.reduce((n, ligne, i) => (ligne.querySelector('input[type="text"]').value.trim() ? i + 1 : n), 0);
    let nbVisibles = Math.max(4, derniereRemplie);
    const majLignes = () => {
        lignes.forEach((ligne, i) => { ligne.hidden = i >= nbVisibles; });
        boutonAjouter.hidden = nbVisibles >= lignes.length;
    };
    boutonAjouter.addEventListener('click', () => {
        nbVisibles += 1;
        majLignes();
        lignes[nbVisibles - 1].querySelector('input[type="text"]').focus();
    });

    const majType = () => {
        const type = typeChoisi();
        const radio = formQuestion.querySelector(`input[name="type"][value="${type}"]`);
        if (radio) {
            aide.textContent = radio.dataset.aide;
        }
        formQuestion.classList.toggle('mode-classement', type === 'classement');
        formQuestion.querySelectorAll('.libelle-case').forEach((span) => { span.textContent = libelleCase[type]; });
    };

    formQuestion.addEventListener('change', (event) => {
        if (event.target.name === 'type') {
            majType();
        }
        if (event.target.name === 'correctes[]' && event.target.checked && uneSeuleCase()) {
            formQuestion.querySelectorAll('input[name="correctes[]"]').forEach((caseACocher) => {
                if (caseACocher !== event.target) {
                    caseACocher.checked = false;
                }
            });
        }
    });
    majType();
    majLignes();
}
