<?php
$title = "Reporte General de Actas";
require __DIR__ . "/../layout/header.php";

$zonaNombre = $_SESSION["zona_activa"]["nombre"] ?? "Zona no definida";
?>

<div class="container mt-4 mb-5">

    <!-- ENCABEZADO -->
    <div class="mb-4">
        <h3 class="fw-bold">Reporte General de Actas</h3>
        <p class="text-muted mb-0">
            Generación de reporte consolidado de comités de crédito.
        </p>
    </div>

    <!-- TARJETA DE FILTROS -->
    <div class="card shadow-sm border rounded-3">

        <div class="card-body p-4">

            <form
                id="formReporteGeneral"
                method="POST"
                action="index.php?url=reportes/general-excel"
            >

                <!-- ZONA ACTIVA -->
                <div class="mb-4">

                    <label class="form-label fw-semibold">
                        Zona de trabajo
                    </label>

                    <div class="form-control bg-light d-flex align-items-center"
                         style="height: 42px;">

                        <i class="bi bi-geo-alt-fill text-success me-2"></i>

                        <strong>
                            <?= htmlspecialchars($zonaNombre, ENT_QUOTES, 'UTF-8') ?>
                        </strong>

                        <span class="badge bg-success ms-2">
                            Zona activa
                        </span>

                    </div>

                    <small class="text-muted">
                        El reporte incluirá únicamente información de esta zona.
                    </small>

                </div>

                <hr>

                <!-- RANGO DE FECHAS -->
                <div class="mb-3">

                    <h5 class="fw-semibold mb-3">
                        <i class="bi bi-calendar-range me-2 text-primary"></i>
                        Periodo del reporte
                    </h5>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label for="fecha_inicio" class="form-label">
                                Fecha de inicio <span class="text-danger">*</span>
                            </label>

                            <input
                                type="date"
                                class="form-control"
                                id="fecha_inicio"
                                name="fecha_inicio"
                                required
                            >

                        </div>

                        <div class="col-md-6">

                            <label for="fecha_fin" class="form-label">
                                Fecha de fin <span class="text-danger">*</span>
                            </label>

                            <input
                                type="date"
                                class="form-control"
                                id="fecha_fin"
                                name="fecha_fin"
                                required
                            >

                        </div>

                    </div>

                    <div class="form-text mt-2">
                        Seleccione obligatoriamente ambas fechas para generar el reporte.
                    </div>

                </div>

                <hr>

                <!-- FORMATO -->
                <div class="mb-4">

                    <label class="form-label fw-semibold">
                        Formato de salida
                    </label>

                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-excel-fill text-success fs-4"></i>

                        <div>
                            <div class="fw-semibold">Microsoft Excel (.xlsx)</div>
                            <small class="text-muted">
                                Reporte detallado de actas y riesgos vinculados.
                            </small>
                        </div>
                    </div>

                </div>

                <!-- BOTONES -->
                <div class="d-flex flex-wrap gap-2">

                    <button
                        type="submit"
                        id="btnGenerarReporte"
                        class="btn btn-success px-4"
                    >
                        <i class="bi bi-file-earmark-excel me-1"></i>
                        Generar Excel
                    </button>

                    <a
                        href="index.php?url=dashboard"
                        class="btn btn-secondary px-4"
                    >
                        <i class="bi bi-x-circle me-1"></i>
                        Cancelar
                    </a>

                </div>

            </form>

        </div>
    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const formulario = document.getElementById("formReporteGeneral");
    const fechaInicio = document.getElementById("fecha_inicio");
    const fechaFin = document.getElementById("fecha_fin");
    const boton = document.getElementById("btnGenerarReporte");

    // La fecha final no puede ser anterior a la inicial
    fechaInicio.addEventListener("change", function () {

        fechaFin.min = this.value;

        if (fechaFin.value && fechaFin.value < this.value) {
            fechaFin.value = "";
        }

    });

    // La fecha inicial no puede superar la final
    fechaFin.addEventListener("change", function () {

        fechaInicio.max = this.value;

    });

    formulario.addEventListener("submit", function (e) {

        if (!fechaInicio.value || !fechaFin.value) {

            e.preventDefault();

            alert("Debe seleccionar la fecha inicial y la fecha final.");

            return;
        }

        if (fechaInicio.value > fechaFin.value) {

            e.preventDefault();

            alert("La fecha inicial no puede ser posterior a la fecha final.");

            return;
        }

        boton.disabled = true;

        boton.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>' +
            'Generando reporte...';

    });

});
</script>

<?php require __DIR__ . "/../layout/footer.php"; ?>