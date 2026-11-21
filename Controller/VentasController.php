
<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Model/conexion.php';
require_once __DIR__ . '/../Model/Usuario.php';
require_once __DIR__ . '/../Model/Pago.php';

// =====================================================
// 1. SEGURIDAD
// =====================================================

AuthMiddleware::requiereRol(['Instructor']);

$idUsuario = AuthMiddleware::obtenerUsuarioId();
$rolSesion = AuthMiddleware::obtenerRol();

try {

    // =====================================================
    // 2. CONEXIÓN Y MODELOS
    // =====================================================

    $database = new Database();
    $db = $database->conectar();

    $modeloUsuario = new Usuario($db);
    $modeloPago = new Pago($db);

    // =====================================================
    // 3. DATOS DEL INSTRUCTOR
    // =====================================================

    $usuarioDB = $modeloUsuario->obtenerUsuario($idUsuario);

    if (
        !$usuarioDB ||
        $usuarioDB['estatus'] !== 'Activo'
    ) {
        http_response_code(403);
        exit('La cuenta no está activa o no existe.');
    }

    // =====================================================
    // 4. VALIDAR ROL
    // =====================================================

    $claveRol = strtolower(
        trim($usuarioDB['nombre_rol'])
    );

    if (
        $claveRol !== 'instructor' ||
        $rolSesion !== 'Instructor'
    ) {
        http_response_code(403);
        exit('La sesión no coincide con el rol actual.');
    }

    // =====================================================
    // 5. PREPARAR DATOS DEL USUARIO
    // =====================================================

    $datos = [
        'usuario' => [
            'id' => (int) $usuarioDB['id_usuario'],
            'nombre' => $usuarioDB['nombre'],
            'apellido' => $usuarioDB['apellidos'],
            'correo' => $usuarioDB['email'],
            'foto' => $usuarioDB['foto'],
            'telefono' => '',
            'rol' => 'Instructor'
        ]
    ];

    // =====================================================
    // 6. RESUMEN DE VENTAS
    // =====================================================

    $resumenDB = $modeloPago->obtenerResumenInstructor(
        $idUsuario
    );

    $ingresosTotales = (float) (
        $resumenDB['ingresos_totales'] ?? 0
    );

    $totalVentas = (int) (
        $resumenDB['total_ventas'] ?? 0
    );

    $ingresosMes = (float) (
        $resumenDB['ingresos_mes'] ?? 0
    );

    $ingresosMesAnterior = (float) (
        $resumenDB['ingresos_mes_anterior'] ?? 0
    );

    $ticketPromedio = $totalVentas > 0
        ? $ingresosTotales / $totalVentas
        : 0;

    $variacionMes = 0;

    if ($ingresosMesAnterior > 0) {

        $variacionMes = (
            ($ingresosMes - $ingresosMesAnterior)
            / $ingresosMesAnterior
        ) * 100;

    } elseif ($ingresosMes > 0) {

        $variacionMes = 100;
    }

    // =====================================================
    // 7. RESUMEN PARA LA VISTA
    // =====================================================

    $datos['resumen'] = [

        [
            'titulo' => 'Ingresos totales',
            'valor' => '$' . number_format($ingresosTotales, 2),
            'descripcion' => 'Ingresos acumulados',
            'icono' => '$',
            'color' => 'green'
        ],

        [
            'titulo' => 'Ventas',
            'valor' => number_format($totalVentas),
            'descripcion' => 'Pagos completados',
            'icono' => '↗',
            'color' => 'blue'
        ],

        [
            'titulo' => 'Ingresos este mes',
            'valor' => '$' . number_format($ingresosMes, 2),
            'descripcion' => sprintf(
                '%+.1f%% respecto al mes anterior',
                $variacionMes
            ),
            'icono' => '◷',
            'color' => 'purple'
        ],

        [
            'titulo' => 'Ticket promedio',
            'valor' => '$' . number_format($ticketPromedio, 2),
            'descripcion' => 'Por venta realizada',
            'icono' => '◎',
            'color' => 'orange'
        ]
    ];

    // =====================================================
    // 8. VENTAS RECIENTES
    // =====================================================

    $ventasDB = $modeloPago->obtenerVentasRecientes(
        $idUsuario
    );

    $datos['ventas'] = [];

    foreach ($ventasDB as $venta) {

        $nombreEstudiante = trim(
            $venta['nombre'] . ' ' . $venta['apellidos']
        );

        $datos['ventas'][] = [

            'id' => (int) $venta['id_pago'],

            'curso' => $venta['nombre_curso'],

            'id_curso' => (int) $venta['id_curso'],

            'estudiante' => $nombreEstudiante,

            'fecha' => date(
                'd/m/Y H:i',
                strtotime($venta['fecha_pago'])
            ),

            'importe' => (float) $venta['monto'],

            'estado' => $venta['estado_pago'],

            'metodo' => $venta['metodo_pago'],

            'inicial' => strtoupper(
                substr($nombreEstudiante, 0, 1)
            )
        ];
    }

    // =====================================================
    // 9. CURSOS CON MÁS VENTAS
    // =====================================================

    $rankingDB = $modeloPago->obtenerRankingCursos(
        $idUsuario
    );

    $colores = [
        'purple',
        'blue',
        'green',
        'orange',
        'pink'
    ];

    $datos['rankingCursos'] = [];

    foreach ($rankingDB as $index => $curso) {

        $datos['rankingCursos'][] = [

            'posicion' => $index + 1,

            'id' => (int) $curso['id_curso'],

            'titulo' => $curso['nombre_curso'],

            'ventas' => (int) $curso['total_ventas'],

            'ingresos' => (float) $curso['ingresos'],

            'imagen_url' => $curso['imagen_url'],

            'color' => $colores[$index % count($colores)]
        ];
    }

    // =====================================================
    // 10. INGRESOS DE LOS ÚLTIMOS 12 MESES
    // =====================================================

    $graficaDB = $modeloPago->obtenerIngresosUltimos12Meses(
        $idUsuario
    );

    $ingresosPorMes = [];

    foreach ($graficaDB as $fila) {

        $ingresosPorMes[$fila['periodo']] =
            (float) $fila['ingresos'];
    }

    $meses = [
        1 => 'Ene',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Abr',
        5 => 'May',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Ago',
        9 => 'Sep',
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Dic'
    ];

    $datos['grafica'] = [];

    $fechaInicio = new DateTimeImmutable(
        date('Y-m-01')
    );

    $fechaInicio = $fechaInicio->modify('-11 months');

    for ($i = 0; $i < 12; $i++) {

        $fecha = $fechaInicio->modify("+{$i} months");

        $periodo = $fecha->format('Y-m');

        $datos['grafica'][] = [

            'mes' => $meses[(int) $fecha->format('n')],

            'periodo' => $periodo,

            'ingresos' => $ingresosPorMes[$periodo] ?? 0
        ];
    }

    // =====================================================
    // 11. CARGAR VISTA
    // =====================================================

    require __DIR__ . '/../View/Instructor/Ventas.php';

} catch (Throwable $e) {

    error_log(
        'Error en VentasController: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('No se pudo cargar la información de ventas.');
}
