import { ApiClient } from './ApiClient.js';
import { QuizPlayer } from './QuizPlayer.js';
import { QuestionForm } from './QuestionForm.js';

// Une page qui contient <div id="quiz" data-tentative="12" data-questions='[...]'> lance le lecteur de QCM.
const quiz = document.getElementById('quiz');
if (quiz) {
    const questions = JSON.parse(quiz.dataset.questions);
    new QuizPlayer(quiz, questions, new ApiClient(), Number(quiz.dataset.tentative)).start();
}

// Le formulaire de question (#question-form) gère ses lignes de propositions.
const formulaireQuestion = document.getElementById('question-form');
if (formulaireQuestion) {
    new QuestionForm(formulaireQuestion).init();
}
