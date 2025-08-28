<?php
// api/get_active_agents.php

// =================================================================================================
// Endpoint PHP para obtener la lista de agentes activos desde la base de datos.
// Devuelve un JSON con id_agente y nombre_agente.
// =================================================================================================

header('Content-Type: application/json'); // Indicar que la respuesta será JSON
session_start();

// Verificar autenticación (opcional pero recomendado para APIs)
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['success' => false, 'message' => 'No autorizado.']);
    exit;
}

// Incluir el archivo de inicialización para la conexión a la base de datos
require_once '../includes/init.php'; // Ajusta la ruta si es necesario

$response = ['success' => false, 'message' => '', 'agents' => []];

try {
    // Consulta para obtener solo los agentes con estado 'activo'
    $sql = "SELECT id_agente, nombre_agente FROM agentes WHERE estado = 'activo' ORDER BY nombre_agente ASC";

    if ($result = $conn->query($sql)) {
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $response['agents'][] = $row;
            }
        }
        $response['success'] = true;
    } else {
        $response['message'] = 'Error al ejecutar la consulta: ' . $conn->error;
    }

} catch (Exception $e) {
    $response['message'] = 'Excepción al obtener agentes: ' . $e->getMessage();
}

$conn->close(); // Cerrar la conexión a la base de datos
echo json_encode($response);
?>
