<?php
require __DIR__ . "/../layout/header.php";

$esc = function ($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
};

$idAgenciaFiltro = (int)($idAgenciaFiltro ?? 0);
$buscarFiltro = $buscarFiltro ?? "";
$pageFiltro = (int)($pageFiltro ?? 1);
?>

<div class="container mt-4 mb-5">

    <!-- ENCABEZADO -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">

        <div>
            <h3 class="mb-1">
                <i class="bi bi-pencil-square text-warning me-2"></i>
                Editar información del acta
            </h3>

            <p class="text-muted mb-0">
                Modifique los datos del caso seleccionado.
            </p>
        </div>

        <span class="badge bg-success fs-6 mt-2">
            <i class="bi bi-geo-alt-fill me-1"></i>
            <?= $esc($_SESSION["zona_activa"]["nombre"] ?? "") ?>
        </span>

    </div>

    <!-- INFORMACIÓN DEL REGISTRO -->
    <div class="card shadow-sm mb-3">

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-4">
                    <label class="form-label text-muted small">Agencia</label>
                    <div class="fw-semibold">
                        <?= $esc($registro["nombre_agencia"]) ?>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label text-muted small">Cadena</label>
                    <div class="fw-semibold">
                        <?= $esc($registro["cadena"]) ?>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label text-muted small">ID del registro</label>
                    <div class="fw-semibold">
                        <?= (int)$registro["id_detalle"] ?>
                    </div>
                </div>

            </div>

        </div>

    </div>

    <!-- FORMULARIO -->
    <div class="card shadow-sm">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0">
                <i class="bi bi-card-list me-2 text-primary"></i>
                Datos que se modificarán
            </h5>
        </div>

        <div class="card-body">

            <form
                method="POST"
                action="index.php?url=mantenimiento-actas/actualizar"
                id="formEditarActa"
            >

                <input
                    type="hidden"
                    name="id_detalle"
                    value="<?= (int)$registro["id_detalle"] ?>"
                >

                <!-- CONSERVAR FILTROS Y PAGINACIÓN -->
                <input type="hidden"
                       name="id_agencia_filtro"
                       value="<?= $idAgenciaFiltro ?>">

                <input type="hidden"
                       name="buscar_filtro"
                       value="<?= $esc($buscarFiltro) ?>">

                <input type="hidden"
                       name="page_filtro"
                       value="<?= $pageFiltro ?>">

                <div class="row g-3">

                    <!-- 1. DNI -->
                    <div class="col-md-4">

                        <label for="dni" class="form-label fw-semibold">
                            DNI <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="dni"
                            name="dni"
                            maxlength="15"
                            minlength="8"
                            pattern="[0-9]{8,15}"
                            inputmode="numeric"
                            value="<?= $esc($registro["dni"]) ?>"
                            required
                        >

                        <div class="form-text">
                            Entre 8 y 15 dígitos.
                        </div>

                    </div>

                    <!-- 2. NOMBRES -->
                    <div class="col-md-8">

                        <label for="nombres" class="form-label fw-semibold">
                            Nombres del cliente <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="nombres"
                            name="nombres"
                            maxlength="150"
                            value="<?= $esc($registro["nombres"]) ?>"
                            required
                        >

                    </div>

                    <!-- 3. FECHA -->
                    <div class="col-md-4">

                        <label for="fecha" class="form-label fw-semibold">
                            Fecha del comité <span class="text-danger">*</span>
                        </label>

                        <input
                            type="date"
                            class="form-control"
                            id="fecha"
                            name="fecha"
                            value="<?= $esc($registro["fecha"]) ?>"
                            required
                        >

                        <div class="form-text text-warning">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            Se actualizará la fecha de todo el comité.
                        </div>

                    </div>

                    <!-- 4. MONTO -->
                    <div class="col-md-4">

                        <label for="monto" class="form-label fw-semibold">
                            Monto (S/) <span class="text-danger">*</span>
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            id="monto"
                            name="monto"
                            min="0"
                            max="9999999999.99"
                            step="0.01"
                            value="<?= $esc(number_format((float)$registro["monto"], 2, ".", "")) ?>"
                            required
                        >

                    </div>


                    <!-- 5. OBSERVACIONES -->
                    <div class="col-12">

                        <label for="observaciones" class="form-label fw-semibold">
                            Detalle
                        </label>

                        <textarea
                            class="form-control"
                            id="observaciones"
                            name="observaciones"
                            rows="5"
                            placeholder="Ingrese las observaciones del caso..."
                        ><?= $esc($registro["observaciones"]) ?></textarea>

                        <div class="form-text">
                            Puede corregir el texto, tildes, ñ y otros caracteres.
                        </div>

                    </div>
                    <!-- 6. CORRELATIVO -->
                    <div class="col-md-4">

                        <label for="correlativo" class="form-label fw-semibold">
                            N° de Acta <span class="text-danger">*</span>
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            id="correlativo"
                            name="correlativo"
                            min="1"
                            step="1"
                            value="<?= (int)$registro["correlativo"] ?>"
                            required
                        >

                    </div>

                </div>

                <hr class="my-4">

                <!-- BOTONES -->
                <div class="d-flex flex-wrap justify-content-end gap-2">

                    <a
                        href="index.php?<?= $esc(http_build_query([
                            "url" => "mantenimiento-actas",
                            "agencia" => $idAgenciaFiltro,
                            "buscar" => $buscarFiltro,
                            "page" => $pageFiltro
                        ])) ?>"
                        class="btn btn-secondary px-4"
                    >
                        <i class="bi bi-x-circle me-1"></i>
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="btn btn-success px-4"
                        id="btnGuardarActa"
                    >
                        <i class="bi bi-save me-1"></i>
                        Guardar cambios
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>
<style>
/* Ventana de confirmación SISCOMITÉ */
.alerta-siscomite {
    border-radius: 16px !important;
    padding: 28px !important;
    font-family: inherit;
}

.titulo-alerta-siscomite {
    color: #183b35 !important;
    font-size: 23px !important;
    font-weight: 700 !important;
}

.alerta-siscomite .swal2-html-container {
    margin-top: 15px !important;
}

.alerta-siscomite .swal2-icon {
    margin-top: 5px !important;
}

.alerta-siscomite .swal2-actions {
    gap: 10px;
}

.alerta-siscomite .swal2-confirm,
.alerta-siscomite .swal2-cancel {
    border-radius: 8px !important;
    padding: 11px 20px !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    box-shadow: none !important;
}

.alerta-siscomite .swal2-confirm:focus,
.alerta-siscomite .swal2-cancel:focus {
    box-shadow: none !important;
}
</style>
<script>

document.addEventListener("DOMContentLoaded", () => {

    const formulario = document.getElementById("formEditarActa");
    const boton = document.getElementById("btnGuardarActa");

    formulario.addEventListener("submit", async (e) => {

        e.preventDefault();

        if (!formulario.checkValidity()) {
            formulario.reportValidity();
            return;
        }

        const confirmar = await Swal.fire({
            title: "¿Confirmar actualización?",
            html: `
                <div style="font-size:14px; color:#555; line-height:1.7;">
                    Está a punto de guardar los cambios del acta seleccionada.
                    <br><br>
                    <div style="
                        background:#fff8e1;
                        border-left:4px solid #f0ad00;
                        padding:12px;
                        text-align:left;
                        border-radius:5px;
                        color:#795600;
                    ">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <strong>Importante:</strong>
                        modificar la fecha afectará a todos los casos
                        pertenecientes al mismo comité.
                    </div>
                </div>
            `,
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: '<i class="bi bi-check-circle me-1"></i> Sí, guardar cambios',
            cancelButtonText: '<i class="bi bi-x-circle me-1"></i> Cancelar',
            confirmButtonColor: "#08785F",
            cancelButtonColor: "#6c757d",
            reverseButtons: true,
            focusCancel: true,
            buttonsStyling: true,
            customClass: {
                popup: "alerta-siscomite",
                title: "titulo-alerta-siscomite",
                confirmButton: "btn-alerta-confirmar",
                cancelButton: "btn-alerta-cancelar"
            }
        });

        if (!confirmar.isConfirmed) {
            return;
        }

        boton.disabled = true;

        boton.innerHTML = `
            <span class="spinner-border spinner-border-sm me-2"></span>
            Guardando...
        `;

        formulario.submit();
    });

});
</script>

<?php require __DIR__ . "/../layout/footer.php"; ?>
