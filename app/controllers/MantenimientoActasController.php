<?php

class MantenimientoActasController
{
    private $model;

    public function __construct()
    {
        $this->model = new MantenimientoActasModel();
    }

    /* =====================================================
       1. LISTADO PRINCIPAL
    ===================================================== */
    public function index()
    {
        requireLogin();

        $idZona = (int)($_SESSION["zona_activa"]["id"] ?? 0);

        if ($idZona <= 0) {
            http_response_code(403);
            exit("No tiene una zona activa.");
        }

        $agencias = $this->model->agenciasPorZona($idZona);

        $idAgencia = (int)($_GET["agencia"] ?? 0);
        $buscar = trim($_GET["buscar"] ?? "");

        $page = max(1, (int)($_GET["page"] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $total = $this->model->contar(
            $idZona,
            $idAgencia,
            $buscar
        );

        $totalPages = max(1, (int)ceil($total / $limit));

        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $limit;
        }

        $resultados = $this->model->listar(
            $idZona,
            $idAgencia,
            $buscar,
            $limit,
            $offset
        );

        $nombreZona = $_SESSION["zona_activa"]["nombre"] ?? "";

        $mensaje = $_SESSION["mantenimiento_mensaje"] ?? null;
        $tipoMensaje = $_SESSION["mantenimiento_tipo"] ?? "success";

        unset(
            $_SESSION["mantenimiento_mensaje"],
            $_SESSION["mantenimiento_tipo"]
        );

        require __DIR__ . "/../views/mantenimiento_actas/index.php";
    }

    /* =====================================================
       2. MOSTRAR FORMULARIO DE EDICIÓN
    ===================================================== */
    public function editar()
    {
        requireLogin();

        $idZona = (int)($_SESSION["zona_activa"]["id"] ?? 0);
        $idDetalle = (int)($_GET["id"] ?? 0);

        if ($idZona <= 0 || $idDetalle <= 0) {
            http_response_code(400);
            exit("Solicitud inválida.");
        }

        $registro = $this->model->obtenerPorId(
            $idDetalle,
            $idZona
        );

        if (!$registro) {
            http_response_code(404);
            exit("El registro no existe o no pertenece a su zona activa.");
        }
        $idAgenciaFiltro = (int)($_GET["agencia"] ?? 0);
        $buscarFiltro = trim($_GET["buscar"] ?? "");
        $pageFiltro = max(1, (int)($_GET["page"] ?? 1));
        
        require __DIR__ . "/../views/mantenimiento_actas/editar.php";
    }

    /* =====================================================
       3. ACTUALIZAR REGISTRO
    ===================================================== */
    public function actualizar()
    {
        requireLogin();

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            exit("Método no permitido.");
        }

        $idZona = (int)($_SESSION["zona_activa"]["id"] ?? 0);
        $idUsuario = (int)($_SESSION["user"]["id"] ?? 0);

        $idDetalle = (int)($_POST["id_detalle"] ?? 0);

        try {

            if ($idZona <= 0 || $idUsuario <= 0 || $idDetalle <= 0) {
                throw new Exception("No se pudo identificar el registro o usuario.");
            }

            $dni = trim($_POST["dni"] ?? "");
            $nombres = trim($_POST["nombres"] ?? "");
            $fecha = trim($_POST["fecha"] ?? "");
            $monto = trim($_POST["monto"] ?? "");
            $observaciones = trim($_POST["observaciones"] ?? "");
            $correlativo = trim($_POST["correlativo"] ?? "");

            // Validar DNI
            if (!preg_match('/^[0-9]{8,15}$/', $dni)) {
                throw new Exception("El DNI debe contener entre 8 y 15 dígitos.");
            }

            // Validar nombres
            if ($nombres === "" || mb_strlen($nombres, "UTF-8") > 150) {
                throw new Exception("Ingrese los nombres del cliente. Máximo 150 caracteres.");
            }

            // Validar fecha
            $fechaObjeto = DateTime::createFromFormat("!Y-m-d", $fecha);

            if (
                !$fechaObjeto ||
                $fechaObjeto->format("Y-m-d") !== $fecha
            ) {
                throw new Exception("Ingrese una fecha válida.");
            }

            // Validar monto
            if (
                $monto === "" ||
                !is_numeric($monto) ||
                (float)$monto < 0
            ) {
                throw new Exception("Ingrese un monto válido.");
            }

            // Validar correlativo
            if (
                $correlativo === "" ||
                !ctype_digit($correlativo) ||
                (int)$correlativo <= 0
            ) {
                throw new Exception("Ingrese un correlativo válido.");
            }

            $datos = [
                "id_detalle" => $idDetalle,
                "dni" => $dni,
                "nombres" => $nombres,
                "fecha" => $fecha,
                "monto" => (float)$monto,
                "observaciones" => $observaciones,
                "correlativo" => (int)$correlativo
            ];

            $resultado = $this->model->actualizar(
                $datos,
                $idUsuario,
                $idZona
            );

            $_SESSION["mantenimiento_mensaje"] =
                $resultado["mensaje"] ?? "Actualización realizada correctamente.";

            $_SESSION["mantenimiento_tipo"] = "success";

        } catch (Throwable $e) {

            $_SESSION["mantenimiento_mensaje"] = $e->getMessage();
            $_SESSION["mantenimiento_tipo"] = "danger";
        }

        // Volver al listado conservando los filtros
        $idAgencia = (int)($_POST["id_agencia_filtro"] ?? 0);
        $buscar = trim($_POST["buscar_filtro"] ?? "");
        $page = max(1, (int)($_POST["page_filtro"] ?? 1));

        $params = [
            "url" => "mantenimiento-actas",
            "page" => $page
        ];

        if ($idAgencia > 0) {
            $params["agencia"] = $idAgencia;
        }

        if ($buscar !== "") {
            $params["buscar"] = $buscar;
        }

        header("Location: index.php?" . http_build_query($params));
        exit;
    }

    /* =====================================================
    4. BÚSQUEDA DINÁMICA AJAX
    ===================================================== */
    public function buscarAjax()
    {
        requireLogin();

        header("Content-Type: application/json; charset=utf-8");

        try {
            $idZona = (int)($_SESSION["zona_activa"]["id"] ?? 0);

            if ($idZona <= 0) {
                http_response_code(403);
                echo json_encode([
                    "success" => false,
                    "message" => "No tiene una zona activa."
                ]);
                exit;
            }

            $idAgencia = (int)($_GET["agencia"] ?? 0);
            $buscar = trim($_GET["buscar"] ?? "");
            $page = max(1, (int)($_GET["page"] ?? 1));

            $limit = 10;

            $total = $this->model->contarBusquedaDinamica(
                $idZona,
                $idAgencia,
                $buscar
            );

            $totalPages = max(1, (int)ceil($total / $limit));

            if ($page > $totalPages) {
                $page = $totalPages;
            }

            $offset = ($page - 1) * $limit;

            $resultados = $this->model->buscarDinamico(
                $idZona,
                $idAgencia,
                $buscar,
                $limit,
                $offset
            );

            echo json_encode([
                "success" => true,
                "resultados" => $resultados,
                "total" => $total,
                "page" => $page,
                "totalPages" => $totalPages
            ], JSON_UNESCAPED_UNICODE);

        } catch (Throwable $e) {
            http_response_code(500);

            echo json_encode([
                "success" => false,
                "message" => "No se pudo realizar la búsqueda."
            ], JSON_UNESCAPED_UNICODE);
        }

        exit;
    }

}