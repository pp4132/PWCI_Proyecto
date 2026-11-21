
document.addEventListener("DOMContentLoaded", () => {

    const messagesContainer = document.getElementById("messages");
    const chatForm = document.getElementById("chatForm");

    if (!messagesContainer || !chatForm) {
        return;
    }

    const endpoint = messagesContainer.dataset.endpoint;
    const idCurso = messagesContainer.dataset.course;
    const idUsuario = messagesContainer.dataset.user;
    const token = chatForm.dataset.token;

    const input = document.getElementById("mensaje");
    const status = document.getElementById("chatStatus");
    const sendButton = document.getElementById("sendMessage");

    let ultimoMensaje = 0;
    let consultando = false;

    function crearElemento(clase, texto) {
        const elemento = document.createElement("div");
        elemento.className = clase;
        elemento.textContent = texto;
        return elemento;
    }

    function mostrarMensajes(mensajes) {

        const estabaAbajo =
            messagesContainer.scrollHeight -
            messagesContainer.scrollTop -
            messagesContainer.clientHeight < 100;

        messagesContainer.innerHTML = "";

        if (mensajes.length === 0) {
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
                mensaje.mensaje
            );

            const hora = crearElemento(
                "message__time",
                mensaje.fecha_mensaje
            );

            contenido.appendChild(burbuja);
            contenido.appendChild(hora);

            fila.appendChild(contenido);

            messagesContainer.appendChild(fila);
        });

        const ultimo = mensajes[mensajes.length - 1];

        ultimoMensaje = Number(ultimo.id_mensaje);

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

            const datos = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(datos.error || "No se pudieron cargar los mensajes.");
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

            const datos = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(datos.error || "No se pudo enviar el mensaje.");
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

    // Carga inicial
    cargarMensajes();

    // Actualización automática cada 3 segundos
    setInterval(cargarMensajes, 3000);

});
