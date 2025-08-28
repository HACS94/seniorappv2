<?php
// registro_evaluacion.php

// =================================================================================================
// SECCIÓN PHP: AUTENTICACIÓN Y CONFIGURACIÓN DE SESIÓN
// =================================================================================================
session_start();

// Verifica si el usuario está autenticado. Si no lo está, redirige a la página de login.
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Asegúrate de que esta ruta es correcta
    exit;
}

// Incluir el archivo de inicialización para la conexión a la base de datos
// Aunque los datos se obtendrán vía AJAX, init.php puede contener configuraciones esenciales.
require_once 'includes/init.php';

// El ID del evaluador se obtendrá de la sesión para enviarlo con la evaluación
$evaluator_id = $_SESSION['user_id'] ?? null;
if (is_null($evaluator_id)) {
    // Si por alguna razón el user_id no está en sesión, redirigir o mostrar error
    $_SESSION['login_message'] = "Error: ID de evaluador no encontrado en la sesión.";
    $_SESSION['message_type'] = "danger";
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Evaluación - Seniorapp</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .form-card {
            background-color: var(--color-sidebar-bg);
            color: var(--color-text-light);
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .form-card h3 {
            color: var(--color-text-light);
            margin-bottom: 1.5rem;
        }
        .form-control, .form-select {
            background-color: var(--color-main-bg);
            color: var(--color-text-light);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .form-control:focus, .form-select:focus {
            background-color: var(--color-main-bg);
            color: var(--color-text-light);
            border-color: #66afe9;
            box-shadow: 0 0 0.25rem rgba(102, 175, 233, 0.25);
        }
        .form-label {
            color: var(--color-text-light);
        }
        .rubric-section {
            display: none; /* Oculto por defecto */
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        .rubric-section h4 {
            color: var(--color-text-light);
            margin-bottom: 1.5rem;
        }
        .loading-spinner {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100px;
            color: var(--color-text-muted);
        }
        .loading-spinner .spinner-border {
            width: 3rem;
            height: 3rem;
        }
        .feedback-message {
            margin-top: 1rem;
            padding: 1rem;
            border-radius: 0.5rem;
            display: none; /* Oculto por defecto */
        }
        .feedback-message.success {
            background-color: rgba(40, 167, 69, 0.2);
            color: #28a745;
            border: 1px solid #28a745;
        }
        .feedback-message.error {
            background-color: rgba(220, 53, 69, 0.2);
            color: #dc3545;
            border: 1px solid #dc3545;
        }
        .feedback-message.info {
            background-color: rgba(23, 162, 184, 0.2);
            color: #17a2b8;
            border: 1px solid #17a2b8;
        }
        /* Estilo para los placeholders */
        .form-control::placeholder,
        .form-select::placeholder,
        textarea::placeholder { /* Añadido textarea también */
            color: rgba(255, 255, 255, 0.5); /* Un blanco semitransparente */
            opacity: 1; /* Asegura que no haya opacidad adicional que los oculte */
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
                <h1>Registrar Nueva Evaluación</h1>
                <p>Completa el formulario para registrar una evaluación de desempeño.</p>

                <div id="mainFeedbackMessage" class="feedback-message" role="alert"></div>

                <div class="form-card">
                    <form id="evaluationForm">
                        <!-- Campos Generales de la Evaluación -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="agenteSelect" class="form-label">Agente a Evaluar:</label>
                                <select class="form-select" id="agenteSelect" name="id_agente_evaluado" required>
                                    <option value="">Cargando agentes...</option>
                                </select>
                                <div id="agentsLoadingSpinner" class="loading-spinner mt-2">
                                    <div class="spinner-border spinner-border-sm" role="status">
                                        <span class="visually-hidden">Cargando agentes...</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="fechaEvaluacionInput" class="form-label">Fecha de Evaluación:</label>
                                <input type="date" class="form-control" id="fechaEvaluacionInput" name="fecha_evaluacion" required value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="canalSelect" class="form-label">Tipo de Canal:</label>
                                <select class="form-select" id="canalSelect" name="tipo_canal" required>
                                    <option value="">Selecciona un tipo de canal</option>
                                    <option value="llamada">Llamada</option>
                                    <option value="ticket">Ticket</option>
                                    <option value="chat">Chat</option>
                                </select>
                            </div>
                            <!-- Campo para ID de Interacción (Ticket/Chat) - Oculto/Deshabilitado para Llamadas -->
                            <div class="col-md-6" id="idInteraccionContainer">
                                <label for="idInteraccionInput" class="form-label">ID de Interacción (Ticket/Chat):</label>
                                <input type="text" class="form-control" id="idInteraccionInput" name="id_interaccion" placeholder="Ej: Ticket #12345, ID de chat">
                                <small class="form-text text-muted">Este campo solo aplica para Tickets y Chats.</small>
                            </div>
                            <!-- Campo para SACWH (Llamadas) - Oculto/Deshabilitado para Ticket/Chat -->
                            <div class="col-md-6" id="sacwhContainer" style="display: none;">
                                <label for="sacwhInput" class="form-label">SACWH de Llamada:</label>
                                <input type="text" class="form-control" id="sacwhInput" name="SACWH" placeholder="Ej: SACWH-XXXXXXX">
                                <small class="form-text text-muted">Este campo solo aplica para Llamadas.</small>
                            </div>
                        </div>

                        <!-- Sección de Rúbrica para Llamadas -->
                        <div id="rubricaLlamada" class="rubric-section">
                            <h4>Rúbrica de Llamada (0%, 50%, 100%)</h4>
                            <hr class="border-secondary">
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label for="Saludo" class="form-label">Saludo:</label>
                                    <select class="form-select" id="Saludo" name="Saludo" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="Escucha_Activa" class="form-label">Escucha Activa:</label>
                                    <select class="form-select" id="Escucha_Activa" name="Escucha_Activa" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="Empatia" class="form-label">Empatía:</label>
                                    <select class="form-select" id="Empatia" name="Empatia" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="Tono_Voz_Adecuado" class="form-label">Tono de Voz Adecuado:</label>
                                    <select class="form-select" id="Tono_Voz_Adecuado" name="Tono_Voz_Adecuado" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="Obtiene_Info_Necesaria" class="form-label">Obtiene Info Necesaria:</label>
                                    <select class="form-select" id="Obtiene_Info_Necesaria" name="Obtiene_Info_Necesaria" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="Conocimiento_Producto" class="form-label">Conocimiento del Producto:</label>
                                    <select class="form-select" id="Conocimiento_Producto" name="Conocimiento_Producto" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="Capacidad_Diagnostico" class="form-label">Capacidad de Diagnóstico:</label>
                                    <select class="form-select" id="Capacidad_Diagnostico" name="Capacidad_Diagnostico" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="Despedida_Anuncio_Portal" class="form-label">Despedida / Anuncio Portal:</label>
                                    <select class="form-select" id="Despedida_Anuncio_Portal" name="Despedida_Anuncio_Portal" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="Derivacion_Encuesta" class="form-label">Derivación Encuesta:</label>
                                    <select class="form-select" id="Derivacion_Encuesta" name="Derivacion_Encuesta" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="Problema_Resuelto_Efectivamente" class="form-label">Problema Resuelto Efectivamente:</label>
                                    <select class="form-select" id="Problema_Resuelto_Efectivamente" name="Problema_Resuelto_Efectivamente" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="Solucion_Clara_Facil_Entender" class="form-label">Solución Clara y Fácil de Entender:</label>
                                    <select class="form-select" id="Solucion_Clara_Facil_Entender" name="Solucion_Clara_Facil_Entender" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="Gestiona_Ticket" class="form-label">Gestiona Ticket:</label>
                                    <select class="form-select" id="Gestiona_Ticket" name="Gestiona_Ticket" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="100">100% - Cumplido</option>
                                        <option value="50">50% - Parcialmente Cumplido</option>
                                        <option value="0">0% - No Cumplido</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="duracion_llamada_segundos" class="form-label">Duración de la Llamada (segundos):</label>
                                    <input type="number" class="form-control" id="duracion_llamada_segundos" name="duracion_llamada_segundos" min="0" placeholder="Ej: 330" required>
                                </div>
                            </div>
                        </div>

                        <!-- Sección de Rúbrica para Tickets -->
                        <div id="rubricaTicket" class="rubric-section">
                            <h4>Rúbrica de Ticket (1-4 Puntos)</h4>
                            <hr class="border-secondary">
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label for="solucion_clara_comprensible_ticket" class="form-label">Solución Clara y Comprensible:</label>
                                    <select class="form-select" id="solucion_clara_comprensible_ticket" name="solucion_clara_comprensible" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="pasos_detallados_ticket" class="form-label">Pasos Detallados (si aplica):</label>
                                    <select class="form-select" id="pasos_detallados_ticket" name="pasos_detallados" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="confirmacion_resolucion_ticket" class="form-label">Confirmación de Resolución:</label>
                                    <select class="form-select" id="confirmacion_resolucion_ticket" name="confirmacion_resolucion" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="explicacion_terminos_tecnicos_ticket" class="form-label">Explicación de Términos Técnicos:</label>
                                    <select class="form-select" id="explicacion_terminos_tecnicos_ticket" name="explicacion_terminos_tecnicos" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="anticipacion_preguntas_ticket" class="form-label">Anticipación de Preguntas/Necesidades:</label>
                                    <select class="form-select" id="anticipacion_preguntas_ticket" name="anticipacion_preguntas" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="sugerencias_preventivas_ticket" class="form-label">Sugerencias Preventivas:</label>
                                    <select class="form-select" id="sugerencias_preventivas_ticket" name="sugerencias_preventivas" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="recursos_adicionales_ticket" class="form-label">Recursos Adicionales (cuando aplica):</label>
                                    <select class="form-select" id="recursos_adicionales_ticket" name="recursos_adicionales" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="amabilidad_profesionalismo_ticket" class="form-label">Amabilidad y Profesionalismo:</label>
                                    <select class="form-select" id="amabilidad_profesionalismo_ticket" name="amabilidad_profesionalismo" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="empatia_genuina_ticket" class="form-label">Empatía Genuina:</label>
                                    <select class="form-select" id="empatia_genuina_ticket" name="empatia_genuina" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="estructura_formato_ticket_rubrica" class="form-label">Estructura y Formato:</label>
                                    <select class="form-select" id="estructura_formato_ticket_rubrica" name="estructura_formato" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="uso_nombre_cliente_ticket" class="form-label">Uso del Nombre del Cliente:</label>
                                    <select class="form-select" id="uso_nombre_cliente_ticket" name="uso_nombre_cliente" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="referencia_historial_ticket" class="form-label">Referencia a Historial (si aplica):</label>
                                    <select class="form-select" id="referencia_historial_ticket" name="referencia_historial" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="adaptacion_situacion_especifica_ticket" class="form-label">Adaptación a la Situación Específica:</label>
                                    <select class="form-select" id="adaptacion_situacion_especifica_ticket" name="adaptacion_situacion_especifica" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="tiempo_respuesta_sla_rubrica_ticket" class="form-label">Tiempo de Respuesta (SLA Rúbrica):</label>
                                    <select class="form-select" id="tiempo_respuesta_sla_rubrica_ticket" name="tiempo_respuesta_sla_rubrica" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="cierre_ticket_claro_ticket" class="form-label">Cierre del Ticket Claro:</label>
                                    <select class="form-select" id="cierre_ticket_claro_ticket" name="cierre_ticket_claro" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="comunicacion_escalamientos_ticket_rubrica" class="form-label">Comunicación de Escalamientos:</label>
                                    <select class="form-select" id="comunicacion_escalamientos_ticket_rubrica" name="comunicacion_escalamientos" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="fecha_hora_inicio_ticket_input" class="form-label">Fecha/Hora Inicio Ticket:</label>
                                    <input type="datetime-local" class="form-control" id="fecha_hora_inicio_ticket_input" name="fecha_hora_inicio_ticket" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="fecha_hora_resolucion_ticket_input" class="form-label">Fecha/Hora Resolución Ticket:</label>
                                    <input type="datetime-local" class="form-control" id="fecha_hora_resolucion_ticket_input" name="fecha_hora_resolucion_ticket" required>
                                </div>
                            </div>
                        </div>

                        <!-- Sección de Rúbrica para Chats -->
                        <div id="rubricaChat" class="rubric-section">
                            <h4>Rúbrica de Chat (1-4 Puntos)</h4>
                            <hr class="border-secondary">
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label for="solucion_clara_comprensible_chat" class="form-label">Solución Clara y Comprensible:</label>
                                    <select class="form-select" id="solucion_clara_comprensible_chat" name="solucion_clara_comprensible" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="pasos_detallados_chat" class="form-label">Pasos Detallados (si aplica):</label>
                                    <select class="form-select" id="pasos_detallados_chat" name="pasos_detallados" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="confirmacion_resolucion_chat" class="form-label">Confirmación de Resolución:</label>
                                    <select class="form-select" id="confirmacion_resolucion_chat" name="confirmacion_resolucion" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="explicacion_terminos_tecnicos_chat" class="form-label">Explicación de Términos Técnicos:</label>
                                    <select class="form-select" id="explicacion_terminos_tecnicos_chat" name="explicacion_terminos_tecnicos" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="anticipacion_preguntas_chat" class="form-label">Anticipación de Preguntas/Necesidades:</label>
                                    <select class="form-select" id="anticipacion_preguntas_chat" name="anticipacion_preguntas" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="sugerencias_preventivas_chat" class="form-label">Sugerencias Preventivas:</label>
                                    <select class="form-select" id="sugerencias_preventivas_chat" name="sugerencias_preventivas" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="recursos_adicionales_chat" class="form-label">Recursos Adicionales (cuando aplica):</label>
                                    <select class="form-select" id="recursos_adicionales_chat" name="recursos_adicionales" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="amabilidad_profesionalismo_chat" class="form-label">Amabilidad y Profesionalismo:</label>
                                    <select class="form-select" id="amabilidad_profesionalismo_chat" name="amabilidad_profesionalismo" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="empatia_genuina_chat" class="form-label">Empatía Genuina:</label>
                                    <select class="form-select" id="empatia_genuina_chat" name="empatia_genuina" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="estructura_formato_chat_rubrica" class="form-label">Estructura y Formato:</label>
                                    <select class="form-select" id="estructura_formato_chat_rubrica" name="estructura_formato" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="uso_nombre_cliente_chat" class="form-label">Uso del Nombre del Cliente:</label>
                                    <select class="form-select" id="uso_nombre_cliente_chat" name="uso_nombre_cliente" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="referencia_historial_chat" class="form-label">Referencia a Historial (si aplica):</label>
                                    <select class="form-select" id="referencia_historial_chat" name="referencia_historial" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="adaptacion_situacion_especifica_chat" class="form-label">Adaptación a la Situación Específica:</label>
                                    <select class="form-select" id="adaptacion_situacion_especifica_chat" name="adaptacion_situacion_especifica" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="tiempo_respuesta_sla_rubrica_chat" class="form-label">Tiempo de Respuesta (SLA Rúbrica):</label>
                                    <select class="form-select" id="tiempo_respuesta_sla_rubrica_chat" name="tiempo_respuesta_sla_rubrica" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="cierre_ticket_claro_chat" class="form-label">Cierre del Ticket Claro:</label>
                                    <select class="form-select" id="cierre_ticket_claro_chat" name="cierre_ticket_claro" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="comunicacion_escalamientos_chat_rubrica" class="form-label">Comunicación de Escalamientos:</label>
                                    <select class="form-select" id="comunicacion_escalamientos_chat_rubrica" name="comunicacion_escalamientos" required>
                                        <option value="">Selecciona una puntuación</option>
                                        <option value="1">1 - No cumple</option>
                                        <option value="2">2 - Cumple parcialmente</option>
                                        <option value="3">3 - Cumple expectativas</option>
                                        <option value="4">4 - Supera expectativas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="fecha_hora_primera_respuesta_chat_input" class="form-label">Fecha/Hora Primera Respuesta:</label>
                                    <input type="datetime-local" class="form-control" id="fecha_hora_primera_respuesta_chat_input" name="fecha_hora_primera_respuesta_chat" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="fecha_hora_cierre_chat_input" class="form-label">Fecha/Hora Cierre Chat:</label>
                                    <input type="datetime-local" class="form-control" id="fecha_hora_cierre_chat_input" name="fecha_hora_cierre_chat" required>
                                </div>
                            </div>
                        </div>

                        <!-- Comentarios Adicionales (común a todas las rúbricas) -->
                        <div class="mb-3">
                            <label for="comentarios_adicionales" class="form-label">Comentarios Adicionales:</label>
                            <textarea class="form-control" id="comentarios_adicionales" name="comentarios_adicionales" rows="4" placeholder="Cualquier comentario adicional sobre la evaluación..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Registrar Evaluación</button>
                    </form>
                    <div id="evaluationFeedback" class="feedback-message mt-3" role="alert"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
    <script>
        // ID del evaluador logueado (pasado desde PHP)
        const EVALUATOR_ID = <?php echo json_encode($evaluator_id); ?>;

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
            const agenteSelect = document.getElementById('agenteSelect');
            const agentsLoadingSpinner = document.getElementById('agentsLoadingSpinner');
            const canalSelect = document.getElementById('canalSelect');
            const rubricaLlamada = document.getElementById('rubricaLlamada');
            const rubricaTicket = document.getElementById('rubricaTicket');
            const rubricaChat = document.getElementById('rubricaChat');
            const evaluationForm = document.getElementById('evaluationForm');
            const evaluationFeedback = document.getElementById('evaluationFeedback');
            const fechaEvaluacionInput = document.getElementById('fechaEvaluacionInput');
            const idInteraccionContainer = document.getElementById('idInteraccionContainer'); // Contenedor del ID de Interacción
            const idInteraccionInput = document.getElementById('idInteraccionInput');
            const sacwhContainer = document.getElementById('sacwhContainer'); // Contenedor del SACWH
            const sacwhInput = document.getElementById('sacwhInput');


            // Establecer la fecha actual por defecto
            fechaEvaluacionInput.value = new Date().toISOString().slice(0, 10);

            // =============================================================================================
            // Cargar Agentes Activos
            // =============================================================================================
            async function loadActiveAgents() {
                agentsLoadingSpinner.classList.remove('d-none'); // Mostrar spinner
                agenteSelect.disabled = true; // Deshabilitar select mientras carga
                agenteSelect.innerHTML = '<option value="">Cargando agentes...</option>'; // Mensaje de carga

                try {
                    const response = await fetch('api/get_active_agents.php');
                    const result = await response.json();

                    agenteSelect.innerHTML = ''; // Limpiar opciones existentes
                    if (result.success && result.agents.length > 0) {
                        agenteSelect.innerHTML += '<option value="">Selecciona un agente</option>';
                        result.agents.forEach(agent => {
                            const option = document.createElement('option');
                            option.value = agent.id_agente;
                            option.textContent = htmlspecialchars(agent.nombre_agente);
                            agenteSelect.appendChild(option);
                        });
                    } else {
                        agenteSelect.innerHTML = '<option value="">No hay agentes activos disponibles</option>';
                        showFeedback(evaluationFeedback, result.message || 'No se pudieron cargar los agentes activos.', 'error');
                    }
                } catch (error) {
                    console.error('Error fetching active agents:', error);
                    agenteSelect.innerHTML = '<option value="">Error al cargar agentes</option>';
                    showFeedback(evaluationFeedback, 'Error de conexión al cargar la lista de agentes.', 'error');
                } finally {
                    agentsLoadingSpinner.classList.add('d-none'); // Ocultar spinner
                    agenteSelect.disabled = false; // Habilitar select
                }
            }

            // Cargar agentes al iniciar la página
            loadActiveAgents();

            // =============================================================================================
            // Lógica para mostrar/ocultar secciones de rúbrica y gestionar campos de ID
            // =============================================================================================
            canalSelect.addEventListener('change', function() {
                // Ocultar todas las secciones de rúbrica
                rubricaLlamada.style.display = 'none';
                rubricaTicket.style.display = 'none';
                rubricaChat.style.display = 'none';

                // Ocultar y deshabilitar ambos campos de ID por defecto
                idInteraccionContainer.style.display = 'none';
                idInteraccionInput.disabled = true;
                idInteraccionInput.value = '';
                idInteraccionInput.removeAttribute('required');

                sacwhContainer.style.display = 'none';
                sacwhInput.disabled = true;
                sacwhInput.value = '';
                sacwhInput.removeAttribute('required');


                // Habilitar/Deshabilitar 'required' en los campos de cada sección de rúbrica
                const allRubricFields = evaluationForm.querySelectorAll('.rubric-section select, .rubric-section input, .rubric-section textarea');
                allRubricFields.forEach(field => {
                    field.removeAttribute('required');
                });

                // Mostrar la sección correspondiente y hacer sus campos requeridos
                const selectedCanal = this.value;
                let currentRubricSection = null;

                if (selectedCanal === 'llamada') {
                    currentRubricSection = rubricaLlamada;
                    sacwhContainer.style.display = 'block'; // Mostrar SACWH para llamadas
                    sacwhInput.disabled = false;
                    sacwhInput.setAttribute('required', 'required');
                } else if (selectedCanal === 'ticket') {
                    currentRubricSection = rubricaTicket;
                    idInteraccionContainer.style.display = 'block'; // Mostrar ID Interacción para Tickets
                    idInteraccionInput.disabled = false;
                    idInteraccionInput.setAttribute('required', 'required');
                } else if (selectedCanal === 'chat') {
                    currentRubricSection = rubricaChat;
                    idInteraccionContainer.style.display = 'block'; // Mostrar ID Interacción para Chats
                    idInteraccionInput.disabled = false;
                    idInteraccionInput.setAttribute('required', 'required');
                }

                if (currentRubricSection) {
                    currentRubricSection.style.display = 'block';
                    currentRubricSection.querySelectorAll('select, input, textarea').forEach(field => {
                        field.setAttribute('required', 'required');
                    });
                }
            });

            // =============================================================================================
            // Manejar el envío del formulario de evaluación
            // =============================================================================================
            evaluationForm.addEventListener('submit', async function(event) {
                event.preventDefault();

                const formData = new FormData(this);
                const data = {
                    evaluador_id: EVALUATOR_ID // Añadir el ID del evaluador desde PHP
                };

                // Recopilar datos generales del formulario
                data['id_agente_evaluado'] = formData.get('id_agente_evaluado');
                data['fecha_evaluacion'] = formData.get('fecha_evaluacion');
                data['tipo_canal'] = formData.get('tipo_canal');
                data['comentarios_adicionales'] = formData.get('comentarios_adicionales');


                let apiEndpoint = '';
                // Determinar el endpoint API basado en el tipo de canal y recopilar campos específicos
                if (data.tipo_canal === 'llamada') {
                    apiEndpoint = 'api/create_evaluation_call.php';
                    data['SACWH'] = formData.get('SACWH'); // Recopilar SACWH para llamadas
                    // Campos de la rúbrica de Llamada según SHOW COLUMNS FROM evaluaciones_llamadas;
                    data['Saludo'] = formData.get('Saludo');
                    data['Escucha_Activa'] = formData.get('Escucha_Activa');
                    data['Empatia'] = formData.get('Empatia');
                    data['Tono_Voz_Adecuado'] = formData.get('Tono_Voz_Adecuado');
                    data['Obtiene_Info_Necesaria'] = formData.get('Obtiene_Info_Necesaria');
                    data['Conocimiento_Producto'] = formData.get('Conocimiento_Producto');
                    data['Capacidad_Diagnostico'] = formData.get('Capacidad_Diagnostico');
                    data['Despedida_Anuncio_Portal'] = formData.get('Despedida_Anuncio_Portal');
                    data['Derivacion_Encuesta'] = formData.get('Derivacion_Encuesta');
                    data['Problema_Resuelto_Efectivamente'] = formData.get('Problema_Resuelto_Efectivamente');
                    data['Solucion_Clara_Facil_Entender'] = formData.get('Solucion_Clara_Facil_Entender');
                    data['Gestiona_Ticket'] = formData.get('Gestiona_Ticket');
                    data['duracion_llamada_segundos'] = formData.get('duracion_llamada_segundos');


                } else if (data.tipo_canal === 'ticket') {
                    apiEndpoint = 'api/create_evaluation_ticket.php'; // Aún no creado
                    data['SACWH'] = formData.get('id_interaccion'); // Mapear id_interaccion a SACWH para la API de tickets
                    // Campos de la rúbrica de Ticket (Nombres exactos de las columnas de la DB)
                    data['solucion_clara_comprensible'] = formData.get('solucion_clara_comprensible_ticket');
                    data['pasos_detallados'] = formData.get('pasos_detallados_ticket');
                    data['confirmacion_resolucion'] = formData.get('confirmacion_resolucion_ticket');
                    data['explicacion_terminos_tecnicos'] = formData.get('explicacion_terminos_tecnicos_ticket');
                    data['anticipacion_preguntas'] = formData.get('anticipacion_preguntas_ticket');
                    data['sugerencias_preventivas'] = formData.get('sugerencias_preventivas_ticket');
                    data['recursos_adicionales'] = formData.get('recursos_adicionales_ticket');
                    data['amabilidad_profesionalismo'] = formData.get('amabilidad_profesionalismo_ticket');
                    data['empatia_genuina'] = formData.get('empatia_genuina_ticket');
                    data['estructura_formato'] = formData.get('estructura_formato_ticket_rubrica'); // Corregido ID
                    data['uso_nombre_cliente'] = formData.get('uso_nombre_cliente_ticket');
                    data['referencia_historial'] = formData.get('referencia_historial_ticket');
                    data['adaptacion_situacion_especifica'] = formData.get('adaptacion_situacion_especifica_ticket');
                    data['tiempo_respuesta_sla_rubrica'] = formData.get('tiempo_respuesta_sla_rubrica_ticket');
                    data['cierre_ticket_claro'] = formData.get('cierre_ticket_claro_ticket');
                    data['comunicacion_escalamientos'] = formData.get('comunicacion_escalamientos_ticket_rubrica'); // Corregido ID
                    data['fecha_hora_inicio_ticket'] = formData.get('fecha_hora_inicio_ticket_input');
                    data['fecha_hora_resolucion_ticket'] = formData.get('fecha_hora_resolucion_ticket_input');

                } else if (data.tipo_canal === 'chat') {
                    apiEndpoint = 'api/create_evaluation_chat.php'; // Aún no creado
                    data['id_chat'] = formData.get('id_interaccion'); // Mapear id_interaccion a id_chat para la API de chat
                    // Campos de la rúbrica de Chat (Nombres exactos de las columnas de la DB)
                    data['solucion_clara_comprensible'] = formData.get('solucion_clara_comprensible_chat');
                    data['pasos_detallados'] = formData.get('pasos_detallados_chat');
                    data['confirmacion_resolucion'] = formData.get('confirmacion_resolucion_chat');
                    data['explicacion_terminos_tecnicos'] = formData.get('explicacion_terminos_tecnicos_chat');
                    data['anticipacion_preguntas'] = formData.get('anticipacion_preguntas_chat');
                    data['sugerencias_preventivas'] = formData.get('sugerencias_preventivas_chat');
                    data['recursos_adicionales'] = formData.get('recursos_adicionales_chat');
                    data['amabilidad_profesionalismo'] = formData.get('amabilidad_profesionalismo_chat');
                    data['empatia_genuina'] = formData.get('empatia_genuina_chat');
                    data['estructura_formato'] = formData.get('estructura_formato_chat_rubrica'); // Corregido ID
                    data['uso_nombre_cliente'] = formData.get('uso_nombre_cliente_chat');
                    data['referencia_historial'] = formData.get('referencia_historial_chat');
                    data['adaptacion_situacion_especifica'] = formData.get('adaptacion_situacion_especifica_chat');
                    data['tiempo_respuesta_sla_rubrica'] = formData.get('tiempo_respuesta_sla_rubrica_chat');
                    data['cierre_ticket_claro'] = formData.get('cierre_ticket_claro_chat');
                    data['comunicacion_escalamientos'] = formData.get('comunicacion_escalamientos_chat_rubrica'); // Corregido ID
                    // Campos de fecha/hora para chats (los únicos específicos de tiempo que están en la DB)
                    data['fecha_hora_primera_respuesta_chat'] = formData.get('fecha_hora_primera_respuesta_chat_input');
                    data['fecha_hora_cierre_chat'] = formData.get('fecha_hora_cierre_chat_input');

                } else {
                    showFeedback(evaluationFeedback, 'Tipo de canal no válido.', 'error');
                    return;
                }

                showFeedback(evaluationFeedback, 'Registrando evaluación...', 'info');

                try {
                    const response = await fetch(apiEndpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(data)
                    });

                    const result = await response.json();

                    if (result.success) {
                        showFeedback(evaluationFeedback, result.message, 'success');
                        evaluationForm.reset(); // Limpiar el formulario
                        canalSelect.dispatchEvent(new Event('change')); // Ocultar rúbricas y restablecer campos de ID
                        fechaEvaluacionInput.value = new Date().toISOString().slice(0, 10); // Restablecer fecha
                    } else {
                        showFeedback(evaluationFeedback, result.message, 'error');
                    }
                } catch (error) {
                    console.error('Error al registrar evaluación:', error);
                    showFeedback(evaluationFeedback, 'Ocurrió un error al intentar registrar la evaluación. Inténtalo de nuevo.', 'error');
                }
            });

            // Disparar el evento 'change' al cargar la página para ocultar todas las rúbricas y campos de ID
            canalSelect.dispatchEvent(new Event('change'));
        });
    </script>
</body>
</html>
