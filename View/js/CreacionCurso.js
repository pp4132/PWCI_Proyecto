
document.addEventListener("DOMContentLoaded", () => {

    const container = document.getElementById("modulesContainer");
    const addModuleButton = document.getElementById("addModule");

    if (!container || !addModuleButton) return;

    // =====================================
    // ACTUALIZAR NOMBRES DE LOS CAMPOS
    // =====================================

    function actualizarModulos() {

        container.querySelectorAll(".module").forEach((modulo, i) => {

            const numero = modulo.querySelector(".module__header span");

            if (numero) {
                numero.textContent = `MÓDULO ${i + 1}`;
            }

            const titulo = modulo.querySelector(
                '.module__header input'
            );

            if (titulo) {
                titulo.name = `modulos[${i}][titulo]`;
            }

            modulo.querySelectorAll(".lesson").forEach((leccion, j) => {

                const inputLeccion = leccion.querySelector(
                    ".lesson__header input"
                );

                if (inputLeccion) {
                    inputLeccion.name =
                        `modulos[${i}][lecciones][${j}][titulo]`;
                }

                const videoArchivo = leccion.querySelector(".lesson-video-file");

                if (videoArchivo) {
                    videoArchivo.name =
                        `modulos[${i}][lecciones][${j}][video_archivo]`;
                }

                leccion.querySelectorAll(".question-item").forEach((pregunta, k) => {

                    const textarea = pregunta.querySelector("textarea");

                    if (textarea) {
                        textarea.name =
                            `modulos[${i}][lecciones][${j}][preguntas][${k}][pregunta]`;
                    }

                    pregunta.querySelectorAll(".answer-item").forEach((respuesta, r) => {

                        const radio = respuesta.querySelector('input[type="radio"]');
                        const texto = respuesta.querySelector('input[type="text"]');

                        const nombre =
                            `modulos[${i}][lecciones][${j}][preguntas][${k}]`;

                        if (radio) {
                            radio.name = `${nombre}[correcta]`;
                            radio.value = r;
                        }

                        if (texto) {
                            texto.name = `${nombre}[respuestas][${r}]`;
                        }

                    });

                    const numeroPregunta = pregunta.querySelector(".question-number");

                    if (numeroPregunta) {
                        numeroPregunta.textContent = `Pregunta ${k + 1}`;
                    }

                });

            });

        });

    }

    // =====================================
    // VIDEO
    // =====================================

    const videoInput = document.getElementById("video");
    const videoPreview = document.getElementById("videoPreview");
    const videoContainer = document.getElementById("videoPreviewContainer");
    const videoName = document.getElementById("videoName");

    let videoTemporal = null;

    if (videoInput) {

        videoInput.addEventListener("change", () => {

            const archivo = videoInput.files[0];

            if (!archivo) return;

            const tiposPermitidos = [
                "video/mp4",
                "video/webm"
            ];

            if (!tiposPermitidos.includes(archivo.type)) {
                alert("Selecciona un video MP4 o WEBM.");
                videoInput.value = "";
                videoContainer.hidden = true;
                return;
            }

            if (archivo.size > 100 * 1024 * 1024) {
                alert("El video no puede superar los 100 MB.");
                videoInput.value = "";
                videoContainer.hidden = true;
                return;
            }

            if (videoTemporal) {
                URL.revokeObjectURL(videoTemporal);
            }

            videoTemporal = URL.createObjectURL(archivo);

            videoPreview.src = videoTemporal;
            videoName.textContent = archivo.name;
            videoContainer.hidden = false;

        });

    }

    // =====================================
    // CREAR MÓDULO
    // =====================================

    function agregarModulo() {

        const modulo = document.createElement("div");

        modulo.className = "module";

        modulo.innerHTML = `
            <div class="module__header">
                <div>
                    <span>MÓDULO</span>
                    <input
                        type="text"
                        placeholder="Nombre del módulo"
                        maxlength="200"
                        required
                    >
                </div>

                <button type="button" class="module__menu remove-module">×</button>
            </div>

            <div class="module__lessons"></div>

            <button type="button" class="add-lesson">
                ＋ Agregar lección
            </button>
        `;

        container.appendChild(modulo);

        agregarLeccion(modulo.querySelector(".module__lessons"));

        actualizarModulos();
    }

    // =====================================
    // CREAR LECCIÓN
    // =====================================

    function agregarLeccion(contenedor) {

        const leccion = document.createElement("div");

        leccion.className = "lesson";

        leccion.innerHTML = `
            <div class="colm">
                <div class="lesson__header">

                    <span class="lesson__icon">▶</span>

                    <input
                        type="text"
                        placeholder="Nombre de la lección"
                        maxlength="200"
                        required
                    >

                    <button type="button" class="lesson__menu remove-lesson">×</button>

                </div>

                <div class="lesson-video-field">
                    <label>Video de la lección</label>

                    <small>
                        <input
                            type="file"
                            class="lesson-video-file"
                            accept="video/mp4,video/webm"
                            required
                        >
                    </small>

                    <small>Selecciona un video MP4 o WebM.</small>
                </div>
            </div>

            <div class="quiz-builder">

                <div class="quiz-builder__header">
                    <div>
                        <strong>Cuestionario de la lección</strong>
                        <small>Agrega preguntas para evaluar al estudiante.</small>
                    </div>

                    <button type="button" class="add-question">
                        ＋ Pregunta
                    </button>
                </div>

                <div class="questions-container"></div>

            </div>
        `;

        contenedor.appendChild(leccion);

        actualizarModulos();

        leccion.querySelector("input").focus();
    }

    // =====================================
    // CREAR PREGUNTA
    // =====================================

    function agregarPregunta(contenedor) {

        const pregunta = document.createElement("div");

        pregunta.className = "question-item";

        pregunta.innerHTML = `
            <div class="question-item__header">

                <strong class="question-number">Pregunta</strong>

                <button type="button" class="remove-question">×</button>

            </div>

            <textarea
                placeholder="Escribe tu pregunta..."
                required
            ></textarea>

            <p>Opciones de respuesta:</p>

            <div class="answers-container"></div>

            <button type="button" class="add-answer">
                ＋ Agregar opción
            </button>
        `;

        contenedor.appendChild(pregunta);

        agregarRespuesta(
            pregunta.querySelector(".answers-container"),
            true
        );

        agregarRespuesta(
            pregunta.querySelector(".answers-container"),
            false
        );

        actualizarModulos();
    }

    // =====================================
    // CREAR RESPUESTA
    // =====================================

    function agregarRespuesta(contenedor, seleccionar = false) {

        if (contenedor.children.length >= 6) {
            alert("Una pregunta puede tener máximo 6 respuestas.");
            return;
        }

        const respuesta = document.createElement("div");

        respuesta.className = "answer-item";

        respuesta.innerHTML = `
            <input
                type="radio"
                required
                aria-label="Marcar como respuesta correcta"
            >

            <input
                type="text"
                placeholder="Escribe una respuesta..."
                required
            >

            <button type="button" class="remove-answer">×</button>
        `;

        contenedor.appendChild(respuesta);

        if (seleccionar) {
            respuesta.querySelector('input[type="radio"]').checked = true;
        }

        actualizarModulos();
    }

    // =====================================
    // EVENTOS
    // =====================================

    addModuleButton.addEventListener("click", agregarModulo);

    container.addEventListener("click", event => {

        const boton = event.target.closest("button");

        if (!boton) return;

        // Agregar lección

        if (boton.matches(".add-lesson")) {

            const modulo = boton.closest(".module");

            agregarLeccion(
                modulo.querySelector(".module__lessons")
            );
        }

        // Eliminar lección

        else if (boton.matches(".remove-lesson")) {

            const modulo = boton.closest(".module");

            if (modulo.querySelectorAll(".lesson").length <= 1) {
                alert("Cada módulo debe tener al menos una lección.");
                return;
            }

            boton.closest(".lesson").remove();
        }

        // Eliminar módulo

        else if (boton.matches(".remove-module")) {

            if (container.querySelectorAll(".module").length <= 1) {
                alert("El curso debe tener al menos un módulo.");
                return;
            }

            boton.closest(".module").remove();
        }

        // Agregar pregunta

        else if (boton.matches(".add-question")) {

            const leccion = boton.closest(".lesson");

            agregarPregunta(
                leccion.querySelector(".questions-container")
            );
        }

        // Eliminar pregunta

        else if (boton.matches(".remove-question")) {

            boton.closest(".question-item").remove();
        }

        // Agregar respuesta

        else if (boton.matches(".add-answer")) {

            const pregunta = boton.closest(".question-item");

            agregarRespuesta(
                pregunta.querySelector(".answers-container")
            );
        }

        // Eliminar respuesta

        else if (boton.matches(".remove-answer")) {

            const pregunta = boton.closest(".question-item");
            const respuestas = pregunta.querySelectorAll(".answer-item");

            if (respuestas.length <= 2) {
                alert("Cada pregunta necesita al menos dos respuestas.");
                return;
            }

            const respuesta = boton.closest(".answer-item");

            const eraCorrecta = respuesta.querySelector(
                'input[type="radio"]'
            ).checked;

            respuesta.remove();

            // Si se elimina la correcta, seleccionar otra
            if (eraCorrecta) {
                pregunta.querySelector(
                    '.answer-item input[type="radio"]'
                ).checked = true;
            }
        }

        actualizarModulos();

    });

    actualizarModulos();

});
