<?php
// public/login.php

// Inicia la sesión. Esto es crucial para poder leer mensajes de error/éxito
// que puedan ser pasados desde el script de procesamiento del login (api/login_api.php).
session_start();

// Inicializa variables para mensajes de error/éxito
$login_message = '';
$message_type = ''; // 'success' o 'danger' (para estilos de Bootstrap)

// Verifica si hay un mensaje en la sesión (ej. después de un intento de login fallido)
if (isset($_SESSION['login_message'])) {
    $login_message = $_SESSION['login_message'];
    $message_type = $_SESSION['message_type'] ?? 'danger'; // Por defecto, si no se especifica, es un error
    
    // Una vez que el mensaje se ha leído, se debe eliminar de la sesión
    // para que no se muestre de nuevo al recargar la página.
    unset($_SESSION['login_message']);
    unset($_SESSION['message_type']);
}

// =================================================================================================
// SECCIÓN CAPTCHA: Generación
// =================================================================================================
// Genera dos números aleatorios entre 1 y 9
$num1 = rand(1, 9);
$num2 = rand(1, 9);

// Elige un operador aleatorio
$operators = ['+', '-', '*'];
$operator = $operators[array_rand($operators)];

$captcha_question = '';
$correct_answer = 0;

switch ($operator) {
    case '+':
        $captcha_question = "$num1 + $num2 = ?";
        $correct_answer = $num1 + $num2;
        break;
    case '-':
        // Asegúrate de que el primer número sea mayor o igual para evitar resultados negativos
        if ($num1 < $num2) {
            list($num1, $num2) = [$num2, $num1]; // Intercambia los números si num1 < num2
        }
        $captcha_question = "$num1 - $num2 = ?";
        $correct_answer = $num1 - $num2;
        break;
    case '*':
        $captcha_question = "$num1 * $num2 = ?";
        $correct_answer = $num1 * $num2;
        break;
}

// Guarda la respuesta correcta en la sesión para verificarla después
$_SESSION['captcha_answer'] = $correct_answer;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Dashboard de Evaluaciones</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        :root {
            --color-sidebar-bg: #212529;
            --color-main-bg: #2C2C2C;
            --color-text-light: #f8f9fa;
            --color-text-muted: #adb5bd;
            --font-family-base: 'Roboto', sans-serif;
            --font-weight-normal: 400;
            --font-weight-bold: 700;
        }
        body {
            font-family: var(--font-family-base);
            background-color: var(--color-main-bg);
            color: var(--color-text-light);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .login-container {
            background-color: var(--color-sidebar-bg);
            padding: 2.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .login-container h2 {
            color: var(--color-text-light);
            margin-bottom: 1.5rem;
            font-weight: var(--font-weight-bold);
        }
        .form-control {
            background-color: #3a3f44; /* Un gris más oscuro para los campos */
            color: var(--color-text-light);
            border: 1px solid #495057; /* Borde sutil */
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
        }
        .form-control::placeholder {
            color: var(--color-text-muted);
        }
        .form-control:focus {
            background-color: #3a3f44;
            color: var(--color-text-light);
            border-color: #007bff;
            box-shadow: 0 0 0 0.25rem rgba(0, 123, 255, 0.25);
        }
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
            font-weight: var(--font-weight-bold);
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            transition: background-color 0.2s ease, border-color 0.2s ease;
        }
        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
        }
        .alert {
            margin-top: 1rem;
            font-size: 0.9rem;
            padding: 0.75rem 1.25rem;
            border-radius: 0.5rem;
        }
        /* Estilo para el CAPTCHA */
        .captcha-question {
            color: var(--color-text-light);
            font-size: 1.1rem;
            font-weight: var(--font-weight-bold);
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>

    <div class="login-container">
        <h2>Iniciar Sesión</h2>

        <?php if (!empty($login_message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($login_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form action="api/login_api.php" method="POST">
            <div class="mb-3">
                <input type="text" class="form-control" id="username" name="username" placeholder="Usuario o Email" required>
            </div>
            <div class="mb-3">
                <input type="password" class="form-control" id="password" name="password" placeholder="Contraseña" required>
            </div>

            <!-- Sección del CAPTCHA -->
            <div class="mb-3">
                <label for="captcha_input" class="form-label captcha-question"><?php echo htmlspecialchars($captcha_question); ?></label>
                <input type="text" class="form-control" id="captcha_input" name="captcha_input" placeholder="Tu respuesta" required autocomplete="off">
            </div>
            <!------------------------>

            <button type="submit" class="btn btn-primary w-100">Iniciar Sesión</button>
        </form>
    </div>

    <script src="js/bootstrap.bundle.min.js"></script>
</body>
</html>