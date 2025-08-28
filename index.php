<?php
// public/plantilla.php

// =================================================================================================
// SECCIÓN PHP: AUTENTICACIÓN Y CONFIGURACIÓN DE SESIÓN
// =================================================================================================
session_start();

// Verifica si el usuario está autenticado. Si no lo está, redirige a la página de login.
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Asegúrate de que esta ruta es correcta
    exit;
}

// =================================================================================================
// SECCIÓN PHP: DATOS DE CONEXIÓN A LA BASE DE DATOS (Solo si se necesita para datos dinámicos fuera de la sesión)
// Por ahora, se incluyen como referencia. Si tu plantilla no necesita acceso a la DB
// directamente en este archivo, puedes omitir esta parte o mantenerla comentada.
// =================================================================================================
// NOTA: Si ya incluyes 'init.php' al inicio de tus páginas, la conexión y sesión ya estarán manejadas.
// Si esta plantilla es un archivo base que incluye 'init.php', este bloque puede ser redundante.
// Para este ejemplo, asumo que init.php ya se incluyó en la página que usa esta plantilla.

// Si no se ha incluido init.php, podrías necesitar esto:
// require_once 'includes/init.php'; // Asegúrate de la ruta correcta

// =================================================================================================
// FIN SECCIÓN PHP
// =================================================================================================
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Título de la Página - SeniorApp</title>
    <!-- Bootstrap CSS -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Estilos personalizados -->
    <link href="css/style.css" rel="stylesheet">
</head>
<body class="bg-dark text-white">

    <div id="wrapper" class="d-flex">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; // Incluye la barra lateral modularizada ?>

        <!-- Page Content -->
        <div id="page-content-wrapper" class="flex-grow-1">
            <!-- Navbar modularizado -->
            <?php include 'includes/navbar.php'; // Incluye el navbar modularizado ?>

            <div class="container-fluid py-4">
                <!-- ================================================================================================= -->
                <!-- INICIO DEL CONTENIDO ESPECÍFICO DE CADA PÁGINA -->
                <!-- ================================================================================================= -->

                <h1>Título de la Página</h1>
                <p>Este es el área de contenido principal.</p>
                <p>Aquí puedes añadir todos los elementos de tu página.</p>

                <!-- Ejemplo de tarjeta de contenido -->
                <div class="card bg-dark text-white shadow-sm mt-4">
                    <div class="card-header">
                        Contenido de Ejemplo
                    </div>
                    <div class="card-body">
                        <p>Esta es una tarjeta de ejemplo dentro del contenedor principal.</p>
                        <button class="btn btn-primary">Botón de Ejemplo</button>
                    </div>
                </div>

                <!-- ================================================================================================= -->
                <!-- FIN DEL CONTENIDO ESPECÍFICO DE CADA PÁGINA -->
                <!-- ================================================================================================= -->
            </div>
        </div>
    </div>

    <!-- Scripts de Bootstrap y tu main.js -->
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
    <!-- Si usas Chart.js u otras librerías, inclúyelas aquí si son comunes a todas las páginas
         o en las páginas individuales si solo se usan allí. -->
    <!-- <script src="js/chart.umd.js"></script> -->
</body>
</html>
