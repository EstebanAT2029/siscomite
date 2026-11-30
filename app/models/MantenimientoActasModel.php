<?php

class MantenimientoActasModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->db->set_charset("utf8mb4");
    }

    /* =====================================================
       1. AGENCIAS DE LA ZONA ACTIVA
    ===================================================== */
    public function agenciasPorZona($idZona)
    {
        $sql = "
            SELECT id, nombre_agencia
            FROM agencia
            WHERE id_zona = ?
            ORDER BY nombre_agencia ASC
        ";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new Exception($this->db->error);
        }

        $stmt->bind_param("i", $idZona);
        $stmt->execute();

        $resultado = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $resultado;
    }

    /* =====================================================
       2. LISTAR ACTAS CON PAGINACIÓN Y BÚSQUEDA
    ===================================================== */
    public function listar(
        $idZona,
        $idAgencia = 0,
        $buscar = "",
        $limit = 10,
        $offset = 0
    ) {
        $sql = "
            SELECT
                d.id AS id_detalle,
                c.id AS id_comite,
                d.cadena,
                d.dni,
                d.nombres AS cliente,
                d.monto,
                DATE_FORMAT(c.fecha, '%Y-%m-%d') AS fecha,
                ds.descripcion AS resolucion,
                d.observaciones,
                d.correlativo,
                a.id AS id_agencia,
                a.nombre_agencia,
                CONCAT(u.apellidos, ' ', u.nombres) AS usuario_registro,
                CONCAT(op.apellidos, ' ', op.nombres) AS oficial_proponente

            FROM detalle_comite d

            INNER JOIN comite c
                ON c.id = d.id_comite

            INNER JOIN agencia a
                ON a.id = d.id_agencia

            INNER JOIN decision ds
                ON ds.id = d.id_decision

            INNER JOIN usuarios u
                ON u.id = c.id_usuario

            LEFT JOIN oficiales_negocios op
                ON op.id = d.id_oficial_proponente

            WHERE a.id_zona = ?

              AND (? = 0 OR d.id_agencia = ?)

              AND (
                    ? = ''
                    OR d.cadena LIKE CONCAT('%', ?, '%')
                    OR d.dni LIKE CONCAT('%', ?, '%')
                    OR d.nombres LIKE CONCAT('%', ?, '%')
                    OR CAST(d.correlativo AS CHAR) LIKE CONCAT('%', ?, '%')
              )

            ORDER BY c.fecha DESC, d.id DESC

            LIMIT ? OFFSET ?
        ";

        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            throw new Exception($this->db->error);
        }

        $stmt->bind_param(
            "iiisssssii",
            $idZona,
            $idAgencia,
            $idAgencia,
            $buscar,
            $buscar,
            $buscar,
            $buscar,
            $buscar,
            $limit,
            $offset
        );

        $stmt->execute();

        $resultado = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $resultado;
    }

    /* =====================================================
       3. CONTAR REGISTROS PARA PAGINACIÓN
    ===================================================== */
    public function contar(
        $idZona,
        $idAgencia = 0,
        $buscar = ""
    ) {
        $sql = "
            SELECT COUNT(*) AS total

            FROM detalle_comite d

            INNER JOIN comite c
                ON c.id = d.id_comite

            INNER JOIN agencia a
                ON a.id = d.id_agencia

            WHERE a.id_zona = ?

              AND (? = 0 OR d.id_agencia = ?)

              AND (
                    ? = ''
                    OR d.cadena LIKE CONCAT('%', ?, '%')
                    OR d.dni LIKE CONCAT('%', ?, '%')
                    OR d.nombres LIKE CONCAT('%', ?, '%')
                    OR CAST(d.correlativo AS CHAR) LIKE CONCAT('%', ?, '%')
              )
        ";

        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            throw new Exception($this->db->error);
        }

        $stmt->bind_param(
            "iiisssss",
            $idZona,
            $idAgencia,
            $idAgencia,
            $buscar,
            $buscar,
            $buscar,
            $buscar,
            $buscar
        );

        $stmt->execute();

        $resultado = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return (int)($resultado["total"] ?? 0);
    }

    /* =====================================================
       4. OBTENER UN CASO PARA EDITAR
       Validación por zona activa
    ===================================================== */
    public function obtenerPorId($idDetalle, $idZona)
    {
        $sql = "
            SELECT
                d.id AS id_detalle,
                d.id_comite,
                d.cadena,
                d.correlativo,
                d.dni,
                d.nombres,
                d.monto,
                d.observaciones,
                d.id_agencia,
                c.fecha,
                a.nombre_agencia

            FROM detalle_comite d

            INNER JOIN comite c
                ON c.id = d.id_comite

            INNER JOIN agencia a
                ON a.id = d.id_agencia

            WHERE d.id = ?
              AND a.id_zona = ?

            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            throw new Exception($this->db->error);
        }

        $stmt->bind_param("ii", $idDetalle, $idZona);
        $stmt->execute();

        $resultado = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return $resultado ?: false;
    }

    /* =====================================================
       5. ACTUALIZAR CASO Y AUDITAR CAMBIOS
       La fecha se actualiza para todo el comité.
    ===================================================== */
    public function actualizar($datos, $idUsuario, $idZona)
    {
        $idDetalle = (int)$datos["id_detalle"];

        $this->db->begin_transaction();

        try {

            // Recuperar registro y bloquearlo durante la operación
            $sqlActual = "
                SELECT
                    d.id,
                    d.id_comite,
                    d.dni,
                    d.nombres,
                    d.correlativo,
                    d.monto,
                    d.observaciones,
                    c.fecha

                FROM detalle_comite d

                INNER JOIN comite c
                    ON c.id = d.id_comite

                INNER JOIN agencia a
                    ON a.id = d.id_agencia

                WHERE d.id = ?
                  AND a.id_zona = ?

                LIMIT 1
                FOR UPDATE
            ";

            $stmt = $this->db->prepare($sqlActual);

            if (!$stmt) {
                throw new Exception($this->db->error);
            }

            $stmt->bind_param("ii", $idDetalle, $idZona);
            $stmt->execute();

            $actual = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$actual) {
                throw new Exception(
                    "El registro no existe o no pertenece a su zona activa."
                );
            }

            $idComite = (int)$actual["id_comite"];

            // Valores nuevos
            $nuevos = [
                "dni" => trim($datos["dni"]),
                "nombres" => trim($datos["nombres"]),
                "fecha" => $datos["fecha"],
                "monto" => (float)$datos["monto"],
                "observaciones" => trim($datos["observaciones"]),
                "correlativo" => (int)$datos["correlativo"]
            ];

            // Valores anteriores
            $anteriores = [
                "dni" => $actual["dni"],
                "nombres" => $actual["nombres"],
                "fecha" => $actual["fecha"],
                "monto" => (float)$actual["monto"],
                "observaciones" => $actual["observaciones"] ?? "",
                "correlativo" => (int)$actual["correlativo"]
            ];

            // Registrar únicamente los campos modificados
            $cambios = [];

            foreach ($nuevos as $campo => $valorNuevo) {

                $valorAnterior = $anteriores[$campo];

                if ((string)$valorNuevo !== (string)$valorAnterior) {
                    $cambios[$campo] = [
                        "anterior" => (string)$valorAnterior,
                        "nuevo" => (string)$valorNuevo
                    ];
                }
            }

            if (empty($cambios)) {
                $this->db->commit();

                return [
                    "success" => true,
                    "mensaje" => "No se detectaron cambios en el registro."
                ];
            }

            // Actualizar fecha del comité completo
            if (isset($cambios["fecha"])) {

                $sqlFecha = "
                    UPDATE comite
                    SET fecha = ?
                    WHERE id = ?
                ";

                $stmtFecha = $this->db->prepare($sqlFecha);

                if (!$stmtFecha) {
                    throw new Exception($this->db->error);
                }

                $stmtFecha->bind_param(
                    "si",
                    $nuevos["fecha"],
                    $idComite
                );

                if (!$stmtFecha->execute()) {
                    throw new Exception($stmtFecha->error);
                }

                $stmtFecha->close();
            }

            // Actualizar datos individuales del caso
            $sqlDetalle = "
                UPDATE detalle_comite
                SET
                    dni = ?,
                    nombres = ?,
                    correlativo = ?,
                    monto = ?,
                    observaciones = ?
                WHERE id = ?
            ";

            $stmtDetalle = $this->db->prepare($sqlDetalle);

            if (!$stmtDetalle) {
                throw new Exception($this->db->error);
            }

            $stmtDetalle->bind_param(
                "ssidsi",
                $nuevos["dni"],
                $nuevos["nombres"],
                $nuevos["correlativo"],
                $nuevos["monto"],
                $nuevos["observaciones"],
                $idDetalle
            );

            if (!$stmtDetalle->execute()) {
                throw new Exception($stmtDetalle->error);
            }

            $stmtDetalle->close();

            // Guardar auditoría por cada campo modificado
            $sqlAuditoria = "
                INSERT INTO auditoria_mantenimiento_actas (
                    id_comite,
                    id_detalle,
                    id_usuario,
                    campo_modificado,
                    valor_anterior,
                    valor_nuevo
                ) VALUES (?, ?, ?, ?, ?, ?)
            ";

            $stmtAuditoria = $this->db->prepare($sqlAuditoria);

            if (!$stmtAuditoria) {
                throw new Exception($this->db->error);
            }

            foreach ($cambios as $campo => $valores) {

                $stmtAuditoria->bind_param(
                    "iiisss",
                    $idComite,
                    $idDetalle,
                    $idUsuario,
                    $campo,
                    $valores["anterior"],
                    $valores["nuevo"]
                );

                if (!$stmtAuditoria->execute()) {
                    throw new Exception($stmtAuditoria->error);
                }
            }

            $stmtAuditoria->close();

            $this->db->commit();

            return [
                "success" => true,
                "mensaje" => "Los cambios se guardaron correctamente."
            ];

        } catch (Throwable $e) {

            $this->db->rollback();

            throw new Exception(
                "No se pudo actualizar el acta: " . $e->getMessage()
            );
        }
    }

    /* =====================================================
    6. BÚSQUEDA DINÁMICA POR PALABRAS
    ===================================================== */
    private function ejecutarBusqueda($sql, $tipos, $parametros)
    {
        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            throw new Exception("Error al preparar búsqueda: " . $this->db->error);
        }

        if (!empty($parametros)) {
            $bind = [$tipos];

            foreach ($parametros as $i => $valor) {
                $bind[] = &$parametros[$i];
            }

            call_user_func_array([$stmt, "bind_param"], $bind);
        }

        if (!$stmt->execute()) {
            throw new Exception("Error al ejecutar búsqueda: " . $stmt->error);
        }

        return $stmt;
    }

    /* =====================================================
    7. LISTAR RESULTADOS DE BÚSQUEDA DINÁMICA
    ===================================================== */
    public function buscarDinamico(
        $idZona,
        $idAgencia = 0,
        $buscar = "",
        $limit = 10,
        $offset = 0
    ) {
        $sql = "
            SELECT
                d.id AS id_detalle,
                c.id AS id_comite,
                d.cadena,
                d.dni,
                d.nombres AS cliente,
                d.monto,
                DATE_FORMAT(c.fecha, '%Y-%m-%d') AS fecha,
                ds.descripcion AS resolucion,
                d.observaciones,
                d.correlativo,
                a.id AS id_agencia,
                a.nombre_agencia,
                CONCAT(u.apellidos, ' ', u.nombres) AS usuario_registro,
                CONCAT(op.apellidos, ' ', op.nombres) AS oficial_proponente
            FROM detalle_comite d
            INNER JOIN comite c ON c.id = d.id_comite
            INNER JOIN agencia a ON a.id = d.id_agencia
            INNER JOIN decision ds ON ds.id = d.id_decision
            INNER JOIN usuarios u ON u.id = c.id_usuario
            LEFT JOIN oficiales_negocios op ON op.id = d.id_oficial_proponente
            WHERE a.id_zona = ?
        ";

        $tipos = "i";
        $parametros = [(int)$idZona];

        if ((int)$idAgencia > 0) {
            $sql .= " AND d.id_agencia = ?";
            $tipos .= "i";
            $parametros[] = (int)$idAgencia;
        }

        $buscar = trim(preg_replace('/\s+/', ' ', $buscar));

        if ($buscar !== "") {
            $palabras = preg_split('/\s+/', $buscar);

            foreach ($palabras as $palabra) {
                $sql .= "
                    AND (
                        d.dni LIKE ?
                        OR d.nombres LIKE ?
                        OR d.cadena LIKE ?
                        OR CAST(d.correlativo AS CHAR) LIKE ?
                    )
                ";

                $coincidencia = "%" . $palabra . "%";

                for ($i = 0; $i < 4; $i++) {
                    $tipos .= "s";
                    $parametros[] = $coincidencia;
                }
            }
        }

        $sql .= "
            ORDER BY c.fecha DESC, d.id DESC
            LIMIT ? OFFSET ?
        ";

        $tipos .= "ii";
        $parametros[] = (int)$limit;
        $parametros[] = (int)$offset;

        $stmt = $this->ejecutarBusqueda($sql, $tipos, $parametros);

        $resultado = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $resultado;
    }

    /* =====================================================
    8. CONTAR RESULTADOS DE BÚSQUEDA DINÁMICA
    ===================================================== */
    public function contarBusquedaDinamica(
        $idZona,
        $idAgencia = 0,
        $buscar = ""
    ) {
        $sql = "
            SELECT COUNT(*) AS total
            FROM detalle_comite d
            INNER JOIN comite c ON c.id = d.id_comite
            INNER JOIN agencia a ON a.id = d.id_agencia
            WHERE a.id_zona = ?
        ";

        $tipos = "i";
        $parametros = [(int)$idZona];

        if ((int)$idAgencia > 0) {
            $sql .= " AND d.id_agencia = ?";
            $tipos .= "i";
            $parametros[] = (int)$idAgencia;
        }

        $buscar = trim(preg_replace('/\s+/', ' ', $buscar));

        if ($buscar !== "") {
            $palabras = preg_split('/\s+/', $buscar);

            foreach ($palabras as $palabra) {
                $sql .= "
                    AND (
                        d.dni LIKE ?
                        OR d.nombres LIKE ?
                        OR d.cadena LIKE ?
                        OR CAST(d.correlativo AS CHAR) LIKE ?
                    )
                ";

                $coincidencia = "%" . $palabra . "%";

                for ($i = 0; $i < 4; $i++) {
                    $tipos .= "s";
                    $parametros[] = $coincidencia;
                }
            }
        }

        $stmt = $this->ejecutarBusqueda($sql, $tipos, $parametros);

        $resultado = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return (int)($resultado["total"] ?? 0);
    }

}