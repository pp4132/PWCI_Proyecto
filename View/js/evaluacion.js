
/* =====================================================
   1. CONFIGURACIÓN
===================================================== */

const EVALUATION_DATA = window.CURSO_DATA || {};

const evaluationUrl = EVALUATION_DATA.evaluacionUrl || '';
const resolveUrl = EVALUATION_DATA.resolverEvaluacionUrl || '';
const courseId = Number(EVALUATION_DATA.curso?.id || 0);

/* =====================================================
   2. ELEMENTOS
===================================================== */

const quizView = document.querySelector('#quiz-view');
const quizForm = document.querySelector('#quiz-form');
const questionsContainer = document.querySelector('#quiz-questions');
const resultContainer = document.querySelector('#evaluation-result');
const retryButton = document.querySelector('#retry-evaluation');
const submitButton = document.querySelector('#submit-evaluation');

/* =====================================================
   3. ESTADO
===================================================== */

let currentLessonId = null;
let currentQuestions = [];
let submitting = false;
let requestVersion = 0;

/* =====================================================
   4. VALIDACIÓN DE ELEMENTOS
===================================================== */

if (
    quizView &&
    quizForm &&
    questionsContainer &&
    resultContainer &&
    retryButton &&
    submitButton
) {

    /* =====================================================
       5. UTILIDADES
    ===================================================== */

    function element(tag, className = '', content = '') {

        const node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (content) {
            node.textContent = content;
        }

        return node;
    }

    function showMessage(message, success = false) {

        resultContainer.replaceChildren();

        resultContainer.appendChild(
            element(
                'p',
                success ? 'evaluation-success' : 'evaluation-error',
                message
            )
        );

        resultContainer.hidden = false;
    }

    async function readResponse(response) {

        const text = await response.text();

        let result;

        try {

            result = JSON.parse(text);

        } catch {

            throw new Error(
                'El servidor devolvió una respuesta no válida.'
            );

        }

        if (!response.ok || !result.success) {

            throw new Error(
                result.message || 'Ocurrió un error en el servidor.'
            );

        }

        return result;
    }

    /* =====================================================
       6. CARGAR EVALUACIÓN
    ===================================================== */

    async function loadEvaluation(lessonId) {

        const id = Number(lessonId);

        if (!evaluationUrl || !courseId || !Number.isInteger(id) || id <= 0) {

            showMessage('No se pudo identificar el curso o la lección.');

            return;
        }

        if (submitting) {
            return;
        }

        currentLessonId = id;

        const version = ++requestVersion;

        currentQuestions = [];

        quizView.hidden = false;

        questionsContainer.replaceChildren();

        resultContainer.hidden = true;

        retryButton.hidden = true;

        submitButton.disabled = true;

        questionsContainer.appendChild(
            element('p', '', 'Cargando evaluación...')
        );

        try {

            const url = new URL(
                evaluationUrl,
                document.baseURI
            );

            url.searchParams.set('id_curso', courseId);

            url.searchParams.set('id_leccion', id);

            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json'
                }
            });

            const result = await readResponse(response);

            // Ignorar respuestas de solicitudes anteriores.
            if (version !== requestVersion) {
                return;
            }

            const questions = result.data?.preguntas;

            if (!Array.isArray(questions) || questions.length === 0) {

                throw new Error(
                    'Esta lección todavía no tiene preguntas disponibles.'
                );

            }

            currentQuestions = questions;

            renderQuestions();

            submitButton.disabled = false;

        } catch (error) {

            if (version !== requestVersion) {
                return;
            }

            questionsContainer.replaceChildren();

            showMessage(error.message);

        }
    }

    /* =====================================================
       7. MOSTRAR PREGUNTAS
    ===================================================== */

    function renderQuestions() {

        questionsContainer.replaceChildren();

        currentQuestions.forEach((question, index) => {

            const article = element(
                'article',
                'evaluation-question'
            );

            article.appendChild(
                element(
                    'h3',
                    '',
                    `${index + 1}. ${question.pregunta}`
                )
            );

            if (!Array.isArray(question.respuestas)) {
                return;
            }

            question.respuestas.forEach(answer => {

                const label = element(
                    'label',
                    'evaluation-option'
                );

                const radio = element('input');

                radio.type = 'radio';

                radio.name = `pregunta_${question.id}`;

                radio.value = answer.id;

                radio.required = true;

                const text = element(
                    'span',
                    '',
                    answer.texto
                );

                label.append(radio, text);

                article.appendChild(label);

            });

            questionsContainer.appendChild(article);

        });
    }

    /* =====================================================
       8. RECOPILAR RESPUESTAS
    ===================================================== */

    function collectAnswers() {

        if (currentQuestions.length === 0) {

            throw new Error(
                'No hay preguntas disponibles para responder.'
            );

        }

        const answers = [];

        for (const question of currentQuestions) {

            const selected = quizForm.querySelector(
                `input[name="pregunta_${question.id}"]:checked`
            );

            if (!selected) {

                throw new Error(
                    'Debes responder todas las preguntas.'
                );

            }

            answers.push({

                id_pregunta: Number(question.id),

                id_respuesta: Number(selected.value)

            });

        }

        return answers;
    }

    /* =====================================================
       9. ENVIAR EVALUACIÓN
    ===================================================== */

    async function submitEvaluation(event) {

        event.preventDefault();

        if (submitting || !currentLessonId) {
            return;
        }

        if (!resolveUrl) {

            showMessage(
                'No se configuró el controlador de evaluación.'
            );

            return;
        }

        let answers;

        try {

            answers = collectAnswers();

        } catch (error) {

            showMessage(error.message);

            return;
        }

        submitting = true;

        const version = requestVersion;

        submitButton.disabled = true;

        retryButton.hidden = true;

        submitButton.textContent = 'Calificando...';


try {

    const url = new URL(
        resolveUrl,
        document.baseURI
    );

    console.log('Enviando evaluación:', {
        url: url.href,
        curso: courseId,
        leccion: currentLessonId,
        respuestas: answers
    });

    const response = await fetch(url, {

        method: 'POST',

        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },

        body: JSON.stringify({
            id_curso: courseId,
            id_leccion: currentLessonId,
            respuestas: answers
        })

    });

    const result = await readResponse(response);

    // Continúa aquí con tu código original...



            if (version !== requestVersion) {
                return;
            }

            const data = result.data || {};

            const approved = data.aprobado === true ||
                data.aprobado === 1 ||
                data.aprobado === '1';

            showMessage(

                `${result.message || 'Evaluación procesada.'} ` +
                `Calificación: ${data.calificacion}%. ` +
                `Respuestas correctas: ${data.respuestas_correctas} ` +
                `de ${data.total_preguntas}.`,

                approved

            );

            if (approved) {

                retryButton.hidden = true;

                if (
                    typeof window.onLessonEvaluationApproved === 'function'
                ) {

                    window.onLessonEvaluationApproved(
                        currentLessonId,
                        data
                    );

                }

            } else {

                retryButton.hidden = false;

            }

            submitButton.disabled = true;

        } catch (error) {

            if (version === requestVersion) {

                showMessage(error.message);

                submitButton.disabled = false;

            }

        } finally {

            submitting = false;

            submitButton.textContent = 'Enviar evaluación';

        }
    }

    /* =====================================================
       10. REINTENTAR
    ===================================================== */

    retryButton.addEventListener('click', () => {

        if (!currentLessonId || submitting) {
            return;
        }

        quizForm.reset();

        loadEvaluation(currentLessonId);

    });

    /* =====================================================
       11. EVENTOS
    ===================================================== */

    quizForm.addEventListener(
        'submit',
        submitEvaluation
    );

    /* =====================================================
       12. FUNCIÓN PÚBLICA
    ===================================================== */

    window.loadLessonEvaluation = loadEvaluation;

} else {

    console.warn(
        'No se encontraron todos los elementos HTML de evaluación.'
    );

}
