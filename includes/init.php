<?php
// includes/init.php

// =================================================================================================
// Archivo de inicialización:
// 1. Inicia la sesión PHP.
// 2. Define las constantes de conexión a la base de datos.
// 3. Establece la conexión a la base de datos.
// 4. Verifica la autenticación del usuario (si es necesario para la página).
// =================================================================================================

// 1. Iniciar la sesión PHP
// Es crucial iniciar la sesión antes de cualquier salida al navegador (HTML, echo, etc.)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 2. Definir las constantes de conexión a la base de datos
// Para entorno local (XAMPP/WAMP con phpMyAdmin, usuario root sin contraseña)
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Usuario de la base de datos para entorno local
define('DB_PASSWORD', '');     // Contraseña de la base de datos para entorno local (vacío)
define('DB_NAME', 'seniorapi'); // Nombre de la base de datos que creaste

// NOTA: Para producción, estas constantes deberían ser diferentes y más seguras.
// Considera usar variables de entorno o un archivo de configuración fuera del directorio web.

// 3. Crear la conexión a la base de datos
// Se crea una nueva instancia de mysqli para conectar a la base de datos.
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Verificar la conexión
// Si hay un error de conexión, se registra el error y se termina la ejecución del script
// para evitar exponer información sensible o continuar con una aplicación no funcional.
if ($conn->connect_error) {
    // En un entorno de producción, usar error_log() en lugar de die() para no mostrar el error al usuario
    error_log("Error de conexión a la base de datos: " . $conn->connect_error);
    // Podrías redirigir a una página de error amigable o mostrar un mensaje genérico.
    die("Error de conexión a la base de datos. Por favor, inténtalo de nuevo más tarde.");
}

// Establecer el conjunto de caracteres a UTF-8
// Esto es fundamental para el correcto manejo de tildes, eñes y otros caracteres especiales.
$conn->set_charset("utf8mb4");

// 4. Lógica de verificación de autenticación (opcional, dependiendo de la página)
// Este bloque es un ejemplo y puede ser adaptado o movido a páginas específicas
// si no todas las páginas requieren autenticación desde el inicio.
/*
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    // Si el usuario no está autenticado, redirigir a la página de login.
    // Asegúrate de que la ruta a 'login.php' sea correcta desde donde se incluya 'init.php'.
    header("Location: login.php");
    exit;
}
*/

// Ahora, $conn está disponible para todas las páginas que incluyan init.php
// y la sesión estará iniciada.
?>