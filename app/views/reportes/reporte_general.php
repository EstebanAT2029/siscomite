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

                    <small class="text-muted d-block mt-2">
                        La zona activa siempre estará incluida en el reporte.
                    </small>

                    <?php if (!empty($zonasDisponibles)): ?>

                        <div class="mt-3 p-3 border rounded-3 bg-light">

                            <div class="fw-semibold mb-2">
                                <i class="bi bi-diagram-3 text-primary me-2"></i>
                                Incluir otras zonas disponibles
                            </div>

                            <small class="text-muted d-block mb-3">
                                Seleccione las zonas adicionales que desea incorporar al Excel.
                                La zona activa se incluirá automáticamente.
                            </small>

                            <div class="row g-2">

                                <?php foreach ($zonasDisponibles as $zona): ?>

                                    <div class="col-md-4 col-sm-6">

                                        <div class="form-check">

                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                name="zonas[]"
                                                id="zona_<?= (int)$zona['id'] ?>"
                                                value="<?= (int)$zona['id'] ?>"
                                            >

                                            <label
                                                class="form-check-label"
                                                for="zona_<?= (int)$zona['id'] ?>"
                                            >
                                                <?= htmlspecialchars(
                                                    $zona['nombre'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </label>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    <?php else: ?>

                        <div class="alert alert-light border mt-3 mb-0 py-2">
                            <i class="bi bi-info-circle text-primary me-2"></i>
                            No tiene otras zonas activas asignadas.
                        </div>

                    <?php endif; ?>


                </div>

                <hr>
                <!-- PERIODO Y ACCIONES -->
                <div class="mb-3">

                    <h5 class="fw-semibold mb-3">
                        <i class="bi bi-calendar-range me-2 text-primary"></i>
                        Periodo del reporte
                    </h5>

                    <div class="row g-3 align-items-end">

                        <!-- FECHA INICIO -->
                        <div class="col-lg-4 col-md-5">
                            <label for="fecha_inicio" class="form-label fw-semibold">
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

                        <!-- FECHA FIN -->
                        <div class="col-lg-4 col-md-5">
                            <label for="fecha_fin" class="form-label fw-semibold">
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

                        <!-- BOTONES A LA DERECHA -->
                        <div class="col-lg-4 col-md-12">
                            <div class="d-flex gap-2">

                                <button
                                    type="submit"
                                    id="btnGenerarReporte"
                                    class="btn btn-success flex-fill"
                                >
                                    <i class="bi bi-file-earmark-excel me-1"></i>
                                    Generar Excel
                                </button>

                                <a
                                    href="index.php?url=dashboard"
                                    class="btn btn-secondary flex-fill"
                                >
                                    <i class="bi bi-x-circle me-1"></i>
                                    Cancelar
                                </a>

                            </div>
                        </div>

                    </div>

                    <small class="text-muted d-block mt-2">
                        <i class="bi bi-info-circle me-1"></i>
                        Seleccione obligatoriamente ambas fechas para generar el reporte.
                    </small>

                    <div class="mt-3">
                        <span class="text-muted small">
                            <i class="bi bi-file-earmark-excel text-success me-1"></i>
                            Formato de salida: Microsoft Excel (.xlsx)
                        </span>
                    </div>

                </div>

                <hr>
            </form>

        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>

document.addEventListener("DOMContentLoaded", function () {

    const formulario = document.getElementById("formReporteGeneral");
    const fechaInicio = document.getElementById("fecha_inicio");
    const fechaFin = document.getElementById("fecha_fin");
    const boton = document.getElementById("btnGenerarReporte");

    const textoOriginal = boton.innerHTML;

    // Validación de fechas
    fechaInicio.addEventListener("change", function () {

        fechaFin.min = this.value;

        if (fechaFin.value && fechaFin.value < this.value) {
            fechaFin.value = "";

            Swal.fire({
                icon: "warning",
                title: "Validación",
                text: "La fecha final no puede ser anterior a la fecha inicial.",
                confirmButtonText: "Entendido"
            });
        }
    });

    fechaFin.addEventListener("change", function () {

        fechaInicio.max = this.value;

        if (fechaInicio.value && fechaInicio.value > this.value) {
            fechaInicio.value = "";

            Swal.fire({
                icon: "warning",
                title: "Validación",
                text: "La fecha inicial no puede ser posterior a la fecha final.",
                confirmButtonText: "Entendido"
            });
        }
    });

    // Generación del Excel sin abandonar la página
    formulario.addEventListener("submit", async function (e) {

        e.preventDefault();

        if (!fechaInicio.value || !fechaFin.value) {

            Swal.fire({
                icon: "warning",
                title: "Validación",
                text: "Debe ingresar la fecha de inicio y la fecha de fin.",
                confirmButtonText: "Entendido"
            });

            return;
        }

        if (fechaInicio.value > fechaFin.value) {

            Swal.fire({
                icon: "warning",
                title: "Validación",
                text: "La fecha inicial no puede ser posterior a la fecha final.",
                confirmButtonText: "Entendido"
            });

            return;
        }

        boton.disabled = true;

        boton.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>' +
            'Generando reporte...';

        try {

            const respuesta = await fetch(formulario.action, {
                method: "POST",
                body: new FormData(formulario),
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                }
            });
                            
            const contentType =
                respuesta.headers.get("content-type") || "";

            // Respuesta JSON: sin registros o error
            if (contentType.includes("application/json")) {

                const resultado = await respuesta.json();

                if (!respuesta.ok || !resultado.success) {

                    Swal.fire({
                        icon: resultado.icon || "info",
                        title: resultado.title || "Reporte no disponible",
                        text: resultado.message ||
                            "No fue posible generar el reporte.",
                        confirmButtonText: "Entendido",
                        confirmButtonColor: "#198754"
                    });

                    return;
                }
            }

            if (!respuesta.ok) {
                throw new Error("No se pudo generar el archivo Excel.");
            }
            
            if (
                !contentType.includes(
                    "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                )
            ) {
                const texto = await respuesta.text();

                console.error("Respuesta inesperada del servidor:", texto);

                throw new Error(
                    "El servidor no devolvió un archivo Excel válido. Revise la consola."
                );
            }              
            // Respuesta correcta: archivo Excel
            const blob = await respuesta.blob();

            const url = window.URL.createObjectURL(blob);

            const enlace = document.createElement("a");

            enlace.href = url;

            const disposicion =
                respuesta.headers.get("content-disposition") || "";

            const coincidencia = disposicion.match(
                /filename="?([^";]+)"?/i
            );

            enlace.download = coincidencia
                ? coincidencia[1]
                : "Reporte_General_Comite.xlsx";

            document.body.appendChild(enlace);

            enlace.click();

            enlace.remove();

            window.URL.revokeObjectURL(url);

            Swal.fire({
                icon: "success",
                title: "Reporte generado",
                text: "El archivo Excel se descargó correctamente.",
                timer: 2200,
                showConfirmButton: false
            });

        } catch (error) {

            console.error("Error al generar reporte:", error);

            Swal.fire({
                icon: "error",
                title: "Error al generar el reporte",
                text: "Ocurrió un problema al procesar el archivo. Intente nuevamente.",
                confirmButtonText: "Entendido"
            });

        } finally {

            // Restaurar siempre el botón
            boton.disabled = false;
            boton.innerHTML = textoOriginal;

        }

    });

});
</script>

<?php require __DIR__ . "/../layout/footer.php"; ?>