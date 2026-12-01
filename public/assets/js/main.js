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
