<?php
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReporteController
{
    private $model;

    public function __construct()
    {
        $this->model = new ReporteModel();
    }

    /**
     * Mostrar formulario de filtros + resultados
     * FILTRADO POR ZONA DEL USUARIO
     */
    public function index()
    {
        requireLogin();

        // 🔐 Zona del usuario logueado
        $idZona = $_SESSION["zona_activa"]["id"];

        // Solo agencias de su zona
        $agencias = $this->model->agencias($idZona);

        // ==========================
        // PAGINACIÓN
        // ==========================
        $page  = max(1, (int)($_GET["page"] ?? 1));
        $limit = 10; // cambia a 15/20 si deseas
        $offset = ($page - 1) * $limit;

        $resultados = [];
        $total = 0;
        $totalPages = 1;

        if (!empty($_GET["agencia"])) {

            $idAgencia = (int)$_GET["agencia"];

            // Total para paginar
            $total = $this->model->countReportePorAgencia($idAgencia, $idZona);
            $totalPages = max(1, (int)ceil($total / $limit));

            // Ajuste si alguien pone page muy alto
            if ($page > $totalPages) {
                $page = $totalPages;
                $offset = ($page - 1) * $limit;
            }

            // Resultados paginados
            $resultados = $this->model->reportePorAgenciaPaginado(
                $idAgencia,
                $idZona,
                $limit,
                $offset
            );
        }

        require __DIR__ . "/../views/reportes/reportes.php";
    }

    /**
     * REPORTE GENERAL EXCEL
     * FILTRADO POR ZONA ACTIVA Y RANGO OBLIGATORIO
     */
    public function reporteGeneralExcel()
    {
        requireLogin();

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            exit("Método no permitido.");
        }

        $idZonaActiva = (int)($_SESSION["zona_activa"]["id"] ?? 0);
        $idUsuario = (int)($_SESSION["user"]["id"] ?? 0);

        $fechaInicio = trim($_POST["fecha_inicio"] ?? "");
        $fechaFin = trim($_POST["fecha_fin"] ?? "");

        if ($idZonaActiva <= 0 || $idUsuario <= 0) {
            http_response_code(403);
            exit("No existe una zona activa o usuario válido.");
        }

        // Consultar nuevamente las zonas autorizadas
        $zonasDisponibles = $this->model->zonasDisponiblesUsuario($idUsuario);

        $zonasAutorizadas = array_map(
            "intval",
            array_column($zonasDisponibles, "id")
        );

        // La zona activa siempre está autorizada para este reporte
        $zonasAutorizadas[] = $idZonaActiva;
        $zonasAutorizadas = array_values(array_unique($zonasAutorizadas));

        // Leer las zonas adicionales enviadas desde el formulario
        $zonasSolicitadas = $_POST["zonas"] ?? [];

        if (!is_array($zonasSolicitadas)) {
            http_response_code(400);
            exit("La selección de zonas no es válida.");
        }

        $zonasSolicitadas = array_values(array_unique(array_map(
            "intval",
            $zonasSolicitadas
        )));

        // Rechazar cualquier zona no autorizada
        foreach ($zonasSolicitadas as $zona) {
            if ($zona <= 0 || !in_array($zona, $zonasAutorizadas, true)) {
                http_response_code(403);
                exit("No tiene autorización para consultar una de las zonas seleccionadas.");
            }
        }

        // Siempre incluir la zona activa
        $zonasSeleccionadas = array_values(array_unique(array_merge(
            [$idZonaActiva],
            $zonasSolicitadas
        )));

        // Validar formato real de fechas
        $inicio = DateTime::createFromFormat('!Y-m-d', $fechaInicio);
        $fin = DateTime::createFromFormat('!Y-m-d', $fechaFin);

        if (
            !$inicio ||
            !$fin ||
            $inicio->format('Y-m-d') !== $fechaInicio ||
            $fin->format('Y-m-d') !== $fechaFin
        ) {
            http_response_code(400);
            exit("El formato de las fechas no es válido.");
        }

        // Validar rango
        if ($fechaInicio > $fechaFin) {
            http_response_code(400);
            exit("La fecha inicial no puede ser posterior a la fecha final.");
        }

        // Obtener información
        $data = $this->model->reporteGeneral(
            $zonasSeleccionadas,
            $fechaInicio,
            $fechaFin
        );

        if (empty($data)) {

            // Obtener nombres de todas las zonas seleccionadas
            $zonasTexto = [];

            $nombreZonas = [
                $idZonaActiva => $_SESSION["zona_activa"]["nombre"] ?? "Zona activa"
            ];

            foreach ($zonasDisponibles as $zona) {
                $nombreZonas[(int)$zona["id"]] = $zona["nombre"];
            }

            foreach ($zonasSeleccionadas as $idZona) {
                $zonasTexto[] = $nombreZonas[$idZona] ?? "Zona " . $idZona;
            }

            $mensajeZonas = implode(", ", $zonasTexto);

            http_response_code(404);

            header('Content-Type: application/json; charset=utf-8');

            echo json_encode([
                "success" => false,
                "icon" => "info",
                "title" => "Sin registros",
                "message" => "No se encontraron actas registradas en las zonas: "
                    . $mensajeZonas
                    . " durante el periodo "
                    . date("d/m/Y", strtotime($fechaInicio))
                    . " al "
                    . date("d/m/Y", strtotime($fechaFin))
                    . ". Verifique las fechas o seleccione otro periodo."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }


        /*
        * Por ahora conservamos la exportación actual.
        * En la siguiente fase aplicaremos el nuevo diseño ejecutivo.
        */

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle("Reporte Detallado");

        $headers = array_keys($data[0]);

        $sheet->fromArray($headers, null, 'A1');

        $row = 2;

        foreach ($data as $fila) {

            $values = [];

            foreach ($headers as $h) {
                $values[] = $fila[$h] ?? "";
            }

            $sheet->fromArray($values, null, 'A' . $row);

            $row++;
        }

        /* =====================================================
        FORMATO EJECUTIVO - REPORTE GENERAL DE ACTAS
        ===================================================== */

        $ultimaFila = $row - 1;
        $ultimaColumna = $sheet->getHighestColumn();

        // Color institucional
        $verde = '08785F';
        $blanco = 'FFFFFF';
        $grisBorde = 'B7C9C3';
        $grisAlterno = 'F2F7F5';

        // 1. ENCABEZADO VERDE
        $sheet->getStyle("A1:{$ultimaColumna}1")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => $blanco],
                'size' => 10,
                'name' => 'Arial'
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => $verde]
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText' => true
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => $blanco]
                ]
            ]
        ]);

        // Altura del encabezado
        $sheet->getRowDimension(1)->setRowHeight(32);


        // 2. FORMATO GENERAL DE LA TABLA
        if ($ultimaFila >= 2) {

            $rangoDatos = "A2:{$ultimaColumna}{$ultimaFila}";

            $sheet->getStyle($rangoDatos)->applyFromArray([
                'font' => [
                    'name' => 'Arial',
                    'size' => 10,
                    'color' => ['rgb' => '263238']
                ],
                'alignment' => [
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    'wrapText' => true
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => $grisBorde]
                    ]
                ]
            ]);

            // Filas alternadas
            for ($i = 2; $i <= $ultimaFila; $i++) {

                if ($i % 2 == 0) {

                    $sheet->getStyle("A{$i}:{$ultimaColumna}{$i}")
                        ->getFill()
                        ->setFillType(
                            \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID
                        );

                    $sheet->getStyle("A{$i}:{$ultimaColumna}{$i}")
                        ->getFill()
                        ->getStartColor()
                        ->setRGB($grisAlterno);
                }

            }

            // Altura de filas
            for ($i = 2; $i <= $ultimaFila; $i++) {
                $sheet->getRowDimension($i)->setRowHeight(25);
            }

        }


        // 3. ANCHOS DE COLUMNAS
        foreach (range('A', $ultimaColumna) as $columna) {
            $sheet->getColumnDimension($columna)->setAutoSize(true);
        }

        // Evitar columnas excesivamente anchas
        $anchos = [
            'A' => 13, // Cadena
            'B' => 25, // Oficial Riesgos
            'C' => 22, // Agencia
            'D' => 13, // DNI
            'E' => 25, // Cliente
            'F' => 12, // Tipo cliente
            'G' => 16, // Monto
            'H' => 15, // Fecha
            'I' => 22, // Criterio
            'J' => 16, // Resolución
            'K' => 25, // Criterio denegado
            'L' => 25, // Criterio observado
            'M' => 40, // Comentarios
            'N' => 25, // Oficial proponente
            'O' => 13, // Número acta
            'P' => 13, // DNI RV
            'Q' => 25, // Nombres RV
            'R' => 20, // Parentesco
            'S' => 18, // RV domicilio
            'T' => 35, // Domicilio RV
            'U' => 18, // RV actividad
            'V' => 35, // Actividad RV
            'W' => 18, // RV predio
            'X' => 35  // Predio RV
        ];

        foreach ($anchos as $columna => $ancho) {
            $sheet->getColumnDimension($columna)->setWidth($ancho);
        }


        // 4. FORMATO DE MONTOS
        foreach ($headers as $indice => $encabezado) {

            if ($encabezado === 'Monto') {

                $columnaMonto = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($indice + 1);

                $sheet->getStyle(
                    "{$columnaMonto}2:{$columnaMonto}{$ultimaFila}"
                )->getNumberFormat()->setFormatCode('#,##0.00');
            }

        }


        // 5. FILTROS AUTOMÁTICOS
        $sheet->setAutoFilter("A1:{$ultimaColumna}{$ultimaFila}");

        // 6. INMOVILIZAR ENCABEZADO
        $sheet->freezePane('A2');

        // 7. CONFIGURACIÓN DE IMPRESIÓN
        $sheet->getPageSetup()
            ->setOrientation(
                \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
            );

        $sheet->getPageSetup()
            ->setPaperSize(
                \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A3
            );

        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        $sheet->getPageSetup()->setFitToPage(true);

        $sheet->getPageMargins()->setTop(0.4);
        $sheet->getPageMargins()->setBottom(0.4);
        $sheet->getPageMargins()->setLeft(0.25);
        $sheet->getPageMargins()->setRight(0.25);

        $filename = "Reporte_General_Comite_" .
            date("Ymd_His") . ".xlsx";

        // Limpiar buffers antes de enviar el archivo
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');

        $spreadsheet->disconnectWorksheets();

        exit;
    }

    /**
     * FORMULARIO DEL REPORTE GENERAL
     */
    public function formularioReporteGeneral()
    {
        requireLogin();

        $idZonaActiva = (int)($_SESSION["zona_activa"]["id"] ?? 0);
        $idUsuario = (int)($_SESSION["user"]["id"] ?? 0);

        if ($idZonaActiva <= 0 || $idUsuario <= 0) {
            http_response_code(403);
            exit("No tiene una zona activa o usuario válido.");
        }

        $zonaNombre = $_SESSION["zona_activa"]["nombre"] ?? "Zona no definida";

        // Obtener zonas asignadas y activas del usuario
        $zonasDisponibles = $this->model->zonasDisponiblesUsuario($idUsuario);

        // La zona activa no debe repetirse en los checkboxes
        $zonasDisponibles = array_values(array_filter(
            $zonasDisponibles,
            function ($zona) use ($idZonaActiva) {
                return (int)$zona["id"] !== $idZonaActiva;
            }
        ));

        require __DIR__ . "/../views/reportes/reporte_general.php";
    }

}