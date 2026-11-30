<?php

class ReporteModel
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->db->set_charset("utf8mb4");
    }

    /**
     * REPORTE DE COMITÉS
     *
     * Permite filtrar por:
     * - Agencia
     * - Una o varias zonas
     * - Fecha inicio
     * - Fecha fin
     */
    public function reportePorAgencia(
        $idAgencia = null,
        $zonas = [],
        $fechaInicio = null,
        $fechaFin = null
        ) 
        {
            $where = [];
            $params = [];
            $types = "";

            /*
            |--------------------------------------------------------------------------
            | FECHA INICIO
            |--------------------------------------------------------------------------
            */
            if (!empty($fechaInicio)) {

                $where[] = "c.fecha >= ?";

                $params[] = $fechaInicio;

                $types .= "s";
            }

            /*
            |--------------------------------------------------------------------------
            | FECHA FIN
            |--------------------------------------------------------------------------
            */
            if (!empty($fechaFin)) {

                $where[] = "c.fecha <= ?";

                $params[] = $fechaFin;

                $types .= "s";
            }
            /*
            |--------------------------------------------------------------------------
            | AGENCIA
            |--------------------------------------------------------------------------
            */
            if (!empty($idAgencia)) {

                $where[] = "d.id_agencia = ?";

                $params[] = (int)$idAgencia;

                $types .= "i";
            }
            /*
            |--------------------------------------------------------------------------
            | ZONAS
            |--------------------------------------------------------------------------
            */
            if (!empty($zonas)) {

                /*
                * Normalizamos las zonas
                */
                $zonas = array_map('intval', $zonas);

                /*
                * Eliminamos duplicados
                */
                $zonas = array_values(array_unique($zonas));

                /*
                * Generamos:
                *
                * ?, ?, ?
                */
                $placeholders = implode(
                    ",",
                    array_fill(0, count($zonas), "?")
                );
                $where[] = "a.id_zona IN ($placeholders)";

                foreach ($zonas as $zona) {

                    $params[] = $zona;

                    $types .= "i";
                }
            }
            /*
            |--------------------------------------------------------------------------
            | WHERE
            |--------------------------------------------------------------------------
            */
            $whereSQL = "";

            if (!empty($where)) {

                $whereSQL =
                    "WHERE " .
                    implode(" AND ", $where);
            }
            /*
            |--------------------------------------------------------------------------
            | CONSULTA
            |--------------------------------------------------------------------------
            */
            $sql = "

                SELECT
                    d.id AS id_detalle,
                    d.cadena,
                    a.nombre_agencia,
                    d.dni,
                    d.nombres AS cliente,
                    d.monto,

                    c.fecha,
                    CASE d.id_decision
                        WHEN 1 THEN 'Aprobado'
                        WHEN 2 THEN 'Observado'
                        WHEN 3 THEN 'Denegado'
                        ELSE 'Sin decisión'
                    END AS resolucion,
                        cd.descripcion AS Criterio_Denegado,
                        co.descripcion AS Criterio_Observado,
                        d.observaciones,
                    CONCAT(
                        u.apellidos,
                        ' ',
                        u.nombres
                    ) AS usuario_registro,
                    c.id AS id_comite,
                    d.correlativo,
                    CONCAT(
                        op.apellidos,
                        ' ',
                        op.nombres
                    ) AS oficial_proponente
                FROM detalle_comite d
                INNER JOIN comite c
                    ON c.id = d.id_comite
                INNER JOIN agencia a
                    ON a.id = d.id_agencia
                INNER JOIN usuarios u
                    ON u.id = c.id_usuario
                LEFT JOIN oficiales_negocios op
                    ON op.id = d.id_oficial_proponente
                $whereSQL

                ORDER BY

                    c.fecha DESC,
                    a.nombre_agencia ASC,
                    d.cadena ASC
            ";
            /*
            |--------------------------------------------------------------------------
            | PREPARAR
            |--------------------------------------------------------------------------
            */
            $stmt = $this->db->prepare($sql);

            if (!$stmt) {
                throw new Exception(
                    "Error preparando reportePorAgencia: "
                    . $this->db->error
                );
            }
            /*
            |--------------------------------------------------------------------------
            | BIND PARAMETERS
            |--------------------------------------------------------------------------
            */
            if (!empty($params)) {

                // Enlazar parámetros correctamente por referencia
                $bindParams = [];
                $bindParams[] = $types;

                foreach ($params as $key => $valor) {
                    $bindParams[] = &$params[$key];
                }

                if (!call_user_func_array([$stmt, "bind_param"], $bindParams)) {
                    throw new Exception(
                        "Error enlazando parámetros del reporte: " . $stmt->error
                    );
                }

                unset($bindParams);
            }
            /*
            |--------------------------------------------------------------------------
            | EJECUTAR
            |--------------------------------------------------------------------------
            */
            if (!$stmt->execute()) {

                throw new Exception(
                    "Error ejecutando reportePorAgencia: "
                    . $stmt->error
                );
            }
            /*
            |--------------------------------------------------------------------------
            | RESULTADO
            |--------------------------------------------------------------------------
            */
            return $stmt
                ->get_result()
                ->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * AGENCIAS DISPONIBLES SEGÚN ZONA DEL USUARIO
     */
    public function agencias($idZona)
    {
        $sql = "
            SELECT id, nombre_agencia
            FROM agencia
            WHERE id_zona = ?
            ORDER BY nombre_agencia ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $idZona);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    /* =====================================================
    ZONAS ASIGNADAS AL USUARIO
    Solo asignaciones activas
    ===================================================== */
    public function zonasDisponiblesUsuario($idUsuario)
    {
        $sql = "
            SELECT
                z.id,
                z.nombre
            FROM usuario_zona uz
            INNER JOIN zonas z
                ON z.id = uz.id_zona
            WHERE uz.id_usuario = ?
            AND uz.estado = 1
            ORDER BY z.nombre ASC
        ";

        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            throw new Exception(
                "Error consultando zonas del usuario: " . $this->db->error
            );
        }

        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();

        $resultado = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $resultado;
    }
    /* =====================================================
    REPORTE GENERAL DE ACTAS
    FILTRADO POR UNA O VARIAS ZONAS
    ===================================================== */
    public function reporteGeneral(
        $zonas,
        $fechaInicio = null,
        $fechaFin = null
    ) {
        $zonas = array_values(array_unique(array_map('intval', $zonas)));

        if (empty($zonas) || in_array(0, $zonas, true)) {
            throw new Exception("Debe seleccionar al menos una zona válida.");
        }

        $placeholders = implode(",", array_fill(0, count($zonas), "?"));

        $sql = "
            SELECT
                d.cadena AS Cadena,
                CONCAT(u.apellidos, ' ', u.nombres) AS Oficial_Riesgos,
                a.nombre_agencia AS Agencia,
                d.dni AS DNI,
                d.nombres AS Cliente,
                d.tipo_cli AS TipoClie,
                d.monto AS Monto,
                DATE_FORMAT(c.fecha, '%d/%m/%Y') AS Fecha,
                cc.codigo AS Criterio,
                ds.descripcion AS Resolucion,
                cd.descripcion AS Criterio_Denegado,
                co.descripcion AS Criterio_Observado,
                d.observaciones AS Comentarios,
                CONCAT(op.apellidos, ' ', op.nombres) AS Oficial_Proponente,
                d.correlativo AS Num_Acta,
                rv.dni AS DNI_RV,
                CONCAT(rv.apellidos, ' ', rv.nombres) AS Nombres_RV,
                rv.grado_consanguinidad AS Parentesco,
                rv.domicilio_si AS RV_Por_Domicilio_,
                rv.domicilio_texto AS Domicilio_RV,
                rv.actividad_si AS RV_Por_Actividad,
                rv.actividad_texto AS Actividad_RV,
                rv.predio_si AS RV_Por_Predio,
                rv.predio_texto AS Predio_RV

            FROM comite c
            INNER JOIN detalle_comite d
                ON d.id_comite = c.id
            INNER JOIN agencia a
                ON a.id = d.id_agencia
            INNER JOIN decision ds
                ON ds.id = d.id_decision
            INNER JOIN usuarios u
                ON u.id = c.id_usuario
            LEFT JOIN oficiales_negocios op
                ON op.id = d.id_oficial_proponente
            LEFT JOIN criterios_comite cc
                ON cc.id = d.id_criterio
            LEFT JOIN criterios_denegado cd
                ON cd.id = d.id_criterio_denegado
            LEFT JOIN criterios_observado co
                ON co.id = d.id_criterio_observado
            LEFT JOIN riesgo_vinculado rv
                ON rv.id_detalle_comite = d.id

            WHERE a.id_zona IN ($placeholders)
        ";

        $params = $zonas;
        $types = str_repeat("i", count($zonas));

        if (!empty($fechaInicio) && !empty($fechaFin)) {

            if (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) ||
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)
            ) {
                throw new Exception("Formato de fecha inválido.");
            }

            if ($fechaInicio > $fechaFin) {
                throw new Exception(
                    "La fecha inicial no puede ser mayor que la fecha final."
                );
            }

            $sql .= " AND c.fecha BETWEEN ? AND ?";

            $params[] = $fechaInicio;
            $params[] = $fechaFin;
            $types .= "ss";
        }

        $sql .= " ORDER BY c.fecha DESC, a.nombre_agencia ASC, d.id ASC";

        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            throw new Exception(
                "Error preparando reporte general: " . $this->db->error
            );
        }

        $stmt->bind_param($types, ...$params);

        if (!$stmt->execute()) {
            throw new Exception(
                "Error ejecutando reporte general: " . $stmt->error
            );
        }

        $resultado = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $resultado;
    }



        /**
     * CONTAR REGISTROS PARA PAGINACIÓN
     * (MISMO FILTRO QUE reportePorAgencia)
     */
    public function countReportePorAgencia($idAgencia, $idZona)
    {
        $sql = "
            SELECT COUNT(*) AS total
            FROM detalle_comite d
            INNER JOIN agencia a ON a.id = d.id_agencia
            WHERE d.id_agencia = ?
              AND a.id_zona = ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ii", $idAgencia, $idZona);
        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();
        return (int)$row["total"];
    }

    /**
     * REPORTE POR AGENCIA PAGINADO
     * (MISMO SQL QUE reportePorAgencia + LIMIT / OFFSET)
     */
    public function reportePorAgenciaPaginado($idAgencia, $idZona, $limit, $offset)
    {
        $sql = "
            SELECT 
                d.id AS id_detalle,
                d.cadena,
                a.nombre_agencia,
                d.dni,
                d.nombres AS cliente,
                d.monto,
                c.fecha,

                CASE d.id_decision
                    WHEN 1 THEN 'Aprobado'
                    WHEN 2 THEN 'Observado'
                    WHEN 3 THEN 'Denegado'
                    ELSE 'Sin decisión'
                END AS resolucion,

                d.observaciones,

                CONCAT(u.apellidos, ' ', u.nombres) AS usuario_registro,

                c.id AS id_comite,
                d.correlativo,

                CONCAT(op.apellidos, ' ', op.nombres) AS oficial_proponente

            FROM detalle_comite d
            INNER JOIN comite c ON c.id = d.id_comite
            INNER JOIN agencia a ON a.id = d.id_agencia
            INNER JOIN usuarios u ON u.id = c.id_usuario
            LEFT JOIN oficiales_negocios op ON op.id = d.id_oficial_proponente

            WHERE d.id_agencia = ?
              AND a.id_zona = ?

            ORDER BY c.fecha DESC
            LIMIT ? OFFSET ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("iiii", $idAgencia, $idZona, $limit, $offset);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}