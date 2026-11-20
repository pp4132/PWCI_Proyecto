<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';

// =====================================================
// 1. VALIDAR ACCESO
// =====================================================

AuthMiddleware::requiereRol(['Estudiante']);

$idEstudiante = AuthMiddleware::obtenerUsuarioId();
$rolSesion = AuthMiddleware::obtenerRol();

if (!$idEstudiante || $rolSesion !== 'Estudiante') {
    http_response_code(403);
    exit('No tienes autorización.');
}

// =====================================================
// 2. VALIDAR ID
// =====================================================

$idCertificado = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$idCertificado || $idCertificado <= 0) {
    http_response_code(400);
    exit('Certificado inválido.');
}

try {

    // =====================================================
    // 3. CONECTAR A MYSQL
    // =====================================================

    $database = new Database();
    $db = $database->conectar();

    // =====================================================
    // 4. CONSULTAR CERTIFICADO
    // =====================================================

    $sql = "
        SELECT
            cert.id_certificado,
            cert.fecha_terminacion,

            estudiante.nombre AS nombre_estudiante,
            estudiante.apellidos AS apellidos_estudiante,
            estudiante.estatus,

            instructor.nombre AS nombre_instructor,
            instructor.apellidos AS apellidos_instructor,

            c.nombre_curso

        FROM certificados cert

        INNER JOIN usuarios estudiante
            ON estudiante.id_usuario = cert.id_estudiante

        INNER JOIN usuarios instructor
            ON instructor.id_usuario = cert.id_instructor

        INNER JOIN cursos c
            ON c.id_curso = cert.id_curso

        INNER JOIN roles r
            ON r.id_rol = estudiante.id_rol

        WHERE cert.id_certificado = :id_certificado
          AND cert.id_estudiante = :id_estudiante
          AND estudiante.estatus = 'Activo'
          AND LOWER(TRIM(r.nombre_rol)) = 'estudiante'

        LIMIT 1
    ";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        ':id_certificado' => $idCertificado,
        ':id_estudiante' => $idEstudiante
    ]);

    $certificado = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$certificado) {
        http_response_code(404);
        exit('Certificado inexistente o no autorizado.');
    }

    // =====================================================
    // 5. PREPARAR INFORMACIÓN
    // =====================================================

    $nombre = trim(
        $certificado['nombre_estudiante'] . ' ' .
        $certificado['apellidos_estudiante']
    );

    $curso = $certificado['nombre_curso'];

    $instructor = trim(
        $certificado['nombre_instructor'] . ' ' .
        $certificado['apellidos_instructor']
    );

    $fecha = date(
        'd/m/Y',
        strtotime($certificado['fecha_terminacion'])
    );

    $folio = str_pad(
        $certificado['id_certificado'],
        6,
        '0',
        STR_PAD_LEFT
    );

    // =====================================================
    // 6. FUNCIONES PARA GENERAR PDF
    // =====================================================

    function pdfEscape($texto) {

        // El PDF utiliza texto compatible con Windows-1252.
        $texto = iconv(
            'UTF-8',
            'Windows-1252//TRANSLIT',
            $texto
        );

        $texto = str_replace(
            ["\\", "(", ")", "\r", "\n"],
            ["\\\\", "\\(", "\\)", "", " "],
            $texto
        );

        return $texto;
    }

    function pdfText($x, $y, $size, $texto, $color = '0 0 0') {

        return "
        BT
        /F1 $size Tf
        $color rg
        1 0 0 1 $x $y Tm
        (" . pdfEscape($texto) . ") Tj
        ET
        ";
    }

    // =====================================================
    // 7. DISEÑO DEL CERTIFICADO
    // =====================================================

    $contenido = '';

    // Fondo blanco
    $contenido .= "1 1 1 rg 0 0 842 595 re f\n";

    // Marco exterior dorado
    $contenido .= "0.76 0.59 0.24 RG 5 w 25 25 792 545 re S\n";

    // Marco interior
    $contenido .= "0.76 0.59 0.24 RG 1.5 w 35 35 772 525 re S\n";

    // Encabezado
    $contenido .= pdfText(
        330, 510, 16,
        'ACADEMIA',
        '0.45 0.34 0.12'
    );

    // Título
    $contenido .= pdfText(
        260, 445, 35,
        'CERTIFICADO',
        '0.10 0.20 0.34'
    );

    $contenido .= pdfText(
        340, 415, 15,
        'DE FINALIZACION',
        '0.45 0.34 0.12'
    );

    // Texto principal
    $contenido .= pdfText(
        285, 355, 14,
        'Se otorga el presente reconocimiento a:'
    );

    // Nombre del estudiante
    $contenido .= pdfText(
        170, 300, 27,
        $nombre,
        '0.65 0.48 0.18'
    );

    $contenido .= pdfText(
        220, 260, 13,
        'Por haber completado satisfactoriamente el curso:'
    );

    // Curso
    $contenido .= pdfText(
        170, 220, 22,
        $curso,
        '0.10 0.20 0.34'
    );

    // Fecha
    $contenido .= pdfText(
        340, 180, 13,
        'Fecha: ' . $fecha
    );

    // Firmas
    $contenido .= "0.5 w 120 105 m 340 105 l S\n";
    $contenido .= "0.5 w 500 105 m 720 105 l S\n";

    $contenido .= pdfText(
        170, 85, 11,
        $instructor
    );

    $contenido .= pdfText(
        220, 68, 10,
        'Instructor'
    );

    $contenido .= pdfText(
        555, 85, 11,
        'Academia'
    );

    $contenido .= pdfText(
        560, 68, 10,
        'Institucion educativa'
    );

    // Folio
    $contenido .= pdfText(
        680, 45, 9,
        'FOLIO: ' . $folio
    );

    // =====================================================
    // 8. CONSTRUIR ARCHIVO PDF
    // =====================================================

    $objetos = [];

    $objetos[] = '<< /Type /Catalog /Pages 2 0 R >>';

    $objetos[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';

    $objetos[] = '
        <<
            /Type /Page
            /Parent 2 0 R
            /MediaBox [0 0 842 595]
            /Resources <<
                /Font <<
                    /F1 4 0 R
                >>
            >>
            /Contents 5 0 R
        >>
    ';

    $objetos[] = '
        <<
            /Type /Font
            /Subtype /Type1
            /BaseFont /Helvetica
            /Encoding /WinAnsiEncoding
        >>
    ';

    $objetos[] = '
        <<
            /Length ' . strlen($contenido) . '
        >>
        stream
' . $contenido . '
        endstream
    ';

    $pdf = "%PDF-1.4\n";

    $posiciones = [0];

    foreach ($objetos as $i => $objeto) {

        $numero = $i + 1;

        $posiciones[$numero] = strlen($pdf);

        $pdf .= "$numero 0 obj\n";
        $pdf .= $objeto . "\n";
        $pdf .= "endobj\n";
    }

    // Tabla de referencias
    $inicioXref = strlen($pdf);

    $pdf .= "xref\n";
    $pdf .= "0 " . (count($objetos) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";

    for ($i = 1; $i <= count($objetos); $i++) {

        $pdf .= sprintf(
            "%010d 00000 n \n",
            $posiciones[$i]
        );

    }

    // Final del PDF
    $pdf .= "trailer\n";

    $pdf .= "<< /Size " .
        (count($objetos) + 1) .
        " /Root 1 0 R >>\n";

    $pdf .= "startxref\n";
    $pdf .= $inicioXref . "\n";
    $pdf .= "%%EOF";

    // =====================================================
    // 9. DESCARGAR PDF
    // =====================================================

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/pdf');

    header(
        'Content-Disposition: attachment; filename="Certificado_' .
        $folio . '.pdf"'
    );

    header('Content-Length: ' . strlen($pdf));

    header('Cache-Control: private, no-store, no-cache');

    echo $pdf;

    exit;

} catch (Throwable $e) {

    error_log(
        'Error descargando certificado: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('Error al generar el certificado.');

}