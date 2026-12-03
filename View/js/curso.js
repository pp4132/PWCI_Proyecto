const DATA = window.CURSO_DATA || {};

const course = DATA.curso || {};
const modules = DATA.modulos || [];

const progressData = DATA.progreso || {};

const progressUrl = DATA.progresoUrl || '';

/* =====================================================
   2. ELEMENTOS DEL DOM
===================================================== */

const courseIndex = document.querySelector("#course-index");

const progressPercent = document.querySelector("#progress-percent");
const progressFill = document.querySelector("#progress-fill");
const progressTrack = document.querySelector("#progress-track");
const progressDetail = document.querySelector("#progress-detail");

const lessonTotal = document.querySelector("#lesson-total");

const sectionNumber = document.querySelector("#section-number");
const sectionTitle = document.querySelector("#section-title");
const sectionDescription = document.querySelector("#section-description");

const materialView = document.querySelector("#material-view");
const materialCounter = document.querySelector("#material-counter");

const previousButton = document.querySelector("#previous-material");
const nextButton = document.querySelector("#next-material");

const finishButton = document.querySelector("#finish-section");
const materialsStatus = document.querySelector("#materials-status");
const lessonStatus = document.querySelector("#lesson-status");

const sectionView = document.querySelector("#section-view");
const backToMaterial = document.querySelector("#back-to-material");

/* =====================================================
   3. ESTADO
===================================================== */

const allLessons = modules.flatMap(module =>
    module.lecciones.map(lesson => ({
        ...lesson,
        moduleId: module.id,
        moduleTitle: module.titulo
    }))
);

let currentLessonIndex = 0;
let currentMaterialIndex = 0;

let viewedMaterials = new Set();
let collapsedModules = new Set();

let isSaving = false;

/* =====================================================
   4. FUNCIONES AUXILIARES
===================================================== */

function createElement(tag, className, text = '') {

    const element = document.createElement(tag);

    if (className) {
        element.className = className;
    }

    if (text !== '') {
        element.textContent = text;
    }

    return element;
}

function getCurrentLesson() {

    return allLessons[currentLessonIndex] || null;

}

function getCompletedCount() {

    return allLessons.filter(lesson =>
        lesson.completada
    ).length;

}

function getPercentage() {

    if (allLessons.length === 0) {
        return 0;
    }

    return Math.round(
        (getCompletedCount() / allLessons.length) * 100
    );

}

/* =====================================================
   5. RENDERIZAR TEMARIO
===================================================== */

function renderCurriculum() {

    courseIndex.replaceChildren();

    if (modules.length === 0) {

        courseIndex.appendChild(
            createElement(
                'p',
                '',
                'Este curso todavía no tiene módulos.'
            )
        );

        return;
    }

    modules.forEach(module => {

        const moduleSection = createElement(
            'section',
            'course-module'
        );

        const completed = module.lecciones.filter(
            lesson => lesson.completada
        ).length;

        const heading = createElement(
            'div',
            'course-module__heading'
        );

        const title = createElement(
            'h3',
            '',
            module.titulo
        );

        const count = createElement(
            'span',
            'course-module__count',
            `${completed}/${module.lecciones.length}`
        );

        const toggle = createElement(
            'button',
            'icon-button',
            collapsedModules.has(module.id) ? '+' : '−'
        );

        toggle.type = 'button';

        toggle.setAttribute(
            'aria-expanded',
            String(!collapsedModules.has(module.id))
        );

        toggle.setAttribute(
            'aria-label',
            'Contraer o expandir ' + module.titulo
        );

        heading.append(title, count, toggle);

        const lessonsContainer = createElement(
            'div',
            'course-module__lessons'
        );

        lessonsContainer.hidden = collapsedModules.has(module.id);

        toggle.addEventListener('click', () => {

            if (collapsedModules.has(module.id)) {

                collapsedModules.delete(module.id);

            } else {

                collapsedModules.add(module.id);

            }

            renderCurriculum();

        });

        module.lecciones.forEach(lesson => {

            const index = allLessons.findIndex(
                item => item.id === lesson.id
            );

            const active = index === currentLessonIndex;

            const button = createElement(
                'button',
                'course-lesson'
            );

            button.type = 'button';

            if (active) {
                button.classList.add('is-active');
                button.setAttribute('aria-current', 'step');
            }

            if (lesson.completada) {
                button.classList.add('is-completed');
            }

            const icon = createElement(
                'span',
                'course-lesson__icon',
                lesson.completada ? '✓' : active ? '▶' : '▷'
            );

            const details = createElement(
                'span',
                'course-lesson__details'
            );

            const name = createElement(
                'span',
                'course-lesson__name',
                lesson.titulo
            );

            const duration = createElement(
                'span',
                'course-lesson__duration',
                `${lesson.materiales.length} materiales`
            );

            details.append(name, duration);

            button.append(icon, details);

            button.addEventListener('click', () => {

                openLesson(index);

            });

            lessonsContainer.appendChild(button);

        });

        moduleSection.append(heading, lessonsContainer);

        courseIndex.appendChild(moduleSection);

    });

}

/* =====================================================
   6. ACTUALIZAR PROGRESO
===================================================== */

function updateProgress() {

    const total = allLessons.length;
    const completed = getCompletedCount();

    const percentage = getPercentage();

    progressPercent.textContent = `${percentage} %`;

    progressFill.style.width = `${percentage}%`;

    progressTrack.setAttribute(
        'aria-valuenow',
        String(percentage)
    );

    progressDetail.textContent =
        `${completed} de ${total} lecciones completadas`;

    lessonTotal.textContent = `${total} lecciones`;

    if (completed === total && total > 0) {

        progressDetail.textContent =
            '¡Enhorabuena! Has completado el curso.';

    }

}

/* =====================================================
   7. VALIDAR Y MOSTRAR URL MULTIMEDIA
===================================================== */

function safeMediaURL(value) {

    try {

        const url = new URL(value, document.baseURI);

        if (
            url.protocol !== 'http:' &&
            url.protocol !== 'https:'
        ) {
            return null;
        }

        return url.href;

    } catch {

        return null;

    }

}

/* =====================================================
   IDENTIFICAR VIDEOS DE YOUTUBE Y VIMEO
===================================================== */

function getEmbedURL(value) {

    try {

        const url = new URL(value);

        const host = url.hostname.toLowerCase();

        // YOUTUBE

        if (
            host === 'youtube.com' ||
            host === 'www.youtube.com' ||
            host === 'm.youtube.com' ||
            host === 'youtu.be' ||
            host === 'www.youtube-nocookie.com'
        ) {

            let videoId = '';

            if (host.includes('youtu.be')) {

                videoId = url.pathname.split('/')[1] || '';

            } else {

                videoId =
                    url.searchParams.get('v') ||
                    url.pathname.match(
                        /\/(?:embed|shorts|live)\/([a-zA-Z0-9_-]+)/
                    )?.[1] ||
                    '';

            }

            if (!/^[a-zA-Z0-9_-]{11}$/.test(videoId)) {
                return null;
            }

            return {
                platform: 'youtube',
                url: `https://www.youtube-nocookie.com/embed/${videoId}`
            };

        }

        // VIMEO

        if (
            host === 'vimeo.com' ||
            host === 'www.vimeo.com' ||
            host === 'player.vimeo.com'
        ) {

            const videoId = url.pathname.match(
                /\/(?:video\/)?(\d+)/
            )?.[1];

            if (!videoId) {
                return null;
            }

            return {
                platform: 'vimeo',
                url: `https://player.vimeo.com/video/${videoId}`
            };

        }

        return null;

    } catch {

        return null;

    }

}

/* =====================================================
   8. MOSTRAR MATERIAL
===================================================== */
/* =====================================================
   8. MOSTRAR MATERIAL
===================================================== */

function renderMaterial() {

    const lesson = getCurrentLesson();

    if (!lesson) return;

    const materials = lesson.materiales || [];

    materialView.replaceChildren();

    if (materials.length === 0) {

        materialView.appendChild(
            createElement(
                'div',
                'material-placeholder',
                'Esta lección todavía no tiene materiales multimedia.'
            )
        );

        materialCounter.textContent = 'Sin materiales';

        previousButton.disabled = true;
        nextButton.disabled = true;

        updateLessonControls();

        return;

    }

    const material = materials[currentMaterialIndex];

    const url = safeMediaURL(material.url);

    const type = (material.tipo || '').toLowerCase();

    materialCounter.textContent =
        `Material ${currentMaterialIndex + 1} de ${materials.length}`;

    if (!url) {

        materialView.appendChild(
            createElement(
                'p',
                'material-error',
                'La dirección del material no es válida.'
            )
        );

    } else {

        const isVideo =
            type.includes('video') ||
            /\.(mp4|webm|ogg)(\?.*)?$/i.test(url);

        const isImage =
            type.includes('imagen') ||
            type.includes('image') ||
            /\.(jpg|jpeg|png|webp|gif)(\?.*)?$/i.test(url);

        const isPDF =
            type.includes('pdf') ||
            /\.pdf(\?.*)?$/i.test(url);

        // =============================================
        // VIDEO
        // =============================================

        if (isVideo) {

            const embed = getEmbedURL(url);

            if (embed) {

                // YOUTUBE O VIMEO

                const iframe = createElement(
                    'iframe',
                    'lesson-video'
                );

                iframe.src = embed.url;

                iframe.title = `Video: ${lesson.titulo}`;

                iframe.allow =
                    'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';

                iframe.allowFullscreen = true;

                iframe.loading = 'lazy';

                iframe.referrerPolicy =
                    'strict-origin-when-cross-origin';

                iframe.addEventListener('load', () => {

                    viewedMaterials.add(
                        `${lesson.id}-${currentMaterialIndex}`
                    );

                    updateLessonControls();

                }, { once: true });

                materialView.appendChild(iframe);

            } else {

                // VIDEO MP4, WEBM U OGG

                const video = createElement(
                    'video',
                    'lesson-video'
                );

                video.controls = true;

                video.preload = 'metadata';

                video.playsInline = true;

                const source = createElement('source');

                source.src = url;

                if (/\.mp4(\?.*)?$/i.test(url)) {
                    source.type = 'video/mp4';
                } else if (/\.webm(\?.*)?$/i.test(url)) {
                    source.type = 'video/webm';
                } else if (/\.ogg(\?.*)?$/i.test(url)) {
                    source.type = 'video/ogg';
                }

                video.appendChild(source);

                video.appendChild(
                    createElement(
                        'p',
                        '',
                        'Tu navegador no puede reproducir este video.'
                    )
                );

                // Marcar como revisado cuando comienza
                // la reproducción.

                video.addEventListener('play', () => {

                    viewedMaterials.add(
                        `${lesson.id}-${currentMaterialIndex}`
                    );

                    updateLessonControls();

                }, { once: true });

                materialView.appendChild(video);

            }

        }

        // =============================================
        // IMÁGENES
        // =============================================

        else if (isImage) {

            const img = createElement(
                'img',
                'lesson-image'
            );

            img.src = url;

            img.alt = lesson.titulo;

            img.loading = 'lazy';

            img.addEventListener('load', () => {

                viewedMaterials.add(
                    `${lesson.id}-${currentMaterialIndex}`
                );

                updateLessonControls();

            }, { once: true });

            materialView.appendChild(img);

        }

        // =============================================
        // DOCUMENTOS PDF
        // =============================================

        else if (isPDF) {

            const link = createElement(
                'a',
                'btn btn--primary',
                'Abrir documento PDF'
            );

            link.href = url;

            link.target = '_blank';

            link.rel = 'noopener noreferrer';

            link.addEventListener('click', () => {

                viewedMaterials.add(
                    `${lesson.id}-${currentMaterialIndex}`
                );

                updateLessonControls();

            });

            materialView.appendChild(link);

        }

        // =============================================
        // OTROS MATERIALES
        // =============================================

        else {

            const link = createElement(
                'a',
                'btn btn--primary',
                'Abrir material'
            );

            link.href = url;

            link.target = '_blank';

            link.rel = 'noopener noreferrer';

            link.addEventListener('click', () => {

                viewedMaterials.add(
                    `${lesson.id}-${currentMaterialIndex}`
                );

                updateLessonControls();

            });

            materialView.appendChild(link);

        }

    }

    previousButton.disabled =
        currentMaterialIndex === 0;

    nextButton.disabled =
        currentMaterialIndex === materials.length - 1;

    updateLessonControls();

}

/* =====================================================
   9. ACTUALIZAR ESTADO DE LA LECCIÓN
===================================================== */

function updateLessonControls() {

    const lesson = getCurrentLesson();

    if (!lesson) return;

    const total = lesson.materiales.length;

    let reviewed = 0;

    for (let i = 0; i < total; i++) {

        if (viewedMaterials.has(`${lesson.id}-${i}`)) {
            reviewed++;
        }

    }

    materialsStatus.textContent =
        `${reviewed} de ${total} materiales revisados`;

    if (lesson.completada) {

        lessonStatus.textContent = 'Completada';

        finishButton.textContent = '✓ Lección completada';

        finishButton.disabled = true;

    } else {

        lessonStatus.textContent = 'Pendiente';

        finishButton.textContent = 'Presentar evaluación';

        finishButton.disabled =
            isSaving || reviewed !== total;

    }

}

/* =====================================================
   10. ABRIR LECCIÓN
===================================================== */

function openLesson(index) {

    if (
        index < 0 ||
        index >= allLessons.length
    ) {
        return;
    }

    currentLessonIndex = index;

    currentMaterialIndex = 0;

    viewedMaterials.clear();

    const lesson = getCurrentLesson();

    sectionNumber.textContent =
        `MÓDULO ${lesson.moduleId}`;

    sectionTitle.textContent = lesson.titulo;

    sectionDescription.textContent =
        lesson.descripcion || 'Contenido de la lección.';

    renderMaterial();

    renderCurriculum();

    updateProgress();


    sectionView.hidden = false;

}

/* =====================================================
   11. NAVEGACIÓN ENTRE MATERIALES
===================================================== */

previousButton.addEventListener('click', () => {

    if (currentMaterialIndex > 0) {

        currentMaterialIndex--;

        renderMaterial();

    }

});

nextButton.addEventListener('click', () => {

    const lesson = getCurrentLesson();

    if (
        currentMaterialIndex <
        lesson.materiales.length - 1
    ) {

        currentMaterialIndex++;

        renderMaterial();

    }

});

/* =====================================================
   12. GUARDAR LECCIÓN COMPLETADA
===================================================== */

async function completeLesson() {

    const lesson = getCurrentLesson();

    if (!lesson || lesson.completada || isSaving) {
        return;
    }

    const reviewed = lesson.materiales.every(
        (material, index) =>
            viewedMaterials.has(`${lesson.id}-${index}`)
    );

    if (!reviewed) {

        alert('Debes revisar todos los materiales.');

        return;

    }

    if (!progressUrl) {

        alert('No se ha configurado el controlador de progreso.');

        return;

    }

    isSaving = true;

    updateLessonControls();

    finishButton.textContent = 'Guardando...';

    try {

        const response = await fetch(progressUrl, {

            method: 'POST',

            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json'
            },

            body: new URLSearchParams({

                id_curso: String(course.id),

                id_leccion: String(lesson.id)

            })

        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            throw new Error(
                result.message || 'No se pudo guardar el progreso.'
            );

        }

        lesson.completada = true;

        renderCurriculum();

        updateProgress();

        updateLessonControls();

    } catch (error) {

        console.error(error);

        alert(error.message || 'Error al guardar el progreso.');

    } finally {

        isSaving = false;

        updateLessonControls();

    }

}

finishButton.addEventListener('click', () => {

    const lesson = getCurrentLesson();

    if (!lesson || lesson.completada) return;

    if (typeof window.loadLessonEvaluation !== 'function') {

        alert('No se pudo cargar el sistema de evaluaciones.');

        return;

    }

    sectionView.hidden = true;

    window.loadLessonEvaluation(lesson.id);

});

/* =====================================================
   13. EVALUACIÓN
===================================================== */
backToMaterial.addEventListener('click', () => {

    const quizView = document.querySelector('#quiz-view');

    quizView.hidden = true;

    sectionView.hidden = false;

});

/* =====================================================
   14. INICIALIZACIÓN
===================================================== */

function initializeCourse() {

    renderCurriculum();

    updateProgress();

    if (allLessons.length > 0) {

        openLesson(0);

    } else {

        sectionTitle.textContent = 'Curso sin lecciones';

        sectionDescription.textContent =
            'Este curso todavía no tiene contenido disponible.';

        materialView.replaceChildren(
            createElement(
                'p',
                '',
                'Cuando el instructor agregue lecciones, aparecerán aquí.'
            )
        );

    }

}

initializeCourse();

window.onLessonEvaluationApproved = function(idLeccion, data) {

    // Actualizar la estructura principal.

    const lesson = allLessons.find(
        item => item.id === Number(idLeccion)
    );

    if (lesson) {
        lesson.completada = true;
    }

    // Actualizar también los módulos originales.

    modules.forEach(module => {

        module.lecciones.forEach(item => {

            if (item.id === Number(idLeccion)) {

                item.completada = true;

            }

        });

    });

    // Actualizar interfaz.

    renderCurriculum();

    updateProgress();

    updateLessonControls();

    // Mostrar resultado del curso.

    if (data.curso_completado) {

        alert(
            '¡Felicidades! Has completado todas las lecciones del curso.'
        );

    }

};