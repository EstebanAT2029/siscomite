<?php


ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.cookie_secure', 0); // en local (HTTPS = 1 en prod)
session_start();
require_once __DIR__ . '/../app/core/Auth.php';

// ✅ esto se ejecuta SIEMPRE
Auth::enforceInactivityTimeout(1800);

if (isset($_GET["debug_session"])) {
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
    exit;
}

define('APP_SECURITY', true);   // 🔒 activa la protección

require_once __DIR__ . '/../vendor/autoload.php';

/* ======================================
   AUTOLOAD MVC
====================================== */
spl_autoload_register(function ($class) {
    $base = __DIR__ . "/../app/";

    $folders = [
        "controllers/$class.php",
        "models/$class.php",
        "services/$class.php", 
        "core/$class.php",
        "config/$class.php",
    ];
    
    foreach ($folders as $file) {
        $path = $base . $file;
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

/* ======================================
   MIDDLEWARES DE SESIÓN
====================================== */
function requireLogin()
{
    if (empty($_SESSION["user"])) {
        header("Location: index.php?url=login");
        exit;
    }
}

function requireAdmin()
{
    requireLogin();

    if ($_SESSION["user"]["rol"] !== "admin") {
        http_response_code(403);
        echo "<h1>403 - Acceso Denegado</h1>";
        exit;
    }
}

/* ======================================
   ROUTER
====================================== */
$uri = $_GET["url"] ?? "";
$uri = trim($uri, "/");

/* ======================================
   AUTH
====================================== */
if ($uri === "login")        return (new AuthController())->loginForm();
if ($uri === "login/entrar") return (new AuthController())->login();
if ($uri === "logout")       return (new AuthController())->logout();

/* ======================================
   CAMBIAR ZONA ACTIVA
====================================== */
if ($uri === "zona/cambiar") {
    requireLogin();

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);
        exit("Método no permitido.");
    }

    return (new AuthController())->cambiarZona();
}
/* ======================================
   DASHBOARD
====================================== */
if ($uri === "" || $uri === "dashboard") {
    requireLogin();
    require __DIR__ . "/../app/views/dashboard/dashboard.php";
    exit;
}

/* ======================================
   COMITÉ — STORE
====================================== */
if ($uri === "comite/store") {
    requireLogin();

    // Recibir JSON
    $json = file_get_contents("php://input");
    $data = json_decode($json, true);

    if (!$data) {
        echo json_encode([
            "success" => false,
            "error" => "JSON inválido"
        ]);
        exit;
    }
    $controller = new ComiteStoreController();
    $controller->guardar(); // SIN parámetros
    exit;
}
/* ======================================
   COMITÉ — ACTA PDF / WORD
====================================== */
if ($uri === "comite/acta") {
    requireLogin();
    return (new ComiteActaController())->actaPDF();
}

if ($uri === "comite/actaWord") {
    requireLogin();
    return (new ComiteActaController())->actaWord();
}

/* ======================================
   COMITÉ — MODALIDAD
====================================== */
if ($uri === "modalidad/guardar") {
    requireLogin();
    return (new ComiteModalidadController())->guardar();
}

/* ======================================
   APIS (USANDO ComiteApiController)
====================================== */

if ($uri === "api/agencias") {
    requireLogin();
    return (new ComiteApiController())->agencias();
}

if ($uri === "api/oficiales") {
    requireLogin();
    return (new ComiteApiController())->oficiales();
}

if ($uri === "api/jefes") {
    requireLogin();
    return (new ComiteApiController())->jefes();
}
if ($uri === "api/criterios") {
    requireLogin();
    return (new ComiteApiController())->criterios();
}
if ($uri === "api/criterios-observado") {
    requireLogin();
    return (new ComiteApiController())->criteriosObservado();
}

if ($uri === "api/criterios-denegado") {
    requireLogin();
    return (new ComiteApiController())->criteriosDenegado();
}

/* ======================================
   REPORTES
====================================== */
if ($uri === "reportes") {
    requireLogin();
    return (new ReporteController())->index();
}
if ($uri === "reportes/general") {
    requireLogin();
    return (new ReporteController())->formularioReporteGeneral();
}
if ($uri === "reportes/general-excel") {
    requireLogin();
    return (new ReporteController())->reporteGeneralExcel();
}

if ($uri === "reportes/listar") {
    requireLogin();
    return (new ReporteController())->listar();
}

if ($uri === "reportes/excel") {
    requireLogin();
    return (new ReporteController())->excel();
}

/* ======================================
   OFICIALES DE NEGOCIOS
====================================== */
if ($uri === "oficiales") {
    requireLogin();
    return (new OficialesNegociosController())->index();
}

if ($uri === "oficiales/save") {
    requireLogin();
    return (new OficialesNegociosController())->save();
}

if ($uri === "oficiales/get") {
    requireLogin();
    return (new OficialesNegociosController())->get();
}

if ($uri === "oficiales/update") {
    requireLogin();
    return (new OficialesNegociosController())->update();
}

if ($uri === "oficiales/estado") {
    requireLogin();
    return (new OficialesNegociosController())->estado();
}

/* ============================
   JEFES DE AGENCIA
============================ */
if ($uri === "jefes") {
    requireLogin();
    return (new JefesAgenciaController())->index();
}

if ($uri === "jefes/save") {
    requireLogin();
    return (new JefesAgenciaController())->save();
}

if ($uri === "jefes/delete") { 
    requireLogin();
    return (new JefesAgenciaController())->delete();
}

/* ======================================
   COMITÉ — FORMULARIO
====================================== */
if ($uri === "comite/form") {
    requireLogin();
    return (new ComiteFormController())->showForm();
}

/* ======================================
   RESUMEN DE COMITÉS NUEVO REPORTE DE RESUMEN
====================================== */

if ($uri === "resumen/comites") {
    requireLogin();
    return (new ResumenComiteController())->index();
}

if ($uri === "resumen/comites-data") {
    requireLogin();
    return (new ResumenComiteController())->data();
}

if ($uri === "resumen/comites-excel") {
    requireLogin();
    return (new ResumenComiteController())->exportarExcel();
}

if ($uri === "api/zonas-usuario") {
    requireLogin();
    return (new ResumenComiteController())->zonasUsuario();
}

if ($uri === "api/agencias-zona") {
    requireLogin();
    return (new ResumenComiteController())->agenciasZona();
}

if ($uri === "api/oficiales-zona") {
    requireLogin();
    return (new ResumenComiteController())->oficialesZona();
}
/* ======================================
   MANTENIMIENTO DE ACTAS
====================================== */

if ($uri === "mantenimiento-actas") {
    requireLogin();
    return (new MantenimientoActasController())->index();
}

if ($uri === "mantenimiento-actas/editar") {
    requireLogin();
    return (new MantenimientoActasController())->editar();
}

if ($uri === "mantenimiento-actas/actualizar") {
    requireLogin();
    return (new MantenimientoActasController())->actualizar();
}
if ($uri === "mantenimiento-actas/buscar") {
    requireLogin();
    return (new MantenimientoActasController())->buscarAjax();
}
/* ======================================
   404
====================================== */
http_response_code(404);
echo "<h1>404 - Página No Encontrada</h1>";
echo "Ruta: <b>$uri</b>";