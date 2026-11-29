
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$zonasHeader = [];
$zonaActivaId = (int)($_SESSION["zona_activa"]["id"] ?? 0);

// Obtener zonas autorizadas del usuario
if (!empty($_SESSION["user"]["id"])) {

    $authModel = new AuthModel();

    $zonasHeader = $authModel->getZonasByUsuario(
        (int)$_SESSION["user"]["id"]
    );
}

// Generar token CSRF para cambiar de zona
if (!empty($_SESSION["user"])) {
    if (empty($_SESSION["csrf_zona"])) {
        $_SESSION["csrf_zona"] = bin2hex(random_bytes(32));
    }
}

$title = $title ?? "SisComité";

?>

<!doctype html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= htmlspecialchars($title) ?></title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <!-- CSS global -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">

</head>

<body class="login-bg">

<!-- NAVBAR GLOBAL -->
<nav class="navbar navbar-expand-lg navbar-agro shadow-sm">

    <div class="container">

        <!-- LOGO -->
        <a class="navbar-brand d-flex align-items-center"
           href="index.php?url=dashboard">

            <div class="nav-siscomite-anim">
                <span>S</span><span>I</span><span>S</span>
                <span>C</span><span>O</span><span>M</span>
                <span>I</span><span>T</span><span>É</span>
            </div>

            <span class="fw-semibold ms-2 text-white">
                Sistema de Comité de Créditos
            </span>

        </a>

        <!-- INFORMACIÓN DEL USUARIO -->
        <div class="d-flex align-items-center flex-wrap gap-2">

            <?php if (!empty($_SESSION["user"])): ?>

                <!-- USUARIO -->
                <span class="navbar-user me-2">

                    <i class="bi bi-person-circle me-1"></i>

                    <?= htmlspecialchars(
                        $_SESSION["user"]["nombres"] . ' ' .
                        $_SESSION["user"]["apellidos"]
                    ) ?>

                </span>


                <!-- SELECTOR DE ZONA -->
                <?php if (count($zonasHeader) > 1): ?>

                        <form method="POST"
                            action="index.php?url=zona/cambiar"
                            id="formCambiarZona"
                            class="d-flex align-items-center gap-1">

                            <input type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars($_SESSION["csrf_zona"]) ?>">

                            <select name="zona_id"
                                id="selectorZona"
                                class="form-select selector-zona"
                                required>

                                <?php foreach ($zonasHeader as $zona): ?>

                                    <option
                                        value="<?= (int)$zona["id"] ?>"
                                        <?= ((int)$zona["id"] === $zonaActivaId) ? "selected" : "" ?>>

                                        <?= htmlspecialchars($zona["nombre"]) ?>

                                        <?= ((int)$zona["id"] === $zonaActivaId) ? " (Activa)" : "" ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <noscript>
                                <button type="submit" class="btn btn-warning btn-sm">
                                    Cambiar
                                </button>
                            </noscript>

                        </form>

                <?php elseif (!empty($_SESSION["zona_activa"]["nombre"])): ?>

                    <!-- SI SOLO TIENE UNA ZONA -->
                    <span class="navbar-zona me-2">

                        <i class="bi bi-geo-alt-fill me-1"></i>

                        <?= htmlspecialchars($_SESSION["zona_activa"]["nombre"]) ?>

                    </span>

                <?php endif; ?>


                <!-- CERRAR SESIÓN -->
                <a href="index.php?url=logout"
                   class="btn btn-agro-logout btn-sm">

                    Cerrar Sesión

                </a>

            <?php endif; ?>

        </div>

    </div>

</nav>

<div class="container mt-4">
