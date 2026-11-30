<?php
require __DIR__ . "/../layout/header.php";

function h($valor)
{
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

$idAgenciaActual = (int)($_GET["agencia"] ?? 0);
$buscarActual = trim($_GET["buscar"] ?? "");
?>

<div class="container-fluid mt-4 px-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h3 class="mb-1">Mantenimiento de Actas</h3>
            <p class="text-muted mb-0">
                Buscar, consultar y modificar los datos de las actas registradas.
            </p>
        </div>

        <span class="badge bg-success fs-6 mt-2">
            <i class="bi bi-geo-alt-fill me-1"></i>
            <?= h($nombreZona) ?>
        </span>
    </div>

    <!-- MENSAJES -->
    <?php if (!empty($mensaje)): ?>
        <div class="alert alert-<?= h($tipoMensaje) ?> alert-dismissible fade show"
             role="alert">
            <?= h($mensaje) ?>
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <!-- FILTROS -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">

            <form method="GET" action="index.php" class="row g-3 align-items-end" id="formBusquedaActas">

                <input type="hidden" name="url" value="mantenimiento-actas">

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Agencia</label>

                    <select name="agencia" id="filtroAgencia" class="form-select">
                        <option value="0">Todas las agencias</option>

                        <?php foreach ($agencias as $a): ?>
                            <option value="<?= (int)$a["id"] ?>"
                                <?= $idAgenciaActual === (int)$a["id"] ? "selected" : "" ?>>
                                <?= h($a["nombre_agencia"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-5">
                    <label class="form-label fw-semibold">
                        Buscar por DNI, cliente, cadena o correlativo
                    </label>

                    <input
                        type="text"
                        name="buscar"
                        id="buscarActas"
                        class="form-control"
                        value="<?= h($buscarActual) ?>"
                        placeholder="Ingrese DNI, nombres, cadena o correlativo..." autocomplete="off"
                    >
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-search me-1"></i> Buscar
                    </button>

                    <a href="index.php?url=mantenimiento-actas"
                       class="btn btn-secondary">
                        <i class="bi bi-x-circle me-1"></i> Limpiar
                    </a>
                </div>

            </form>
        </div>
    </div>

    <!-- TABLA -->
    <div class="card shadow-sm">
        <div class="card-body">

            <div class="tabla-actas-contenedor">

                <table class="table table-bordered tabla-actas">

                    <thead class="table-dark">
                        <tr>
                            <th>DNI</th>
                            <th>Nombres del cliente</th>
                            <th>Fecha</th>
                            <th>Monto</th>
                            <th style="min-width: 230px;">Detalle</th>
                            <th>N° Acta</th>
                            <th>Agencia</th>
                            <th>Cadena</th>
                            <th>Resolución</th>
                            <th>Oficial Riesgos</th>
                            <th>AdN Proponente</th>
                            <th class="text-center" style="min-width: 125px;">Acciones</th>
                        </tr>
                    </thead>

                    <tbody id="tablaActasBody">

                    <?php if (empty($resultados)): ?>

                        <tr>
                            <td colspan="12" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                No se encontraron actas para los filtros seleccionados.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($resultados as $r): ?>

                            <?php
                                $obs = trim((string)($r["observaciones"] ?? ""));
                                $preview = mb_substr($obs, 0, 35, "UTF-8");
                                $hayMas = mb_strlen($obs, "UTF-8") > 35;

                                $tituloCaso =
                                    "Cadena " . ($r["cadena"] ?? "") .
                                    " | DNI " . ($r["dni"] ?? "") .
                                    " | " . ($r["cliente"] ?? "");

                                $urlEditar = [
                                    "url" => "mantenimiento-actas/editar",
                                    "id" => (int)$r["id_detalle"],
                                    "agencia" => $idAgenciaActual,
                                    "buscar" => $buscarActual,
                                    "page" => $page
                                ];

                                $urlPDF = "index.php?url=comite/acta"
                                    . "&id=" . (int)$r["id_comite"]
                                    . "&id_detalle=" . (int)$r["id_detalle"];
                            ?>

                            <tr>

                                <!-- DNI -->
                                <td><?= h($r["dni"]) ?></td>

                                <!-- NOMBRES -->
                                <td><?= h($r["cliente"]) ?></td>

                                <!-- FECHA -->
                                <td>
                                    <?= !empty($r["fecha"])
                                        ? date("d/m/Y", strtotime($r["fecha"]))
                                        : "—" ?>
                                </td>

                                <!-- MONTO -->
                                <td class="text-end">
                                    <?= number_format((float)$r["monto"], 2, ".", ",") ?>
                                </td>

                                <!-- OBSERVACIONES -->
                                <td class="text-wrap">

                                    <?php if ($obs === ""): ?>

                                        <span class="text-muted">—</span>

                                    <?php else: ?>

                                        <?= h($preview) ?><?= $hayMas ? "..." : "" ?>

                                        <?php if ($hayMas): ?>

                                            <button
                                                type="button"
                                                class="btn btn-link btn-sm p-0 ms-1 ver-mas"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalObservaciones"
                                                data-obs="<?= h($obs) ?>"
                                                data-titulo="<?= h($tituloCaso) ?>">
                                                Ver más
                                                <i class="bi bi-box-arrow-up-right"></i>
                                            </button>

                                        <?php endif; ?>

                                    <?php endif; ?>

                                </td>

                                <!-- CORRELATIVO -->
                                <td><?= h($r["correlativo"]) ?></td>

                                <!-- AGENCIA -->
                                <td><?= h($r["nombre_agencia"]) ?></td>

                                <!-- CADENA -->
                                <td><?= h($r["cadena"]) ?></td>

                                <!-- RESOLUCIÓN -->
                                <td><?= h($r["resolucion"]) ?></td>

                                <!-- OFICIAL RIESGOS -->
                                <td><?= h($r["usuario_registro"]) ?></td>

                                <!-- OFICIAL PROPONENTE -->
                                <td><?= h($r["oficial_proponente"]) ?></td>

                                <!-- ACCIONES -->
                                <td class="text-center">

                                    <div class="d-flex justify-content-center gap-1">

                                        <a
                                            href="index.php?<?= h(http_build_query($urlEditar)) ?>"
                                            class="btn btn-sm btn-warning"
                                            title="Editar registro">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <a
                                            href="<?= h($urlPDF) ?>"
                                            target="_blank"
                                            class="btn btn-sm btn-primary"
                                            title="Ver PDF">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                            PDF
                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

            <!-- PAGINACIÓN -->
            <div id="paginacionActas" class="mt-3"></div>

        </div>
    </div>

</div>

<!-- MODAL OBSERVACIONES -->
<div class="modal fade" id="modalObservaciones" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered">

        <div class="modal-content rounded-4 shadow">

            <div class="modal-header">

                <div>
                    <h5 class="modal-title" id="modalObsTitle">
                        Observaciones
                    </h5>

                    <div class="small text-muted" id="modalObsSubTitle"></div>
                </div>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Cerrar">
                </button>

            </div>

            <div class="modal-body">

                <div class="p-3 bg-light rounded-3"
                     style="max-height:55vh; overflow:auto; white-space:pre-wrap; line-height:1.45;">

                    <span id="modalObsText"></span>

                </div>

            </div>

            <div class="modal-footer">

                <button type="button"
                        class="btn btn-outline-secondary"
                        data-bs-dismiss="modal">
                    Cerrar
                </button>

            </div>

        </div>

    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", () => {

    const formulario = document.getElementById("formBusquedaActas");
    const inputBuscar = document.getElementById("buscarActas");
    const filtroAgencia = document.getElementById("filtroAgencia");
    const tablaBody = document.getElementById("tablaActasBody");
    const paginacion = document.getElementById("paginacionActas");

    const modalTitle = document.getElementById("modalObsTitle");
    const modalSubTitle = document.getElementById("modalObsSubTitle");
    const modalText = document.getElementById("modalObsText");

    let temporizador = null;
    let controladorActual = null;
    let paginaActual = 1;

    const escapar = (valor) => {
        return String(valor ?? "").replace(/[&<>"']/g, caracter => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        })[caracter]);
    };

    const formatoFecha = (fecha) => {
        if (!fecha) return "—";

        const partes = fecha.split("-");
        return partes.length === 3
            ? `${partes[2]}/${partes[1]}/${partes[0]}`
            : escapar(fecha);
    };

    const formatoMonto = (monto) => {
        return Number(monto || 0).toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };

    function mostrarResultados(registros) {

        if (!registros || registros.length === 0) {
            tablaBody.innerHTML = `
                <tr>
                    <td colspan="12" class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                        No se encontraron actas para los filtros seleccionados.
                    </td>
                </tr>
            `;
            return;
        }

        tablaBody.innerHTML = registros.map(r => {

            const observaciones = String(r.observaciones ?? "");
            const preview = observaciones.substring(0, 35);
            const hayMas = observaciones.length > 35;

            const tituloCaso =
                `Cadena ${r.cadena ?? ""} | DNI ${r.dni ?? ""} | ${r.cliente ?? ""}`;

            const parametrosEditar = new URLSearchParams({
                url: "mantenimiento-actas/editar",
                id: r.id_detalle,
                agencia: filtroAgencia.value,
                buscar: inputBuscar.value,
                page: paginaActual
            });

            const urlEditar = `index.php?${parametrosEditar.toString()}`;

            const urlPDF =
                `index.php?url=comite/acta&id=${encodeURIComponent(r.id_comite)}` +
                `&id_detalle=${encodeURIComponent(r.id_detalle)}`;

            return `
                <tr>
                    <td>${escapar(r.dni)}</td>
                    <td>${escapar(r.cliente)}</td>
                    <td>${formatoFecha(r.fecha)}</td>
                    <td class="text-end">${formatoMonto(r.monto)}</td>

                    <td class="text-wrap">
                        ${observaciones
                            ? escapar(preview) + (hayMas ? "..." : "")
                            : '<span class="text-muted">—</span>'}

                        ${hayMas ? `
                            <button
                                type="button"
                                class="btn btn-link btn-sm p-0 ms-1 ver-mas"
                                data-bs-toggle="modal"
                                data-bs-target="#modalObservaciones"
                                data-obs="${escapar(observaciones)}"
                                data-titulo="${escapar(tituloCaso)}">
                                Ver más
                                <i class="bi bi-box-arrow-up-right"></i>
                            </button>
                        ` : ""}
                    </td>

                    <td>${escapar(r.correlativo)}</td>
                    <td>${escapar(r.nombre_agencia)}</td>
                    <td>${escapar(r.cadena)}</td>
                    <td>${escapar(r.resolucion)}</td>
                    <td>${escapar(r.usuario_registro)}</td>
                    <td>${escapar(r.oficial_proponente)}</td>

                    <td class="text-center">
                        <div class="d-flex justify-content-center gap-1">
                            <a href="${urlEditar}"
                               class="btn btn-sm btn-warning"
                               title="Editar registro">
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <a href="${urlPDF}"
                               target="_blank"
                               class="btn btn-sm btn-primary"
                               title="Ver PDF">
                                <i class="bi bi-file-earmark-pdf"></i> PDF
                            </a>
                        </div>
                    </td>
                </tr>
            `;
        }).join("");
    }

    function mostrarPaginacion(data) {

        const totalPages = Number(data.totalPages || 1);
        const page = Number(data.page || 1);
        const total = Number(data.total || 0);

        if (total === 0) {
            paginacion.innerHTML = `
                <div class="text-center text-muted small">
                    Total registros: 0
                </div>
            `;
            return;
        }

        let html = `
            <nav>
                <ul class="pagination justify-content-center">
        `;

        html += `
            <li class="page-item ${page <= 1 ? "disabled" : ""}">
                <button class="page-link" data-page="${page - 1}">
                    Anterior
                </button>
            </li>
        `;

        const inicio = Math.max(1, page - 2);
        const fin = Math.min(totalPages, page + 2);

        for (let p = inicio; p <= fin; p++) {
            html += `
                <li class="page-item ${p === page ? "active" : ""}">
                    <button class="page-link" data-page="${p}">
                        ${p}
                    </button>
                </li>
            `;
        }

        html += `
            <li class="page-item ${page >= totalPages ? "disabled" : ""}">
                <button class="page-link" data-page="${page + 1}">
                    Siguiente
                </button>
            </li>
        `;

        html += `
                </ul>
            </nav>
            <div class="text-center text-muted small">
                Página ${page} de ${totalPages}
                — Total registros: ${total}
            </div>
        `;

        paginacion.innerHTML = html;
    }

    async function buscarActas(pagina = 1) {

        if (controladorActual) {
            controladorActual.abort();
        }

        controladorActual = new AbortController();
        paginaActual = pagina;

        const parametros = new URLSearchParams({
            url: "mantenimiento-actas/buscar",
            agencia: filtroAgencia.value,
            buscar: inputBuscar.value.trim(),
            page: pagina
        });

        tablaBody.innerHTML = `
            <tr>
                <td colspan="12" class="text-center py-4">
                    <span class="spinner-border spinner-border-sm text-primary me-2"></span>
                    Buscando actas...
                </td>
            </tr>
        `;

        try {
            const respuesta = await fetch(
                `index.php?${parametros.toString()}`,
                {
                    method: "GET",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest"
                    },
                    signal: controladorActual.signal
                }
            );

            const data = await respuesta.json();

            if (!respuesta.ok || !data.success) {
                throw new Error(data.message || "No se pudo realizar la búsqueda.");
            }

            paginaActual = Number(data.page || 1);

            mostrarResultados(data.resultados);
            mostrarPaginacion(data);

            // Mantener filtros en la URL sin recargar la página.
            const url = new URL(window.location.href);

            url.searchParams.set("url", "mantenimiento-actas");
            url.searchParams.set("agencia", filtroAgencia.value);
            url.searchParams.set("buscar", inputBuscar.value.trim());
            url.searchParams.set("page", paginaActual);

            window.history.replaceState({}, "", url);

        } catch (error) {

            if (error.name === "AbortError") return;

            tablaBody.innerHTML = `
                <tr>
                    <td colspan="12" class="text-center text-danger py-4">
                        No fue posible cargar los resultados.
                        Intente nuevamente.
                    </td>
                </tr>
            `;

            paginacion.innerHTML = "";
            console.error(error);
        }
    }

    // Búsqueda automática mientras se escribe.
    inputBuscar.addEventListener("input", () => {
        clearTimeout(temporizador);

        temporizador = setTimeout(() => {
            buscarActas(1);
        }, 300);
    });

    // Cambio de agencia: búsqueda inmediata.
    filtroAgencia.addEventListener("change", () => {
        clearTimeout(temporizador);
        buscarActas(1);
    });

    // Evitar que el botón Buscar recargue la página.
    formulario.addEventListener("submit", (e) => {
        e.preventDefault();
        clearTimeout(temporizador);
        buscarActas(1);
    });

    // Paginación dinámica.
    paginacion.addEventListener("click", (e) => {
        const boton = e.target.closest("[data-page]");

        if (!boton || boton.closest(".disabled") || boton.closest(".active")) {
            return;
        }

        const pagina = Number(boton.dataset.page);

        if (pagina > 0) {
            buscarActas(pagina);
        }
    });

    // Modal de observaciones: funciona también con filas dinámicas.
    document.addEventListener("click", (e) => {
        const boton = e.target.closest(".ver-mas");

        if (!boton) return;

        modalTitle.textContent = "Observaciones";
        modalSubTitle.textContent = boton.dataset.titulo || "";
        modalText.textContent = boton.dataset.obs || "";
    });

    // Cargar resultados iniciales.
    buscarActas(1);
});
</script>

<?php require __DIR__ . "/../layout/footer.php"; ?>
