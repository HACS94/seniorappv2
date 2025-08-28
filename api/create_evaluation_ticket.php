<?php
// api/create_evaluation_ticket.php

// =================================================================================================
// Endpoint PHP para crear una nueva evaluación de TICKET en la base de datos.
// Recibe los datos del formulario de registro_evaluacion.php vía AJAX.
// =================================================================================================

header('Content-Type: application/json'); // Indicar que la respuesta será JSON
session_start();

// Verificar autenticación. Solo usuarios logueados pueden registrar evaluaciones.
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado.']);
    exit;
}

// Incluir el archivo de inicialización que maneja la conexión a la base de datos
require_once '../includes/init.php'; // Ajusta la ruta si es necesario

// Crear la conexión a la base de datos
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos: ' . $conn->connect_error]);
    exit;
}
$conn->set_charset("utf8mb4");

$response = ['success' => false, 'message' => ''];

// Recibir datos JSON de la solicitud POST
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Obtener el ID del evaluador de la sesión
$evaluador_id = $_SESSION['user_id'];

// Validar que los datos recibidos no estén vacíos y contengan los campos necesarios para un ticket
if (empty($data)) {
    $response['message'] = 'No se recibieron datos para la evaluación.';
    echo json_encode($response);
    $conn->close();
    exit;
}

// Extraer y validar campos obligatorios y específicos de la rúbrica de ticket
// Los nombres de las claves en $data deben coincidir con los "name" de los campos del formulario
$id_agente_evaluado = $data['id_agente_evaluado'] ?? null;
$fecha_evaluacion = $data['fecha_evaluacion'] ?? null;
$SACWH = $data['SACWH'] ?? null; // Identificador del ticket
$comentarios_adicionales = $data['comentarios_adicionales'] ?? null;

// Campos de la rúbrica de ticket (1-4 puntos) - Nombres EXACTOS de las columnas de la DB
$solucion_clara_comprensible = $data['solucion_clara_comprensible'] ?? null;
$pasos_detallados = $data['pasos_detallados'] ?? null;
$confirmacion_resolucion = $data['confirmacion_resolucion'] ?? null;
$explicacion_terminos_tecnicos = $data['explicacion_terminos_tecnicos'] ?? null;
$anticipacion_preguntas = $data['anticipacion_preguntas'] ?? null;
$sugerencias_preventivas = $data['sugerencias_preventivas'] ?? null;
$recursos_adicionales = $data['recursos_adicionales'] ?? null;
$amabilidad_profesionalismo = $data['amabilidad_profesionalismo'] ?? null;
$empatia_genuina = $data['empatia_genuina'] ?? null;
$estructura_formato = $data['estructura_formato'] ?? null;
$uso_nombre_cliente = $data['uso_nombre_cliente'] ?? null;
$referencia_historial = $data['referencia_historial'] ?? null;
$adaptacion_situacion_especifica = $data['adaptacion_situacion_especifica'] ?? null;
$tiempo_respuesta_sla_rubrica = $data['tiempo_respuesta_sla_rubrica'] ?? null;
$cierre_ticket_claro = $data['cierre_ticket_claro'] ?? null;
$comunicacion_escalamientos = $data['comunicacion_escalamientos'] ?? null;

// Factores de Tiempo para Tickets
$fecha_hora_inicio_ticket = $data['fecha_hora_inicio_ticket'] ?? null;
$fecha_hora_resolucion_ticket = $data['fecha_hora_resolucion_ticket'] ?? null;


// Validaciones básicas de los campos obligatorios
if (empty($id_agente_evaluado) || empty($fecha_evaluacion) || empty($SACWH) ||
    is_null($solucion_clara_comprensible) || is_null($pasos_detallados) ||
    is_null($confirmacion_resolucion) || is_null($explicacion_terminos_tecnicos) ||
    is_null($anticipacion_preguntas) || is_null($sugerencias_preventivas) ||
    is_null($recursos_adicionales) || is_null($amabilidad_profesionalismo) ||
    is_null($empatia_genuina) || is_null($estructura_formato) ||
    is_null($uso_nombre_cliente) || is_null($referencia_historial) ||
    is_null($adaptacion_situacion_especifica) || is_null($tiempo_respuesta_sla_rubrica) ||
    is_null($cierre_ticket_claro) || is_null($comunicacion_escalamientos) ||
    empty($fecha_hora_inicio_ticket) || empty($fecha_hora_resolucion_ticket)) {
    $response['message'] = 'Faltan campos obligatorios o los valores son inválidos para la evaluación de ticket.';
    echo json_encode($response);
    $conn->close();
    exit;
}

// Validar que las puntuaciones estén dentro del rango 1-4
$rubric_score_fields = [
    $solucion_clara_comprensible, $pasos_detallados, $confirmacion_resolucion,
    $explicacion_terminos_tecnicos, $anticipacion_preguntas, $sugerencias_preventivas,
    $recursos_adicionales, $amabilidad_profesionalismo, $empatia_genuina,
    $estructura_formato, $uso_nombre_cliente, $referencia_historial,
    $adaptacion_situacion_especifica, $tiempo_respuesta_sla_rubrica, $cierre_ticket_claro,
    $comunicacion_escalamientos
];
foreach ($rubric_score_fields as $field_value) {
    if (!is_numeric($field_value) || (int)$field_value < 1 || (int)$field_value > 4) {
        $response['message'] = 'Las puntuaciones de la rúbrica deben ser un número entre 1 y 4.';
        echo json_encode($response);
        $conn->close();
        exit;
    }
}

// Calcular la duración en minutos (si es necesario para la DB, aunque la tabla no la tiene explícitamente)
// Si tu tabla `evaluaciones_tickets` tuviera `tiempo_primera_respuesta_minutos` y `tiempo_cierre_minutos`,
// aquí harías los cálculos y validaciones.
// Basado en tu SHOW COLUMNS, no los tienes, solo los datetime.

try {
    // Preparar la consulta SQL para insertar la evaluación de ticket
    $sql = "INSERT INTO evaluaciones_tickets (
                id_agente_evaluado, id_evaluador, fecha_evaluacion, SACWH,
                solucion_clara_comprensible, pasos_detallados, confirmacion_resolucion,
                explicacion_terminos_tecnicos, anticipacion_preguntas, sugerencias_preventivas,
                recursos_adicionales, amabilidad_profesionalismo, empatia_genuina,
                estructura_formato, uso_nombre_cliente, referencia_historial,
                adaptacion_situacion_especifica, tiempo_respuesta_sla_rubrica, cierre_ticket_claro,
                comunicacion_escalamientos, fecha_hora_inicio_ticket, fecha_hora_resolucion_ticket,
                comentarios_adicionales
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    if ($stmt = $conn->prepare($sql)) {
        // "iisssiiiiiiiiiiiiiiiiis" -> tipos de datos para bind_param
        // i: integer, s: string
        $stmt->bind_param("iisssiiiiiiiiiiiiiiiiis",
            $id_agente_evaluado,
            $evaluador_id,
            $fecha_evaluacion,
            $SACWH,
            $solucion_clara_comprensible,
            $pasos_detallados,
            $confirmacion_resolucion,
            $explicacion_terminos_tecnicos,
            $anticipacion_preguntas,
            $sugerencias_preventivas,
            $recursos_adicionales,
            $amabilidad_profesionalismo,
            $empatia_genuina,
            $estructura_formato,
            $uso_nombre_cliente,
            $referencia_historial,
            $adaptacion_situacion_especifica,
            $tiempo_respuesta_sla_rubrica,
            $cierre_ticket_claro,
            $comunicacion_escalamientos,
            $fecha_hora_inicio_ticket,
            $fecha_hora_resolucion_ticket,
            $comentarios_adicionales
        );

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Evaluación de ticket registrada exitosamente.';
            $response['id_evaluacion_ticket'] = $stmt->insert_id;
        } else {
            $response['message'] = 'Error al registrar la evaluación de ticket: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $response['message'] = 'Error al preparar la consulta: ' . $conn->error;
    }
} catch (Exception $e) {
    $response['message'] = 'Excepción al registrar evaluación de ticket: ' . $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>
