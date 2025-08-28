<?php
// perfil.php

// =================================================================================================
// SECCIÓN PHP: AUTENTICACIÓN Y CONFIGURACIÓN DE SESIÓN
// =================================================================================================
session_start();

// Verifica si el usuario está autenticado. Si no lo está, redirige a la página de login.
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Asegúrate de que esta ruta es correcta
    exit;
}

// No se necesita conexión a la DB aquí directamente, ya que los datos se obtendrán vía AJAX
// desde api/get_evaluator_data.php. Sin embargo, se incluye init.php para asegurar la sesión
// y las constantes de DB si fueran necesarias en algún otro include.
require_once 'includes/init.php';

// Obtener el nombre de usuario y rol de la sesión para mostrarlo en la interfaz
$evaluator_name = $_SESSION['username'] ?? 'Evaluador';
$evaluator_role = $_SESSION['role'] ?? 'N/A';
$evaluator_id = $_SESSION['user_id'] ?? 'N/A'; // Necesario para las APIs

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil del Evaluador - Seniorapp</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-card {
            background-color: var(--color-sidebar-bg);
            color: var(--color-text-light);
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .profile-card h3 {
            color: var(--color-text-light);
            margin-bottom: 1.5rem;
        }
        .profile-info p {
            margin-bottom: 0.5rem;
        }
        .profile-info strong {
            color: var(--color-text-muted);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        .stat-card {
            background-color: var(--color-main-bg);
            padding: 1.5rem;
            border-radius: 0.5rem;
            text-align: center;
            box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.1);
        }
        .stat-card .stat-value {
            font-size: 2.5rem;
            font-weight: var(--font-weight-bold);
            color: var(--color-primary); /* Podrías definir un color primario en style.css */
            margin-bottom: 0.5rem;
        }
        .stat-card .stat-label {
            font-size: 1rem;
            color: var(--color-text-muted);
        }
        .password-change-form .form-control {
            background-color: var(--color-main-bg);
            color: var(--color-text-light);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .password-change-form .form-control:focus {
            background-color: var(--color-main-bg);
            color: var(--color-text-light);
            border-color: #66afe9; /* Color de foco de Bootstrap */
            box-shadow: 0 0 0.25rem rgba(102, 175, 233, 0.25);
        }
        .password-change-form label {
            color: var(--color-text-light);
        }
        /* Loading spinner */
        .loading-spinner {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100px; /* Adjust as needed */
            color: var(--color-text-muted);
        }
        .loading-spinner .spinner-border {
            width: 3rem;
            height: 3rem;
        }
    </style>
</head>
<body class="bg-dark text-white">

    <div class="d-flex" id="wrapper">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <div id="page-content-wrapper">
            <!-- Navbar -->
            <?php include 'includes/navbar.php'; ?>

            <div class="container-fluid p-4">
                <h1>Perfil del Evaluador</h1>
                <p>Aquí puedes ver tu información y estadísticas, y cambiar tu contraseña.</p>

                <div id="feedbackMessage" class="feedback-message" role="alert"></div>
                <div id="loadingIndicator" class="loading-spinner d-none">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>

                <!-- Información del Evaluador -->
                <div class="profile-card">
                    <h3>Tu Información</h3>
                    <div class="profile-info">
                        <p><strong>Nombre:</strong> <span id="evaluatorName"><?php echo htmlspecialchars($evaluator_name); ?></span></p>
                        <p><strong>ID de Evaluador:</strong> <span id="evaluatorId"><?php echo htmlspecialchars($evaluator_id); ?></span></p>
                        <p><strong>Rol:</strong> <span id="evaluatorRole"><?php echo htmlspecialchars($evaluator_role); ?></span></p>
                    </div>
                </div>

                <!-- Estadísticas de Evaluaciones -->
                <div class="profile-card mt-4">
                    <h3>Estadísticas de Evaluaciones</h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-value" id="totalEvaluations">0</div>
                            <div class="stat-label">Evaluaciones Totales</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value" id="monthlyEvaluations">0</div>
                            <div class="stat-label">Evaluaciones Este Mes</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value" id="weeklyEvaluations">0</div>
                            <div class="stat-label">Evaluaciones Esta Semana</div>
                        </div>
                    </div>
                </div>

                <!-- Cambiar Contraseña -->
                <div class="profile-card mt-4">
                    <h3>Cambiar Contraseña</h3>
                    <form id="changePasswordForm" class="password-change-form">
                        <div class="mb-3">
                            <label for="currentPassword" class="form-label">Contraseña Actual</label>
                            <input type="password" class="form-control" id="currentPassword" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="newPassword" class="form-label">Nueva Contraseña</label>
                            <input type="password" class="form-control" id="newPassword" name="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirmNewPassword" class="form-label">Confirmar Nueva Contraseña</label>
                            <input type="password" class="form-control" id="confirmNewPassword" name="confirm_new_password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Actualizar Contraseña</button>
                    </form>
                    <div id="passwordChangeFeedback" class="feedback-message mt-3" role="alert"></div>
                </div>

            </div>
        </div>
    </div>

    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
    <script>
        // Función general para mostrar mensajes de feedback
        function showFeedback(element, message, type) {
            element.textContent = message;
            element.className = `feedback-message ${type}`;
            element.style.display = 'block';
            setTimeout(() => {
                element.style.display = 'none';
            }, 5000);
        }

        // Función para escapar HTML
        function htmlspecialchars(str) {
            var map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return str.replace(/[&<>"']/g, function(m) { return map[m]; });
        }

        document.addEventListener('DOMContentLoaded', async function() {
            const loadingIndicator = document.getElementById('loadingIndicator');
            const feedbackMessageDiv = document.getElementById('feedbackMessage');
            const evaluatorNameElem = document.getElementById('evaluatorName');
            const evaluatorIdElem = document.getElementById('evaluatorId');
            const evaluatorRoleElem = document.getElementById('evaluatorRole');
            const totalEvaluationsElem = document.getElementById('totalEvaluations');
            const monthlyEvaluationsElem = document.getElementById('monthlyEvaluations');
            const weeklyEvaluationsElem = document.getElementById('weeklyEvaluations');
            const changePasswordForm = document.getElementById('changePasswordForm');
            const passwordChangeFeedbackDiv = document.getElementById('passwordChangeFeedback');

            // =============================================================================================
            // Cargar datos del evaluador y estadísticas
            // =============================================================================================
            async function loadEvaluatorData() {
                loadingIndicator.classList.remove('d-none');
                try {
                    const response = await fetch('api/get_evaluator_data.php');
                    const result = await response.json();

                    if (result.success) {
                        if (result.evaluator_info) {
                            evaluatorNameElem.textContent = htmlspecialchars(result.evaluator_info.nombre_evaluador);
                            evaluatorRoleElem.textContent = htmlspecialchars(result.evaluator_info.rol);
                            // El ID ya está en PHP, pero se actualiza si viene de la API por consistencia
                            evaluatorIdElem.textContent = htmlspecialchars(<?php echo json_encode($evaluator_id); ?>);
                        }
                        if (result.stats) {
                            totalEvaluationsElem.textContent = result.stats.total_evaluations;
                            monthlyEvaluationsElem.textContent = result.stats.monthly_evaluations;
                            weeklyEvaluationsElem.textContent = result.stats.weekly_evaluations;
                        }
                    } else {
                        showFeedback(feedbackMessageDiv, `Error al cargar datos: ${result.message}`, 'error');
                    }
                } catch (error) {
                    console.error('Error fetching evaluator data:', error);
                    showFeedback(feedbackMessageDiv, 'Error de conexión al cargar los datos del perfil.', 'error');
                } finally {
                    loadingIndicator.classList.add('d-none');
                }
            }

            // Cargar datos al iniciar la página
            loadEvaluatorData();

            // =============================================================================================
            // Manejar cambio de contraseña
            // =============================================================================================
            changePasswordForm.addEventListener('submit', async function(event) {
                event.preventDefault();

                const currentPassword = document.getElementById('currentPassword').value;
                const newPassword = document.getElementById('newPassword').value;
                const confirmNewPassword = document.getElementById('confirmNewPassword').value;

                if (newPassword !== confirmNewPassword) {
                    showFeedback(passwordChangeFeedbackDiv, 'Las nuevas contraseñas no coinciden.', 'error');
                    return;
                }
                if (newPassword.length < 6) {
                    showFeedback(passwordChangeFeedbackDiv, 'La nueva contraseña debe tener al menos 6 caracteres.', 'error');
                    return;
                }

                showFeedback(passwordChangeFeedbackDiv, 'Cambiando contraseña...', 'info');

                try {
                    const response = await fetch('api/update_password.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            current_password: currentPassword,
                            new_password: newPassword,
                            confirm_new_password: confirmNewPassword
                        })
                    });

                    const result = await response.json();

                    if (result.success) {
                        showFeedback(passwordChangeFeedbackDiv, result.message, 'success');
                        changePasswordForm.reset(); // Limpiar el formulario
                    } else {
                        showFeedback(passwordChangeFeedbackDiv, result.message, 'error');
                    }
                } catch (error) {
                    console.error('Error changing password:', error);
                    showFeedback(passwordChangeFeedbackDiv, 'Error de conexión al intentar cambiar la contraseña.', 'error');
                }
            });
        });
    </script>
</body>
</html>
