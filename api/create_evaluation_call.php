<?php
// api/create_evaluation_call.php

// =================================================================================================
// Endpoint PHP para crear una nueva evaluación de LLAMADA en la base de datos.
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

// Validar que los datos recibidos no estén vacíos y contengan los campos necesarios para una llamada
if (empty($data)) {
    $response['message'] = 'No se recibieron datos para la evaluación.';
    echo json_encode($response);
    $conn->close();
    exit;
}

// Extraer y validar campos obligatorios y específicos de la rúbrica de llamada
// Los nombres de las claves en $data deben coincidir con los "name" de los campos del formulario
$id_agente_evaluado = $data['id_agente_evaluado'] ?? null;
$fecha_evaluacion = $data['fecha_evaluacion'] ?? null;
$SACWH = $data['SACWH'] ?? null; // Campo SACWH para llamadas
$comentarios_adicionales = $data['comentarios_adicionales'] ?? null;

// Campos de la rúbrica de llamada (0, 50, 100) - Nombres EXACTOS de las columnas de la DB
$Saludo = $data['Saludo'] ?? null;
$Escucha_Activa = $data['Escucha_Activa'] ?? null;
$Empatia = $data['Empatia'] ?? null;
$Tono_Voz_Adecuado = $data['Tono_Voz_Adecuado'] ?? null;
$Obtiene_Info_Necesaria = $data['Obtiene_Info_Necesaria'] ?? null;
$Conocimiento_Producto = $data['Conocimiento_Producto'] ?? null;
$Capacidad_Diagnostico = $data['Capacidad_Diagnostico'] ?? null;
$Despedida_Anuncio_Portal = $data['Despedida_Anuncio_Portal'] ?? null;
$Derivacion_Encuesta = $data['Derivacion_Encuesta'] ?? null;
$Problema_Resuelto_Efectivamente = $data['Problema_Resuelto_Efectivamente'] ?? null;
$Solucion_Clara_Facil_Entender = $data['Solucion_Clara_Facil_Entender'] ?? null;
$Gestiona_Ticket = $data['Gestiona_Ticket'] ?? null;
$duracion_llamada_segundos = $data['duracion_llamada_segundos'] ?? null; // Duración en segundos


// Validaciones básicas de los campos obligatorios
if (empty($id_agente_evaluado) || empty($fecha_evaluacion) || empty($SACWH) || is_null($Saludo) ||
    is_null($Escucha_Activa) || is_null($Empatia) || is_null($Tono_Voz_Adecuado) ||
    is_null($Obtiene_Info_Necesaria) || is_null($Conocimiento_Producto) ||
    is_null($Capacidad_Diagnostico) || is_null($Despedida_Anuncio_Portal) ||
    is_null($Derivacion_Encuesta) || is_null($Problema_Resuelto_Efectivamente) ||
    is_null($Solucion_Clara_Facil_Entender) || is_null($Gestiona_Ticket) ||
    is_null($duracion_llamada_segundos)) {
    $response['message'] = 'Faltan campos obligatorios o los valores son inválidos para la evaluación de llamada.';
    echo json_encode($response);
    $conn->close();
    exit;
}

// Validar que las puntuaciones estén dentro del rango 0, 50, 100
$score_fields = [
    $Saludo, $Escucha_Activa, $Empatia, $Tono_Voz_Adecuado, $Obtiene_Info_Necesaria,
    $Conocimiento_Producto, $Capacidad_Diagnostico, $Despedida_Anuncio_Portal,
    $Derivacion_Encuesta, $Problema_Resuelto_Efectivamente, $Solucion_Clara_Facil_Entender,
    $Gestiona_Ticket
];
foreach ($score_fields as $field_value) {
    // Asegurarse de que el valor es numérico y está en el array de valores permitidos
    if (!is_numeric($field_value) || !in_array((int)$field_value, [0, 50, 100])) {
        $response['message'] = 'Las puntuaciones de la rúbrica deben ser 0, 50 o 100.';
        echo json_encode($response);
        $conn->close();
        exit;
    }
}

// Validar Duración (solo debe ser un número positivo)
if (!is_numeric($duracion_llamada_segundos) || $duracion_llamada_segundos < 0) {
    $response['message'] = 'La duración de la llamada es inválida. Debe ser un número positivo en segundos.';
    echo json_encode($response);
    $conn->close();
    exit;
}

try {
    // Preparar la consulta SQL para insertar la evaluación de llamada
    $sql = "INSERT INTO evaluaciones_llamadas (
                id_agente_evaluado, id_evaluador, fecha_evaluacion, SACWH,
                Saludo, Escucha_Activa, Empatia, Tono_Voz_Adecuado,
                Obtiene_Info_Necesaria, Conocimiento_Producto, Capacidad_Diagnostico,
                Despedida_Anuncio_Portal, Derivacion_Encuesta, Problema_Resuelto_Efectivamente,
                Solucion_Clara_Facil_Entender, Gestiona_Ticket, duracion_llamada_segundos,
                comentarios_adicionales
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    if ($stmt = $conn->prepare($sql)) {
        // "iisssiiiiiiiiiiiis" -> tipos de datos para bind_param
        // i: integer, s: string
        $stmt->bind_param("iisssiiiiiiiiiiiis",
            $id_agente_evaluado,
            $evaluador_id,
            $fecha_evaluacion,
            $SACWH, // Nuevo campo
            $Saludo,
            $Escucha_Activa,
            $Empatia,
            $Tono_Voz_Adecuado,
            $Obtiene_Info_Necesaria,
            $Conocimiento_Producto,
            $Capacidad_Diagnostico,
            $Despedida_Anuncio_Portal,
            $Derivacion_Encuesta,
            $Problema_Resuelto_Efectivamente,
            $Solucion_Clara_Facil_Entender,
            $Gestiona_Ticket,
            $duracion_llamada_segundos,
            $comentarios_adicionales
        );

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Evaluación de llamada registrada exitosamente.';
            $response['id_evaluacion_llamada'] = $stmt->insert_id;
        } else {
            $response['message'] = 'Error al registrar la evaluación de llamada: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $response['message'] = 'Error al preparar la consulta: ' . $conn->error;
    }
} catch (Exception $e) {
    $response['message'] = 'Excepción al registrar evaluación de llamada: ' . $e->getMessage();
}

$conn->close();
echo json_encode($response);
?>
