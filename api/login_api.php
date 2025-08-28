<?php
// api/login_api.php

// 1. Iniciar sesión: Crucial para almacenar información del usuario si el login es exitoso
session_start();
require_once '../includes/init.php'; // Incluir la conexión compartida


// 4. Verificar que la solicitud sea POST (el formulario de login envía datos por POST)

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 5. Obtener y sanear los datos del formulario

    $username_input = trim($_POST['username']); // Renombrado para evitar confusión con $_SESSION['username']
    $password = trim($_POST['password']);
    $user_captcha_answer = trim($_POST['captcha_input'] ?? ''); // Obtener la respuesta del CAPTCHA del usuario


    // =================================================================================================
    // SECCIÓN CAPTCHA: Verificación
    // =================================================================================================
    $correct_captcha_answer = $_SESSION['captcha_answer'] ?? null; // Obtener la respuesta correcta del CAPTCHA de la sesión

    // Eliminar la respuesta del CAPTCHA de la sesión inmediatamente después de leerla
    // Esto evita que se reutilice la misma respuesta en intentos posteriores.
    unset($_SESSION['captcha_answer']);

    if (empty($user_captcha_answer) || $user_captcha_answer != $correct_captcha_answer) {
        $_SESSION['login_message'] = "CAPTCHA incorrecto. Por favor, estudia matematicas.";
        $_SESSION['message_type'] = "danger";
        header("Location: ../login.php");
        exit();
    }
    // Si el CAPTCHA es correcto, continúa con la verificación de credenciales
    // =================================================================================================


    // 6. Preparar la sentencia SELECT para evitar inyección SQL
    // Se busca por email o por nombre de evaluador
    $sql = "SELECT id_evaluador, nombre_evaluador, email, password_hash, rol FROM evaluadores WHERE email = ? OR nombre_evaluador = ?";


    if ($stmt = $conn->prepare($sql)) {
        // Vincular parámetros
        // "ss" significa dos strings
        $stmt->bind_param("ss", $username_input, $username_input); // Usar el input del usuario

        // Intentar ejecutar la sentencia preparada
        if ($stmt->execute()) {
            // Almacenar el resultado para verificar las filas
            $stmt->store_result();

            // Verificar si el usuario existe
            if ($stmt->num_rows == 1) {
                // Vincular las variables de resultado
                // Asegúrate de que los nombres de las columnas aquí coincidan con tu tabla 'evaluadores'
                $stmt->bind_result($id_evaluador, $nombre_evaluador_db, $email_db, $hashed_password, $rol_db);

                // Obtener el resultado
                $stmt->fetch();

                // Verificar la contraseña (usando password_verify para hashes)
                if (password_verify($password, $hashed_password)) {
                    // Contraseña correcta, iniciar sesión y redirigir al dashboard
                    $_SESSION['loggedin'] = true;
                    $_SESSION['user_id'] = $id_evaluador; // Usar 'user_id' para consistencia
                    $_SESSION['username'] = $nombre_evaluador_db; // Usar 'username' para consistencia en el navbar
                    $_SESSION['email'] = $email_db; // Usar 'email' para consistencia
                    $_SESSION['role'] = $rol_db; // Usar 'role' para consistencia


                    $_SESSION['login_message'] = "Bienvenido, " . htmlspecialchars($nombre_evaluador_db) . "!";
                    $_SESSION['message_type'] = "success";

                    header("Location: ../index.php"); // Asegúrate que esta ruta es correcta
                    exit();

                } else {
                    // Contraseña incorrecta
                    $_SESSION['login_message'] = "Usuario o contraseña incorrectos.";
                    $_SESSION['message_type'] = "danger";
                    header("Location: ../login.php"); // Asegúrate que esta ruta es correcta
                    exit();
                }

            } else {
                // Usuario no encontrado
                $_SESSION['login_message'] = "Usuario o contraseña incorrectos.";
                $_SESSION['message_type'] = "danger";
                header("Location: ../login.php"); // Asegúrate que esta ruta es correcta
                exit();
            }

        } else {
            $_SESSION['login_message'] = "Ocurrió un error al intentar iniciar sesión. Por favor, inténtalo de nuevo.";
            $_SESSION['message_type'] = "danger";
            header("Location: ../login.php"); // Asegúrate que esta ruta es correcta
            exit();
        }

        $stmt->close();

    } else {
        $_SESSION['login_message'] = "Ocurrió un error interno. Por favor, inténtalo de nuevo.";
        $_SESSION['message_type'] = "danger";
        header("Location: ../login.php"); // Asegúrate que esta ruta es correcta
        exit();
    }


    // 8. Cerrar la conexión a la base de datos
    $conn->close();


} else {
    // Si se intenta acceder a este script directamente sin enviar el formulario POST
    $_SESSION['login_message'] = "Acceso no autorizado.";
    $_SESSION['message_type'] = "danger";
    header("Location: ../login.php"); // Asegúrate que esta ruta es correcta
    exit();
}

?>
