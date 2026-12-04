<?php

require_once __DIR__ . "/../Middleware/AuthMiddleware.php";
require_once __DIR__ . "/../Model/conexion.php";
require_once __DIR__ . "/../Model/Tablero.php";
require_once __DIR__ . '/../Model/Usuario.php';

AuthMiddleware::requiereRol([
    "Administrador",
    "Instructor",
    "Estudiante"
]);

$idUsuario = AuthMiddleware::obtenerUsuarioId();
$rol = AuthMiddleware::obtenerRol();
$tablero = new Tablero();

$mensajeCategoria = "";
$tipoMensajeCategoria = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if ($rol !== "Administrador") {
        http_response_code(403);
        exit("No tienes permisos para crear categorías.");
    }

    $nombreCategoria = trim(
        $_POST["nombre_categoria"] ?? ""
    );

    $descripcionCategoria = trim(
        $_POST["descripcion"] ?? ""
    );

    if ($nombreCategoria === "") {
        $mensajeCategoria = "El nombre de la categoría es obligatorio.";
        $tipoMensajeCategoria = "error";

    } else {

        try {
            $resultado = $tablero->crearCategoria(
                $nombreCategoria,
                $descripcionCategoria,
                $idUsuario
            );

            if ($resultado) {
                $mensajeCategoria = "Categoría creada correctamente.";
                $tipoMensajeCategoria = "success";
            }

        } catch (PDOException $e) {

            error_log(
                "Error al crear categoría: " . $e->getMessage()
            );

            if ($e->getCode() === "23000") {
                $mensajeCategoria = "Ya existe una categoría con ese nombre.";
            } else {
                $mensajeCategoria = "No se pudo registrar la categoría.";
            }

            $tipoMensajeCategoria = "error";
        }
    }
}


try {
    $database = new Database();
    $db = $database->conectar();

    
    $modeloUsuario = new Usuario($db);
    $usuarioDB = $modeloUsuario->obtenerUsuario($idUsuario);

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
        ],
        "estadisticas" => $tablero->obtenerEstadisticas(
            $idUsuario,
            $rol
        ),
        "cursos" => $tablero->obtenerCursos(
            $idUsuario,
            $rol
        ),
        "todosLosCursos" => $rol === "Administrador"
            ? $tablero->obtenerTodosLosCursos()
            : [],
        "mensajeCategoria" => $mensajeCategoria,
        "tipoMensajeCategoria" => $tipoMensajeCategoria,
        "actividad" => $tablero->obtenerActividad(
            $idUsuario,
            $rol
        )
    ];

    require __DIR__ . "/../View/Compartidas/Tablero.php";

} catch (Throwable $e) {
    error_log("Error en TableroController: " . $e->getMessage());

    http_response_code(500);
    exit("No se pudo cargar el tablero.");
}
