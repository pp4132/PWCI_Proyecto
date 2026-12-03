
<?php

require_once __DIR__ . "/../config.php";
require_once __DIR__ . "/../Middleware/AuthMiddleware.php";
require_once __DIR__ . "/../Model/conexion.php";
require_once __DIR__ . "/../Model/Curso.php";
require_once __DIR__ . "/../Model/ErrorHandler.php";

AuthMiddleware::requiereRol(["Instructor"]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$idInstructor = AuthMiddleware::obtenerUsuarioId();

$errores = [];
$mensaje = null;
$categorias = [];
$valores = [
    'titulo' => '',
    'descripcion' => '',
    'categoria' => '',
    'nivel' => 'Principiante',
    'precio' => '0.00',
    'modulos' => []
];

$videoGuardado = null;
$videosLeccionesGuardados = [];

try {

    $database = new Database();
    $db = $database->conectar();

    $cursoModel = new Curso($db);

    // Obtener categorías

    $categorias = $cursoModel->obtenerCategorias();

    // Token CSRF

    if (empty($_SESSION['csrf_curso'])) {
        $_SESSION['csrf_curso'] = bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION['csrf_curso'];

    // ======================================
    // PROCESAR FORMULARIO
    // ======================================

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $valores['titulo'] = trim($_POST['titulo'] ?? '');

        $valores['descripcion'] = trim(
            $_POST['descripcion'] ?? ''
        );

        $valores['categoria'] = $_POST['categoria'] ?? '';

        $valores['nivel'] = $_POST['nivel'] ?? '';

        $valores['precio'] = $_POST['precio'] ?? '';

        $valores['modulos'] = $_POST['modulos'] ?? [];

        // Validar CSRF

        if (
            !hash_equals(
                $_SESSION['csrf_curso'],
                $_POST['csrf_token'] ?? ''
            )
        ) {
            $errores[] = "La solicitud no es válida. Recarga la página.";
        }

        // Validar título

        if (
            $valores['titulo'] === '' ||
            mb_strlen($valores['titulo']) > 200
        ) {
            $errores[] = "El título es obligatorio y no debe superar 200 caracteres.";
        }

        // Validar descripción

        if ($valores['descripcion'] === '') {
            $errores[] = "La descripción es obligatoria.";
        }

        // Validar categoría

        $categoriaValida = false;

        foreach ($categorias as $categoria) {
            if (
                (string)$categoria['id_categoria'] ===
                (string)$valores['categoria']
            ) {
                $categoriaValida = true;
                break;
            }
        }

        if (!$categoriaValida) {
            $errores[] = "Selecciona una categoría válida.";
        }

        // Validar nivel

        $nivelesPermitidos = [
            'Principiante',
            'Intermedio',
            'Avanzado'
        ];

        if (!in_array($valores['nivel'], $nivelesPermitidos, true)) {
            $errores[] = "Selecciona un nivel válido.";
        }

        // Validar precio

        if (
            !is_numeric($valores['precio']) ||
            !is_finite((float)$valores['precio']) ||
            (float)$valores['precio'] < 0 ||
            (float)$valores['precio'] > 99999999.99
        ) {
            $errores[] = "El precio debe ser un número válido.";
        }


        // ======================================
        // VALIDAR MÓDULOS, LECCIONES Y CUESTIONARIOS
        // ======================================

        $modulosLimpios = [];

        if (
            !is_array($valores['modulos']) ||
            count($valores['modulos']) < 1 ||
            count($valores['modulos']) > 50
        ) {

            $errores[] = "Agrega al menos un módulo.";

        } else {

            foreach ($valores['modulos'] as $i => $modulo) { 

                if (!is_array($modulo)) {
                    $errores[] = "La estructura del módulo no es válida.";
                    break;
                }

                $tituloModulo = trim($modulo['titulo'] ?? '');

                if (
                    $tituloModulo === '' ||
                    mb_strlen($tituloModulo) > 200
                ) {
                    $errores[] = "Todos los módulos deben tener un título válido.";
                    break;
                }

                $leccionesRecibidas = $modulo['lecciones'] ?? [];

                if (
                    !is_array($leccionesRecibidas) ||
                    count($leccionesRecibidas) < 1 ||
                    count($leccionesRecibidas) > 100
                ) {
                    $errores[] = "Cada módulo debe tener al menos una lección.";
                    break;
                }

                $leccionesLimpias = [];

                foreach ($leccionesRecibidas as $j => $leccion) {

                    if (!is_array($leccion)) {
                        $errores[] = "La estructura de una lección no es válida.";
                        break 2;
                    }

                    // Validar título de lección

                    $tituloLeccion = trim($leccion['titulo'] ?? '');

                    if (
                        $tituloLeccion === '' ||
                        mb_strlen($tituloLeccion) > 200
                    ) {
                        $errores[] = "Todas las lecciones deben tener un título válido.";
                        break 2;
                    }

                    // ======================================
                    // VIDEO DE LA LECCIÓN
                    // ======================================

                    // URL de video, si el instructor eligió un enlace
                    $videoLeccion = trim($leccion['video'] ?? '');

                    // Validar URL cuando se utiliza un enlace
                    if ($videoLeccion !== '') {

                        $urlValida = filter_var($videoLeccion, FILTER_VALIDATE_URL);
                        $esquema = strtolower(parse_url($videoLeccion, PHP_URL_SCHEME) ?? '');

                        if (!$urlValida || !in_array($esquema, ['http', 'https'], true)) {
                            $errores[] = "Una lección contiene una URL de video inválida.";
                            break 2;
                        }
                    }

                    // Archivos enviados por el formulario
                    $archivosModulos = $_FILES['modulos'] ?? [];

                    $errorArchivo = $archivosModulos['error'][$i]['lecciones'][$j]['video_archivo']
                        ?? UPLOAD_ERR_NO_FILE;

                    // Comprobar si se seleccionó un archivo local
                    if ($errorArchivo !== UPLOAD_ERR_NO_FILE) {

                        if ($errorArchivo !== UPLOAD_ERR_OK) {
                            $errores[] = "Ocurrió un error al subir el video de una lección.";
                            break 2;
                        }

                        $tmp = $archivosModulos['tmp_name'][$i]['lecciones'][$j]['video_archivo'] ?? '';

                        $tamano = $archivosModulos['size'][$i]['lecciones'][$j]['video_archivo'] ?? 0;

                        $nombreOriginal = $archivosModulos['name'][$i]['lecciones'][$j]['video_archivo'] ?? '';

                        // No permitir URL y archivo al mismo tiempo
                        if ($videoLeccion !== '') {
                            $errores[] = "Selecciona un video local o una URL, pero no ambos.";
                            break 2;
                        }

                        // Comprobar que realmente sea un archivo subido
                        if ($tmp === '' || !is_uploaded_file($tmp)) {
                            $errores[] = "El archivo de video recibido no es válido.";
                            break 2;
                        }

                        // Límite de 100 MB
                        if ($tamano <= 0 || $tamano > 100 * 1024 * 1024) {
                            $errores[] = "El video de una lección debe pesar como máximo 100 MB.";
                            break 2;
                        }

                        // Validar MIME real
                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($tmp);

                        $tiposPermitidos = [
                            'video/mp4' => 'mp4',
                            'video/webm' => 'webm'
                        ];

                        if (!isset($tiposPermitidos[$mime])) {
                            $errores[] = "Formato de video no permitido. Utiliza MP4 o WebM.";
                            break 2;
                        }

                        // Validar extensión
                        $extension = strtolower(
                            pathinfo($nombreOriginal, PATHINFO_EXTENSION)
                        );

                        if ($extension !== $tiposPermitidos[$mime]) {
                            $errores[] = "La extensión del video no coincide con su formato.";
                            break 2;
                        }

                        // Directorio de almacenamiento
                        $directorio = dirname(__DIR__) . '/uploads/cursos/lecciones/';

                        if (
                            !is_dir($directorio) &&
                            !mkdir($directorio, 0755, true) &&
                            !is_dir($directorio)
                        ) {
                            $errores[] = "No se pudo crear el directorio de videos de las lecciones.";
                            break 2;
                        }

                        // Nombre aleatorio
                        $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $extension;

                        $destino = $directorio . $nombreArchivo;

                        // Mover archivo al servidor
                        if (!move_uploaded_file($tmp, $destino)) {
                            $errores[] = "No fue posible guardar el video de una lección.";
                            break 2;
                        }

                        // Registrar el archivo para poder eliminarlo si ocurre un error
                        $videosLeccionesGuardados[] = $destino;

                        // Ruta pública
                        $videoLeccion = url(
                            'uploads/cursos/lecciones/' . $nombreArchivo
                        );
                    }

                    // Validar preguntas

                    $preguntasRecibidas = $leccion['preguntas'] ?? [];

                    if (
                        !is_array($preguntasRecibidas) ||
                        count($preguntasRecibidas) < 1 ||
                        count($preguntasRecibidas) > 50
                    ) {
                        $errores[] = "Cada lección debe tener entre 1 y 50 preguntas.";
                        break 2;
                    }

                    $preguntasLimpias = [];

                    foreach ($preguntasRecibidas as $pregunta) {

                        if (!is_array($pregunta)) {
                            $errores[] = "La estructura de una pregunta no es válida.";
                            break 3;
                        }

                        $textoPregunta = trim($pregunta['pregunta'] ?? '');

                        if (
                            $textoPregunta === '' ||
                            mb_strlen($textoPregunta) > 2000
                        ) {
                            $errores[] = "Todas las preguntas deben tener un texto válido.";
                            break 3;
                        }

                        // Validar respuestas

                        $respuestasRecibidas = $pregunta['respuestas'] ?? [];

                        if (
                            !is_array($respuestasRecibidas) ||
                            count($respuestasRecibidas) < 2 ||
                            count($respuestasRecibidas) > 6
                        ) {
                            $errores[] = "Cada pregunta debe tener entre 2 y 6 respuestas.";
                            break 3;
                        }

                        $respuestasLimpias = [];

                        foreach ($respuestasRecibidas as $respuesta) {

                            if (!is_string($respuesta)) {
                                $errores[] = "Una respuesta contiene datos inválidos.";
                                break 4;
                            }

                            $respuesta = trim($respuesta);

                            if (
                                $respuesta === '' ||
                                mb_strlen($respuesta) > 1000
                            ) {
                                $errores[] = "Todas las respuestas deben tener un texto válido.";
                                break 4;
                            }

                            $respuestasLimpias[] = $respuesta;
                        }

                        // Validar respuesta correcta

                        $correcta = $pregunta['correcta'] ?? null;

                        if (
                            !is_scalar($correcta) ||
                            !preg_match('/^(0|[1-5])$/', (string)$correcta) ||
                            (int)$correcta >= count($respuestasLimpias)
                        ) {
                            $errores[] = "Selecciona una respuesta correcta para cada pregunta.";
                            break 2;
                        }

                        $preguntasLimpias[] = [
                            'pregunta' => $textoPregunta,
                            'respuestas' => $respuestasLimpias,
                            'correcta' => (int)$correcta
                        ];
                    }

                    $leccionesLimpias[] = [
                        'titulo' => $tituloLeccion,
                        'video' => $videoLeccion,
                        'preguntas' => $preguntasLimpias
                    ];
                }

                $modulosLimpios[] = [
                    'titulo' => $tituloModulo,
                    'lecciones' => $leccionesLimpias
                ];
            }
        }
        
        // ======================================
        // PROCESAR VIDEO OBLIGATORIO
        // ======================================

        $videoUrl = null;

        if (!isset($_FILES['video'])) {

            $errores[] = "Debes seleccionar un video para el curso.";

        } else {

            $archivo = $_FILES['video'];

            if ($archivo['error'] === UPLOAD_ERR_NO_FILE) {

                $errores[] = "El video de presentación es obligatorio.";

            } elseif ($archivo['error'] !== UPLOAD_ERR_OK) {

                $errores[] = "Ocurrió un error al subir el video.";

            } elseif ($archivo['size'] > 100 * 1024 * 1024) {

                $errores[] = "El video no puede superar los 100 MB.";

            } else {

                $finfo = new finfo(FILEINFO_MIME_TYPE);

                $mime = $finfo->file($archivo['tmp_name']);

                $tiposPermitidos = [
                    'video/mp4' => 'mp4',
                    'video/webm' => 'webm'
                ];

                if (!isset($tiposPermitidos[$mime])) {

                    $errores[] = "El video debe estar en formato MP4 o WEBM.";

                } else {

                    $directorio = __DIR__ . "/../uploads/cursos/videos/";

                    if (
                        !is_dir($directorio) &&
                        !mkdir($directorio, 0755, true)
                    ) {

                        $errores[] = "No se pudo crear el directorio de videos.";

                    } else {

                        $nombreArchivo = bin2hex(random_bytes(16))
                            . '.'
                            . $tiposPermitidos[$mime];

                        $destino = $directorio . $nombreArchivo;

                        if (
                            move_uploaded_file(
                                $archivo['tmp_name'],
                                $destino
                            )
                        ) {

                            $videoGuardado = $destino;

                            $videoUrl = url(
                                'uploads/cursos/videos/' . $nombreArchivo
                            );

                        } else {

                            $errores[] = "No se pudo guardar el video.";

                        }
                    }
                }
            }
        }



        // ======================================
        // GUARDAR CURSO
        // ======================================

        if (empty($errores)) {

            try {

                $idCurso = $cursoModel->crearCurso(
                    [
                        'titulo' => $valores['titulo'],
                        'descripcion' => $valores['descripcion'],
                        'categoria' => (int)$valores['categoria'],
                        'nivel' => $valores['nivel'],
                        'precio' => number_format(
                            (float)$valores['precio'],
                            2,
                            '.',
                            ''
                        ),
                        'video' => $videoUrl,
                        'modulos' => $modulosLimpios
                    ],
                    $idInstructor
                );

                unset($_SESSION['csrf_curso']);

                header(
                    "Location: " .
                    url('Controller/CursoController.php?creado=1')
                );

                exit;

            } catch (Throwable $e) {

                // Eliminar video de presentación
                if ($videoGuardado && is_file($videoGuardado)) {
                    unlink($videoGuardado);
                }

                // Eliminar videos de las lecciones
                foreach ($videosLeccionesGuardados as $archivoVideo) {
                    if (is_file($archivoVideo)) {
                        unlink($archivoVideo);
                    }
                }

                throw $e;
            }
        }
    }

    // Eliminar videos si hubo errores de validación
    if (!empty($errores)) {

        // Video de presentación
        if ($videoGuardado && is_file($videoGuardado)) {
            unlink($videoGuardado);
            $videoGuardado = null;
        }

        // Videos de las lecciones
        foreach ($videosLeccionesGuardados as $archivoVideo) {
            if (is_file($archivoVideo)) {
                unlink($archivoVideo);
            }
        }

        $videosLeccionesGuardados = [];
    }

    // ======================================
    // DATOS DEL USUARIO
    // ======================================

    $sql = "
        SELECT
            u.id_usuario,
            u.nombre,
            u.apellidos,
            u.email,
            u.foto,
            r.nombre_rol
        FROM usuarios u
        INNER JOIN roles r ON r.id_rol = u.id_rol
        WHERE u.id_usuario = :id
          AND u.estatus = 'Activo'
        LIMIT 1
    ";

    $stmt = $db->prepare($sql);

    $stmt->execute(['id' => $idInstructor]);

    $usuarioDB = $stmt->fetch();

    if (!$usuarioDB || $usuarioDB['nombre_rol'] !== 'Instructor') {
        http_response_code(403);
        exit("No tienes permisos para crear cursos.");
    }

    $datos = [
        'usuario' => [
            'id' => $idInstructor,
            'nombre' => $usuarioDB['nombre'],
            'apellido' => $usuarioDB['apellidos'],
            'correo' => $usuarioDB['email'],
            'foto' => $usuarioDB['foto'],
            'rol' => $usuarioDB['nombre_rol']
        ]
    ];

    if (isset($_GET['creado'])) {
        $mensaje = "¡Tu curso se ha creado correctamente!";
    }

    require __DIR__ . "/../View/Instructor/CreacionCurso.php";

} catch (Throwable $e) {

    error_log("Error en CursoController: " . $e->getMessage());

    http_response_code(500);

        ErrorHandler::handle(
        $e,
        'en crear el curso',
        true
    );

    exit("No se pudo procesar la creación del curso. Revisa el registro de errores.");
}
