<?php
require_once __DIR__ . '/auth.php';

// AVISOS: al entrar al inicio se revisan stock bajo y cajas abiertas hace mucho
require_once __DIR__ . '/notificaciones.php';
if ($hay_tabla_avisos) {
    revisarStockBajo($conex);
    revisarCajaAbierta($conex);
    $auth_avisos = mysqli_query($conex, "SELECT COUNT(*) AS cant FROM notificacion WHERE destino_perfil = '$auth_rol' AND leida = 0");
    $avisos_sin_leer = mysqli_fetch_assoc($auth_avisos)['cant'];
}
?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Inicio - Panadería M</title>
    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        .dashboard-card {
            background: #FFFFFF;
            border: 1px solid var(--bakery-border);
            border-radius: 14px;
            padding: 22px;
            text-align: center;
            box-shadow: var(--bakery-shadow-sm);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--bakery-shadow);
            border-color: var(--bakery-primary);
        }
        .dashboard-card h3 {
            margin: 12px 0 8px 0;
            font-size: 1.15rem;
        }
        .dashboard-card p {
            font-size: 0.88rem;
            color: var(--bakery-text-muted);
            margin-bottom: 15px;
        }
        .icon-badge {
            font-size: 2.2rem;
            background: #FFF8EE;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>

    <?php include("menu.php"); ?>

    <div class="container" style="max-width: 1000px; text-align: center;">
        <div style="margin-bottom: 10px;">
            <span style="font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; color: var(--bakery-primary); font-weight: 600;">Panel Control Principal</span>
            <h2>Bienvenido, <?php echo htmlspecialchars($_SESSION['username']); ?></h2>
            <p style="color: var(--bakery-text-muted); font-size: 0.95rem;">Selecciona un módulo para gestionar tu panadería artesanal</p>
        </div>

        <div class="dashboard-grid">
            <?php if (puedo('ventas')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8a3 3 0 0 1 6 0"/></svg></div>
                <h3>Ventas</h3>
                <p>Registrar ventas y consultar historial</p>
                <a class="button" href="ventas_panel.php">Ver Ventas</a>
            </div>
            <?php } ?>

            <?php if (puedo('caja')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg fill="#B85C28" version="1.1" id="Layer_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 512 512" xml:space="preserve" stroke="#B85C28" stroke-width="7" color="rgb(184, 92, 40)"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"><!-- Uploaded to: SVG Repo, www.svgrepo.com, Generator: SVG Repo Mixer Tools --> <g> <g> <path d="M492,412H20c-11.028,0-20,8.972-20,20v60c0,11.028,8.972,20,20,20h472c11.028,0,20-8.972,20-20v-60 C512,420.972,503.028,412,492,412z M504,492c0,6.616-5.384,12-12,12H20c-6.616,0-12-5.384-12-12v-60c0-6.616,5.384-12,12-12h472 c6.616,0,12,5.384,12,12V492z"></path> </g> </g> <g> <g> <path d="M511.62,428.364l-29.244-181c-0.312-1.94-1.984-3.364-3.948-3.364H30.492c-1.992,0-3.68,1.464-3.96,3.44L1.376,424.104 c-0.312,2.188,1.212,4.212,3.396,4.524c2.18,0.336,4.212-1.212,4.524-3.4L33.964,252h441.06l28.7,177.636 c0.32,1.964,2.016,3.364,3.944,3.364c0.212,0,0.424-0.016,0.64-0.052C510.488,432.6,511.972,430.544,511.62,428.364z"></path> </g> </g> <g> <g> <path d="M88,128H46.492C35.776,128,28,136.384,28,147.928V248c0,2.212,1.792,4,4,4s4-1.788,4-4V147.928 C36,142.184,39.284,136,46.492,136H88c2.208,0,4-1.788,4-4C92,129.788,90.208,128,88,128z"></path> </g> </g> <g> <g> <path d="M462.376,128H176c-2.208,0-4,1.788-4,4c0,2.212,1.792,4,4,4h286.376c7.004,0,13.624,5.796,13.624,11.928V248 c0,2.212,1.792,4,4,4s4-1.788,4-4V147.928C484,137.312,473.896,128,462.376,128z"></path> </g> </g> <g> <g> <path d="M176,80H88c-2.208,0-4,1.788-4,4v108c0,2.212,1.792,4,4,4h88c2.208,0,4-1.788,4-4V84C180,81.788,178.208,80,176,80z M172,188H92V88h80V188z"></path> </g> </g> <g> <g> <path d="M428,0H260c-2.208,0-4,1.788-4,4v72c0,2.212,1.792,4,4,4h168c2.208,0,4-1.788,4-4V4C432,1.788,430.208,0,428,0z M424,72 H264V8h160V72z"></path> </g> </g> <g> <g> <path d="M360,72c-2.208,0-4,1.788-4,4v52h-28V76c0-2.212-1.792-4-4-4s-4,1.788-4,4v56c0,2.212,1.792,4,4,4h36c2.208,0,4-1.788,4-4 V76C364,73.788,362.208,72,360,72z"></path> </g> </g> <g> <g> <path d="M460,148h-16c-2.208,0-4,1.788-4,4c0,2.212,1.792,4,4,4h12v68H232v-68h184c2.208,0,4-1.788,4-4c0-2.212-1.792-4-4-4H228 c-2.208,0-4,1.788-4,4v76c0,2.212,1.792,4,4,4h232c2.208,0,4-1.788,4-4v-76C464,149.788,462.208,148,460,148z"></path> </g> </g> <g> <g> <path d="M308,440H204c-11.028,0-20,8.972-20,20v4c0,11.028,8.972,20,20,20h104c11.028,0,20-8.972,20-20v-4 C328,448.972,319.028,440,308,440z M320,464c0,6.616-5.384,12-12,12H204c-6.616,0-12-5.384-12-12v-4c0-6.616,5.384-12,12-12h104 c6.616,0,12,5.384,12,12V464z"></path> </g> </g> <g> <g> <path d="M192,188H72c-2.208,0-4,1.788-4,4c0,2.212,1.792,4,4,4h120c2.208,0,4-1.788,4-4C196,189.788,194.208,188,192,188z"></path> </g> </g> <g> <g> <path d="M192,208H72c-2.208,0-4,1.788-4,4c0,2.212,1.792,4,4,4h120c2.208,0,4-1.788,4-4C196,209.788,194.208,208,192,208z"></path> </g> </g> <g> <g> <path d="M136,104h-28c-2.208,0-4,1.788-4,4s1.792,4,4,4h28c2.208,0,4-1.788,4-4S138.208,104,136,104z"></path> </g> </g> <g> <g> <path d="M136,124h-28c-2.208,0-4,1.788-4,4c0,2.212,1.792,4,4,4h28c2.208,0,4-1.788,4-4S138.208,124,136,124z"></path> </g> </g> <g> <g> <path d="M136,144h-28c-2.208,0-4,1.788-4,4c0,2.212,1.792,4,4,4h28c2.208,0,4-1.788,4-4C140,145.788,138.208,144,136,144z"></path> </g> </g> <g> <g> <path d="M136,164h-28c-2.208,0-4,1.788-4,4c0,2.212,1.792,4,4,4h28c2.208,0,4-1.788,4-4C140,165.788,138.208,164,136,164z"></path> </g> </g> <g> <g> <path d="M156,104h-4c-2.208,0-4,1.788-4,4s1.792,4,4,4h4c2.208,0,4-1.788,4-4S158.208,104,156,104z"></path> </g> </g> <g> <g> <path d="M156,124h-4c-2.208,0-4,1.788-4,4c0,2.212,1.792,4,4,4h4c2.208,0,4-1.788,4-4S158.208,124,156,124z"></path> </g> </g> <g> <g> <path d="M156,144h-4c-2.208,0-4,1.788-4,4c0,2.212,1.792,4,4,4h4c2.208,0,4-1.788,4-4C160,145.788,158.208,144,156,144z"></path> </g> </g> <g> <g> <path d="M156,164h-4c-2.208,0-4,1.788-4,4c0,2.212,1.792,4,4,4h4c2.208,0,4-1.788,4-4C160,165.788,158.208,164,156,164z"></path> </g> </g> <g> <g> <path d="M412,16h-8c-2.208,0-4,1.788-4,4s1.792,4,4,4h4v32H276V24h100c2.208,0,4-1.788,4-4s-1.792-4-4-4H272c-2.208,0-4,1.788-4,4 v40c0,2.212,1.792,4,4,4h140c2.208,0,4-1.788,4-4V20C416,17.788,414.208,16,412,16z"></path> </g> </g> <g> <g> <path d="M276,280h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C280,281.788,278.208,280,276,280z M272,300h-12v-12h12V300z"></path> </g> </g> <g> <g> <path d="M316,280h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C320,281.788,318.208,280,316,280z M312,300h-12v-12h12V300z"></path> </g> </g> <g> <g> <path d="M356,280h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C360,281.788,358.208,280,356,280z M352,300h-12v-12h12V300z"></path> </g> </g> <g> <g> <path d="M396,280h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C400,281.788,398.208,280,396,280z M392,300h-12v-12h12V300z"></path> </g> </g> <g> <g> <path d="M436,280h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C440,281.788,438.208,280,436,280z M432,300h-12v-12h12V300z"></path> </g> </g> <g> <g> <path d="M276,320h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C280,321.788,278.208,320,276,320z M272,340h-12v-12h12V340z"></path> </g> </g> <g> <g> <path d="M316,320h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C320,321.788,318.208,320,316,320z M312,340h-12v-12h12V340z"></path> </g> </g> <g> <g> <path d="M356,320h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C360,321.788,358.208,320,356,320z M352,340h-12v-12h12V340z"></path> </g> </g> <g> <g> <path d="M396,320h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C400,321.788,398.208,320,396,320z M392,340h-12v-12h12V340z"></path> </g> </g> <g> <g> <path d="M436,320h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C440,321.788,438.208,320,436,320z M432,340h-12v-12h12V340z"></path> </g> </g> <g> <g> <path d="M276,360h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C280,361.788,278.208,360,276,360z M272,380h-12v-12h12V380z"></path> </g> </g> <g> <g> <path d="M316,360h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C320,361.788,318.208,360,316,360z M312,380h-12v-12h12V380z"></path> </g> </g> <g> <g> <path d="M356,360h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C360,361.788,358.208,360,356,360z M352,380h-12v-12h12V380z"></path> </g> </g> <g> <g> <path d="M396,360h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C400,361.788,398.208,360,396,360z M392,380h-12v-12h12V380z"></path> </g> </g> <g> <g> <path d="M436,360h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C440,361.788,438.208,360,436,360z M432,380h-12v-12h12V380z"></path> </g> </g> <g> <g> <path d="M236,280h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C240,281.788,238.208,280,236,280z M232,300h-12v-12h12V300z"></path> </g> </g> <g> <g> <path d="M236,320h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C240,321.788,238.208,320,236,320z M232,340h-12v-12h12V340z"></path> </g> </g> <g> <g> <path d="M236,360h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C240,361.788,238.208,360,236,360z M232,380h-12v-12h12V380z"></path> </g> </g> <g> <g> <path d="M132,280h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C136,281.788,134.208,280,132,280z M128,300h-12v-12h12V300z"></path> </g> </g> <g> <g> <path d="M172,280h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C176,281.788,174.208,280,172,280z M168,300h-12v-12h12V300z"></path> </g> </g> <g> <g> <path d="M132,320h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C136,321.788,134.208,320,132,320z M128,340h-12v-12h12V340z"></path> </g> </g> <g> <g> <path d="M172,320h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C176,321.788,174.208,320,172,320z M168,340h-12v-12h12V340z"></path> </g> </g> <g> <g> <path d="M132,360h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C136,361.788,134.208,360,132,360z M128,380h-12v-12h12V380z"></path> </g> </g> <g> <g> <path d="M172,360h-20c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C176,361.788,174.208,360,172,360z M168,380h-12v-12h12V380z"></path> </g> </g> <g> <g> <path d="M92,280H72c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C96,281.788,94.208,280,92,280z M88,300H76v-12h12V300z"></path> </g> </g> <g> <g> <path d="M92,320H72c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C96,321.788,94.208,320,92,320z M88,340H76v-12h12V340z"></path> </g> </g> <g> <g> <path d="M92,360H72c-2.208,0-4,1.788-4,4v20c0,2.212,1.792,4,4,4h20c2.208,0,4-1.788,4-4v-20C96,361.788,94.208,360,92,360z M88,380H76v-12h12V380z"></path> </g> </g> </g></svg></div>
                <h3>Caja</h3>
                <p>Control de ingresos, egresos y movimientos de caja</p>
                <a class="button" href="turno_caja_panel.php">Ver Caja</a>
            </div>
            <?php } ?>

            <?php if (puedo('clientes')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M16 20v-1a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v1"/><circle cx="10" cy="8" r="3"/><path d="M20 20v-1a4 4 0 0 0-3-4"/></svg></div>
                <h3>Clientes</h3>
                <p>Base de datos de clientes y contactos</p>
                <a class="button" href="clientes_panel.php">Ver Clientes</a>
            </div>
            <?php } ?>

            <?php if (puedo('productos')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M4 10c0-2 1.8-3.5 4-3.5S12 8 12 10v9H4z"/><path d="M12 10c0-2 1.8-3.5 4-3.5S20 8 20 10v9h-8z"/></svg></div>
                <h3>Productos</h3>
                <p>Gestión del catálogo de productos y precios</p>
                <a class="button" href="productos_panel.php">Ver Productos</a>
            </div>
            <?php } ?>

            <?php if (puedo('inventario')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10"/></svg></div>
                <h3>Inventario</h3>
                <p>Stock y materia prima almacenada</p>
                <a class="button" href="inventario_panel.php">Ver Inventario</a>
            </div>
            <?php } ?>

            <?php if (puedo('proveedores')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 6h11v11H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="19" r="1.5"/><circle cx="18" cy="19" r="1.5"/></svg></div>
                <h3>Proveedores</h3>
                <p>Registro de proveedores y pedidos</p>
                <a class="button" href="proveedores_panel.php">Ver Proveedores</a>
            </div>
            <?php } ?>

            <?php if (puedo('gastos')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M15 8.5c-.7-.6-1.7-1-3-1-1.7 0-3 .8-3 2s1.3 2 3 2 3 .8 3 2-1.3 2-3 2c-1.3 0-2.3-.4-3-1M12 6v12"/></svg></div>
                <h3>Gastos</h3>
                <p>Control de gastos administrativos y categorías</p>
                <a class="button" href="gastos_administrativos_panel.php">Ver Gastos</a>
            </div>
            <?php } ?>

            <?php if (puedo('finanzas')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 21h18M5 21V10m4 11V10m6 11V10m4 11V10M2 10l10-6 10 6z"/></svg></div>
                <h3>Capital</h3>
                <p>Plata que entró y salió del capital total</p>
                <a class="button" href="registros_financieros_panel.php">Ver Capital</a>
            </div>
            <?php } ?>

            <?php if (puedo('empleados')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="14" r="5"/><path d="M7 14H5a3 3 0 1 1 1-5.8A4 4 0 0 1 14 6a3 3 0 1 1 4 4h-1"/></svg></div>
                <h3>Empleados</h3>
                <p>Personal, roles y turnos de trabajo</p>
                <a class="button" href="empleados_panel.php">Ver Empleados</a>
            </div>
            <?php } ?>

            <?php if (puedo('finanzas') || puedo('ventas') || puedo('inventario')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M4 20V10m6 10V4m6 16v-7m4 7H2"/></svg></div>
                <h3>Reportes</h3>
                <p>Resultado por mes, ranking de clientes y stock valorizado</p>
                <a class="button" href="reportes.php">Ver Reportes</a>
            </div>
            <?php } ?>
        </div>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>