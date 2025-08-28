<?php
// api/update_agent_status.php

// =================================================================================================
// Endpoint PHP para actualizar el estado de un agente (soft delete) en la base de datos.
// Recibe el ID del agente y el nuevo estado ('activo' o 'inactivo').
// =================================================================================================

header('Content-Type: application/json'); // Indicar que la respuesta será JSON
session_start();

// Verificar autenticación. Solo usuarios logueados pueden cambiar el estado de un agente.
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['success' => false, 'message' => 'No autorizado.']);
    exit;
}

// Incluir el archivo de inicialización para la conexión a la base de datos
require_once '../includes/init.php'; // Ajusta la ruta si es necesario

// Crear la conexión a la base de datos (ya manejada por init.php, pero se usa $conn)
// $conn ya está disponible aquí gracias a require_once 'init.php';

$response = ['success' => false, 'message' => ''];

// Verificar que la solicitud sea POST y que se hayan enviado los datos necesarios
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_agente']) && isset($_POST['estado'])) {
    $id_agente = $_POST['id_agente'];
    $estado = $_POST['estado'];

    // Validar que el ID del agente sea un número entero
    if (!filter_var($id_agente, FILTER_VALIDATE_INT)) {
        $response['message'] = 'ID de agente inválido.';
        echo json_encode($response);
        // Cerrar la conexión si init.php no lo hace automáticamente al final del script
        $conn->close();
        exit;
    }

    // Validar que el estado sea 'activo' o 'inactivo'
    if (!in_array($estado, ['activo', 'inactivo'])) {
        $response['message'] = 'Estado inválido. Debe ser "activo" o "inactivo".';
        echo json_encode($response);
        $conn->close();
        exit;
    }

    try {
        // Preparar la consulta SQL para actualizar el estado del agente
        $sql = "UPDATE agentes SET estado = ? WHERE id_agente = ?";

        if ($stmt = $conn->prepare($sql)) {
            // Vincular parámetros: 's' para string (estado), 'i' para integer (id_agente)
            $stmt->bind_param("si", $estado, $id_agente);

            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $response['success'] = true;
                    $response['message'] = 'Estado del agente actualizado exitosamente.';
                } else {
                    $response['message'] = 'No se encontró el agente o el estado ya era el mismo.';
                }
            } else {
                $response['message'] = 'Error al ejecutar la actualización: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $response['message'] = 'Error al preparar la consulta: ' . $conn->error;
        }
    } catch (Exception $e) {
        $response['message'] = 'Excepción al actualizar el estado del agente: ' . $e->getMessage();
    }
} else {
    $response['message'] = 'Solicitud inválida. Se requiere ID de agente y estado.';
}

$conn->close(); // Cerrar la conexión a la base de datos
echo json_encode($response);
?>