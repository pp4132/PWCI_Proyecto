
<?php

require_once __DIR__ . "/../Model/conexion.php";
require_once __DIR__ . "/../Model/Curso.php";

class BusquedaController
{
    private Curso $modelo;

    public function __construct()
    {
        $database = new Database();

        $conexion = $database->conectar();

        $this->modelo = new Curso($conexion);
    }

    public function index(array $filtros): array
    {
        // Normalizar parámetros recibidos

        $parametros = [
            'q' => trim($filtros['q'] ?? ''),
            'categoria' => trim($filtros['categoria'] ?? ''),
            'nivel' => $filtros['nivel'] ?? [],
            'precio' => $filtros['precio'] ?? [],
            'orden' => $filtros['orden'] ?? 'relevancia'
        ];

        // Obtener cursos de MySQL

        $cursos = $this->modelo->buscarCursos($parametros);

        // Obtener categorías de MySQL

        $categorias = $this->modelo->obtenerCategorias();

        return [
            'busqueda' => $parametros['q'],
            'categoriaSeleccionada' => $parametros['categoria'],
            'nivelesSeleccionados' => is_array($parametros['nivel'])
                ? $parametros['nivel']
                : [],
            'preciosSeleccionados' => is_array($parametros['precio'])
                ? $parametros['precio']
                : [],
            'ordenSeleccionado' => $parametros['orden'],
            'cursos' => $cursos,
            'categorias' => $categorias
        ];
    }
}
