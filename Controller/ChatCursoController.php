<?php

require_once __DIR__ . "/../config.php";
require_once __DIR__ . "/../Middleware/AuthMiddleware.php";
require_once __DIR__ . "/../Model/conexion.php";
require_once __DIR__ . "/../Model/ErrorHandler.php";
require_once __DIR__ . "/../Model/Usuario.php";
require_once __DIR__ . "/../Model/MensajeChat.php";

AuthMiddleware::requiereRol([
    "Administrador",
    "Instructor",
    "Estudiante"
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}


$idUsuario = (int) ($_SESSION["usuario_id"] ?? 0);
$rol = $_SESSION["usuario_rol"] ?? "";
$nombreUsuario = $_SESSION["usuario_nombre"] ?? "Usuario";

if ($idUsuario <= 0) {
    http_response_code(401);
    exit("Sesión no válida.");
}

try {
    $database = new Database();
    $conexion = $database->conectar();

    

    $modeloChat = new MensajeChat($conexion);
      $sql = "
        SELECT
            u.id_usuario,
            u.nombre,
            u.apellidos,
            u.email,
            u.foto,
            u.estatus,
            r.nombre_rol
        FROM usuarios u
        INNER JOIN roles r ON r.id_rol = u.id_rol
        WHERE u.id_usuario = :id
        LIMIT 1
    ";

    $stmt = $conexion->prepare($sql);
    $stmt->execute(["id" => $idUsuario]);

    $usuarioDB = $stmt->fetch();

    if (
        !$usuarioDB ||
        $usuarioDB["estatus"] !== "Activo"
    ) {
        http_response_code(403);
        exit("La cuenta no está activa o no existe.");
    }

    // Verificar también el rol actual registrado en MySQL.
    $rolBD = strtolower(trim($usuarioDB["nombre_rol"]));

    $rolBD = match ($rolBD) {
        "administrador" => "Administrador",
        "instructor" => "Instructor",
        "estudiante" => "Estudiante",
        default => "Desconocido"
    };

    if ($rolBD === "Desconocido" || $rolBD !== $rol) {
        http_response_code(403);
        exit("La sesión no coincide con el rol actual de la cuenta.");
    }


    $datos = [
        "usuario" => [
            "id" => (int) $usuarioDB["id_usuario"],
            "nombre" => $usuarioDB["nombre"],
            "apellido" => $usuarioDB["apellidos"],
            "email" => $usuarioDB["email"],
            "foto" => $usuarioDB["foto"],
            "rol" => $rol
        ]
        ];

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
        ErrorHandler::handle(
        $e,
        'Cargar cursos',
        true
    );
    exit("Error al conectar con la base de datos.");
}

// Token CSRF
if (empty($_SESSION["chat_csrf"])) {
    $_SESSION["chat_csrf"] = bin2hex(random_bytes(32));
}

$tokenCSRF = $_SESSION["chat_csrf"];

// ==========================================
// PETICIONES AJAX
// ==========================================

$accion = $_GET["accion"] ?? $_POST["accion"] ?? "";

if ($accion !== "") {

    header("Content-Type: application/json; charset=utf-8");

    $idCurso = filter_var(
        $_POST["id_curso"] ?? $_GET["id_curso"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$idCurso || $idCurso <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "Curso no válido."]);
        exit;
    }

    if (!$modeloChat->tieneAcceso(
        $idCurso,
        $idUsuario,
        $rol
    )) {
        http_response_code(403);
        echo json_encode(["error" => "No tienes acceso a este curso."]);
        exit;
    }

    // Consultar mensajes
    if ($accion === "mensajes" && $_SERVER["REQUEST_METHOD"] === "GET") {

        $mensajes = $modeloChat->obtenerMensajes($idCurso);

        echo json_encode([
            "success" => true,
            "mensajes" => $mensajes
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // ==========================================
    // ELIMINAR MENSAJE (SOLO ADMINISTRADOR)
    // ==========================================
    if ($accion === "eliminar" && $_SERVER["REQUEST_METHOD"] === "POST") {

        // Verificar rol
        if ($rol !== "Administrador") {
            http_response_code(403);

            echo json_encode([
                "success" => false,
                "error" => "No tienes permisos para eliminar mensajes."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        // Verificar CSRF
        $tokenRecibido = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

        if (
            !is_string($tokenRecibido) ||
            !hash_equals($tokenCSRF, $tokenRecibido)
        ) {
            http_response_code(403);

            echo json_encode([
                "success" => false,
                "error" => "Token de seguridad inválido."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        // Validar identificador del mensaje
        $idMensaje = filter_var(
            $_POST["id_mensaje"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$idMensaje || $idMensaje <= 0) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "error" => "Mensaje no válido."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        try {

            $eliminado = $modeloChat->eliminarMensaje(
                $idMensaje,
                $idCurso,
                $idUsuario
            );

            if (!$eliminado) {
                http_response_code(404);

                echo json_encode([
                    "success" => false,
                    "error" => "El mensaje no existe o ya fue eliminado."
                ], JSON_UNESCAPED_UNICODE);

                exit;
            }

            echo json_encode([
                "success" => true,
                "mensaje" => "Comentario eliminado correctamente.",
                "id_mensaje" => $idMensaje
            ], JSON_UNESCAPED_UNICODE);

            exit;

        } catch (Throwable $e) {

            error_log($e->getMessage());

            http_response_code(500);

            echo json_encode([
                "success" => false,
                "error" => "No se pudo eliminar el comentario."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }
    }

    // Enviar mensaje
    if ($accion === "enviar" && $_SERVER["REQUEST_METHOD"] === "POST") {

        $tokenRecibido = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

        if (
            !is_string($tokenRecibido) ||
            !hash_equals($tokenCSRF, $tokenRecibido)
        ) {
            http_response_code(403);
            echo json_encode(["error" => "Token de seguridad inválido."]);
            exit;
        }

        $mensaje = trim($_POST["mensaje"] ?? "");

        if ($mensaje === "") {
            http_response_code(422);
            echo json_encode(["error" => "Escribe un mensaje."]);
            exit;
        }

        if (mb_strlen($mensaje, "UTF-8") > 2000) {
            http_response_code(422);
            echo json_encode(["error" => "El mensaje no puede superar 2000 caracteres."]);
            exit;
        }

        $modeloChat->enviarMensaje(
            $idCurso,
            $idUsuario,
            $mensaje
        );

        echo json_encode([
            "success" => true,
            "mensaje" => "Mensaje enviado."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    http_response_code(400);

    echo json_encode([
        "error" => "Acción no válida."
    ]);

    exit;
}

// ==========================================
// MOSTRAR VISTA
// ==========================================

$cursos = $modeloChat->obtenerCursosDisponibles(
    $idUsuario,
    $rol
);

$idCurso = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

$cursoSeleccionado = null;

if ($idCurso) {
    foreach ($cursos as $curso) {
        if ((int) $curso["id_curso"] === (int) $idCurso) {
            $cursoSeleccionado = $curso;
            break;
        }
    }
}

if ($cursoSeleccionado === null && !empty($cursos)) {
    $cursoSeleccionado = $cursos[0];
}

$mensajes = [];

if ($cursoSeleccionado !== null) {
    $idCurso = (int) $cursoSeleccionado["id_curso"];

    $mensajes = $modeloChat->obtenerMensajes($idCurso);
}

require_once __DIR__ . "/../View/Compartidas/ChatCurso.php";
