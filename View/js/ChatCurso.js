
document.addEventListener("DOMContentLoaded", () => {

    const messagesContainer = document.getElementById("messages");
    const chatForm = document.getElementById("chatForm");

    if (!messagesContainer || !chatForm) {
        return;
    }

    const endpoint = messagesContainer.dataset.endpoint;
    const idCurso = messagesContainer.dataset.course;
    const idUsuario = messagesContainer.dataset.user;
    const rol = messagesContainer.dataset.role;

    const esAdministrador = rol === "Administrador";

    const token = chatForm.dataset.token;

    const input = document.getElementById("mensaje");
    const status = document.getElementById("chatStatus");
    const sendButton = document.getElementById("sendMessage");

    let consultando = false;

    function crearElemento(clase, texto) {

        const elemento = document.createElement("div");

        elemento.className = clase;
        elemento.textContent = texto;

        return elemento;
    }

    async function leerRespuesta(respuesta) {

        try {

            return await respuesta.json();

        } catch (error) {

            throw new Error(
                "El servidor devolvió una respuesta no válida."
            );
        }
    }

    function mostrarMensajes(mensajes) {

        const estabaAbajo =
            messagesContainer.scrollHeight -
            messagesContainer.scrollTop -
            messagesContainer.clientHeight < 100;

        messagesContainer.innerHTML = "";

        if (!Array.isArray(mensajes) || mensajes.length === 0) {

            messagesContainer.appendChild(
                crearElemento(
                    "messages__date",
                    "Inicio de la conversación"
                )
            );

            return;
        }

        mensajes.forEach(mensaje => {

            const propio =
                Number(mensaje.id_usuario) === Number(idUsuario);

            const eliminado =
                Number(mensaje.eliminado) === 1;

            const fila = document.createElement("div");

            fila.className =
                "message-row" +
                (propio ? " message-row--own" : "");

            if (!propio) {

                const avatar = crearElemento(
                    "message-avatar purple",
                    (mensaje.nombre || "U").charAt(0).toUpperCase()
                );

                fila.appendChild(avatar);
            }

            const contenido = document.createElement("div");

            contenido.className = "message";

            if (!propio) {

                const emisor = crearElemento(
                    "message__sender",
                    `${mensaje.nombre || ""} ${mensaje.apellidos || ""}`.trim()
                );

                contenido.appendChild(emisor);
            }

            const burbuja = crearElemento(
                "message__bubble",
                eliminado
                    ? "Este comentario fue eliminado por un administrador."
                    : mensaje.mensaje
            );

            if (eliminado) {
                burbuja.classList.add("message-deleted");
            }

            const hora = crearElemento(
                "message__time",
                mensaje.fecha_mensaje
            );

            contenido.appendChild(burbuja);
            contenido.appendChild(hora);

            // Solamente el administrador puede moderar.
            if (esAdministrador && !eliminado) {

                const botonEliminar = document.createElement("button");

                botonEliminar.type = "button";
                botonEliminar.className = "message-delete";

                botonEliminar.dataset.idMensaje =
                    mensaje.id_mensaje;

                botonEliminar.textContent = "🗑 Eliminar";
                botonEliminar.title = "Eliminar comentario";

                contenido.appendChild(botonEliminar);
            }

            fila.appendChild(contenido);

            messagesContainer.appendChild(fila);
        });

        if (estabaAbajo) {

            messagesContainer.scrollTop =
                messagesContainer.scrollHeight;
        }
    }

    async function cargarMensajes() {

        if (consultando) {
            return;
        }

        consultando = true;

        try {

            const url = new URL(endpoint, window.location.href);

            url.searchParams.set("accion", "mensajes");
            url.searchParams.set("id_curso", idCurso);

            const respuesta = await fetch(url, {
                method: "GET",
                credentials: "same-origin",
                cache: "no-store"
            });

            const datos = await leerRespuesta(respuesta);

            if (!respuesta.ok) {

                throw new Error(
                    datos.error || "No se pudieron cargar los mensajes."
                );
            }

            if (datos.success) {

                mostrarMensajes(datos.mensajes);
            }

        } catch (error) {

            status.textContent = error.message;

        } finally {

            consultando = false;
        }
    }

    // ==========================================
    // ENVIAR MENSAJES
    // ==========================================

    chatForm.addEventListener("submit", async (evento) => {

        evento.preventDefault();

        const mensaje = input.value.trim();

        if (!mensaje) {
            return;
        }

        const formulario = new FormData();

        formulario.append("accion", "enviar");
        formulario.append("id_curso", idCurso);
        formulario.append("mensaje", mensaje);

        sendButton.disabled = true;

        status.textContent = "Enviando...";

        try {

            const respuesta = await fetch(endpoint, {
                method: "POST",
                body: formulario,
                credentials: "same-origin",
                headers: {
                    "X-CSRF-Token": token
                }
            });

            const datos = await leerRespuesta(respuesta);

            if (!respuesta.ok) {

                throw new Error(
                    datos.error || "No se pudo enviar el mensaje."
                );
            }

            input.value = "";

            status.textContent = "Mensaje enviado.";

            await cargarMensajes();

            input.focus();

        } catch (error) {

            status.textContent = error.message;

        } finally {

            sendButton.disabled = false;
        }
    });

    // ==========================================
    // ELIMINAR MENSAJES (SOLO ADMINISTRADOR)
    // ==========================================

    document.addEventListener("click", async (evento) => {

        const boton = evento.target.closest(".message-delete");

        if (!boton) {
            return;
        }

        // Validación adicional en el cliente.
        if (!esAdministrador) {
            return;
        }

        const confirmar = confirm(
            "¿Estás seguro de que deseas eliminar este comentario?"
        );

        if (!confirmar) {
            return;
        }

        const idMensaje = boton.dataset.idMensaje;

        const datos = new FormData();

        datos.append("accion", "eliminar");
        datos.append("id_curso", idCurso);
        datos.append("id_mensaje", idMensaje);

        boton.disabled = true;

        try {

            const respuesta = await fetch(endpoint, {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "X-CSRF-Token": token
                },
                body: datos
            });

            const resultado = await leerRespuesta(respuesta);

            if (!respuesta.ok || !resultado.success) {

                throw new Error(
                    resultado.error ||
                    "No se pudo eliminar el comentario."
                );
            }

            status.textContent =
                "Comentario eliminado correctamente.";

            await cargarMensajes();

        } catch (error) {

            alert(error.message);

            boton.disabled = false;
        }
    });

    // ==========================================
    // CARGA INICIAL Y ACTUALIZACIÓN AUTOMÁTICA
    // ==========================================

    cargarMensajes();

    setInterval(cargarMensajes, 3000);

});
