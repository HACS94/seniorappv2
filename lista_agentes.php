<?php
// lista_agentes.php

// Inicia sesión y verifica si el usuario está autenticado
// Si no está autenticado, redirige al login
require_once 'includes/init.php'; // Incluye el archivo de inicialización para DB y sesión

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Asegúrate de que esta ruta es correcta
    exit;
}

// La conexión $conn ya debería estar disponible desde includes/init.php

$agentes_activos = []; // Inicializa un array para almacenar los agentes activos
$agentes_inactivos = []; // Inicializa un array para almacenar los agentes inactivos

// Consulta para obtener todos los agentes activos
$sql_activos = "SELECT id_agente, nombre_agente, fecha_registro, estado FROM agentes WHERE estado = 'activo' ORDER BY nombre_agente ASC";
$result_activos = $conn->query($sql_activos);

if ($result_activos) {
    if ($result_activos->num_rows > 0) {
        while($row = $result_activos->fetch_assoc()) {
            $agentes_activos[] = $row;
        }
    }
    $result_activos->free();
} else {
    error_log("Error al ejecutar la consulta de agentes activos en lista_agentes.php: " . $conn->error);
    die("Ocurrió un error al cargar la lista de agentes activos. Por favor, inténtalo de nuevo más tarde.");
}

// Consulta para obtener todos los agentes inactivos
$sql_inactivos = "SELECT id_agente, nombre_agente, fecha_registro, estado FROM agentes WHERE estado = 'inactivo' ORDER BY nombre_agente ASC";
$result_inactivos = $conn->query($sql_inactivos);

if ($result_inactivos) {
    if ($result_inactivos->num_rows > 0) {
        while($row = $result_inactivos->fetch_assoc()) {
            $agentes_inactivos[] = $row;
        }
    }
    $result_inactivos->free();
} else {
    error_log("Error al ejecutar la consulta de agentes inactivos en lista_agentes.php: " . $conn->error);
    die("Ocurrió un error al cargar la lista de agentes inactivos. Por favor, inténtalo de nuevo más tarde.");
}

// Cierra la conexión a la base de datos
$conn->close();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Agentes - Seniorapp</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Estilos adicionales si fueran necesarios para la tabla */
        .table-responsive {
            margin-top: 1.5rem;
        }
        .table-dark {
            --bs-table-bg: var(--color-sidebar-bg); /* Fondo de tabla oscuro */
            --bs-table-color: var(--color-text-light); /* Color de texto claro */
            --bs-table-border-color: rgba(255, 255, 255, 0.1); /* Bordes más sutiles */
        }
        .table-dark th {
            color: var(--color-text-muted);
        }
        .table-dark tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.05); /* Ligeramente más claro al pasar el mouse */
        }
        /* Estilos para el modal personalizado */
        .custom-modal-content {
            background-color: var(--color-sidebar-bg);
            color: var(--color-text-light);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .custom-modal-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .custom-modal-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        .custom-modal-header .btn-close {
            filter: invert(1); /* Para que la 'x' sea blanca en fondo oscuro */
        }
        /* Estilos para mensajes de feedback */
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
        .small-table-container {
            margin-top: 3rem;
            padding: 1.5rem;
            background-color: var(--color-sidebar-bg);
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        .small-table-container h4 {
            color: var(--color-text-light);
            margin-bottom: 1.5rem;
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
                <h1>Lista de Agentes</h1>
                <p>Aquí se muestran todos los agentes registrados en el sistema.</p>

                <div class="d-flex justify-content-end mb-3">
                    <!-- Botón para abrir el modal de registro de agente -->
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#registerAgentModal">
                        <i class="fas fa-user-plus me-2"></i> Registrar Nuevo Agente
                    </button>
                </div>

                <div id="feedbackMessage" class="feedback-message" role="alert"></div>

                <!-- Tabla de Agentes Activos -->
                <h3 class="text-white mt-4 mb-3">Agentes Activos</h3>
                <div class="table-responsive">
                    <table class="table table-dark table-striped table-hover">
                        <thead>
                            <tr>
                                <th scope="col">Anexo (ID)</th>
                                <th scope="col">Nombre del Agente</th>
                                <th scope="col">Fecha de Registro</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="agentsTableBodyActive">
                            <?php if (!empty($agentes_activos)): ?>
                                <?php foreach ($agentes_activos as $agente): ?>
                                    <tr id="agent-row-<?php echo htmlspecialchars($agente['id_agente']); ?>">
                                        <td><?php echo htmlspecialchars($agente['id_agente']); ?></td>
                                        <td><?php echo htmlspecialchars($agente['nombre_agente']); ?></td>
                                        <td><?php echo htmlspecialchars($agente['fecha_registro']); ?></td>
                                        <td>
                                            <span class="badge bg-success">
                                                <?php echo htmlspecialchars(ucfirst($agente['estado'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-danger btn-sm deactivate-agent-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#confirmDeactivateModal"
                                                    data-id="<?php echo htmlspecialchars($agente['id_agente']); ?>"
                                                    data-name="<?php echo htmlspecialchars($agente['nombre_agente']); ?>">
                                                <i class="fas fa-user-slash"></i> Desactivar
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <!-- La fila de "No hay agentes" se gestionará dinámicamente con JS -->
                            <tr id="no-active-agents-row" style="display: none;">
                                <td colspan="5">No hay agentes activos registrados.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Tabla de Agentes Inactivos -->
                <div class="small-table-container">
                    <h4 class="text-white mb-3">Agentes Inactivos</h4>
                    <div class="table-responsive">
                        <table class="table table-dark table-striped table-hover table-sm">
                            <thead>
                                <tr>
                                    <th scope="col">Anexo (ID)</th>
                                    <th scope="col">Nombre del Agente</th>
                                    <th scope="col">Fecha de Registro</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="agentsTableBodyInactive">
                                <?php if (!empty($agentes_inactivos)): ?>
                                    <?php foreach ($agentes_inactivos as $agente): ?>
                                        <tr id="agent-row-inactive-<?php echo htmlspecialchars($agente['id_agente']); ?>">
                                            <td><?php echo htmlspecialchars($agente['id_agente']); ?></td>
                                            <td><?php echo htmlspecialchars($agente['nombre_agente']); ?></td>
                                            <td><?php echo htmlspecialchars($agente['fecha_registro']); ?></td>
                                            <td>
                                                <span class="badge bg-danger">
                                                    <?php echo htmlspecialchars(ucfirst($agente['estado'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <!-- Botón para activar agente (futura funcionalidad) -->
                                                <button class="btn btn-success btn-sm activate-agent-btn"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#confirmActivateModal"
                                                        data-id="<?php echo htmlspecialchars($agente['id_agente']); ?>"
                                                        data-name="<?php echo htmlspecialchars($agente['nombre_agente']); ?>">
                                                    <i class="fas fa-user-check"></i> Activar
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                            <?php endif; ?>
                            <!-- La fila de "No hay agentes" se gestionará dinámicamente con JS -->
                            <tr id="no-inactive-agents-row" style="display: none;">
                                <td colspan="5">No hay agentes inactivos registrados.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    <!-- Modal de Confirmación de Desactivación -->
    <div class="modal fade" id="confirmDeactivateModal" tabindex="-1" aria-labelledby="confirmDeactivateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content custom-modal-content">
                <div class="modal-header custom-modal-header">
                    <h5 class="modal-title" id="confirmDeactivateModalLabel">Confirmar Desactivación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    ¿Estás seguro de que deseas **desactivar** al agente <strong id="agentNameToDeactivate"></strong> (ID: <span id="agentIdToDeactivate"></span>)?
                    Un agente desactivado no aparecerá en las listas de selección, pero sus datos históricos se conservarán.
                </div>
                <div class="modal-footer custom-modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="confirmDeactivateBtn">Desactivar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Nuevo Modal para Registrar Agente -->
    <div class="modal fade" id="registerAgentModal" tabindex="-1" aria-labelledby="registerAgentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content custom-modal-content">
                <div class="modal-header custom-modal-header">
                    <h5 class="modal-title" id="registerAgentModalLabel">Registrar Nuevo Agente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="registerAgentForm">
                        <div class="mb-3">
                            <label for="agentIdInput" class="form-label">ID del Agente (Anexo):</label>
                            <input type="number" class="form-control bg-dark text-white border-secondary" id="agentIdInput" name="id_agente" required placeholder="Ej: 1001" min="1">
                        </div>
                        <div class="mb-3">
                            <label for="agentNameInput" class="form-label">Nombre del Agente:</label>
                            <input type="text" class="form-control bg-dark text-white border-secondary" id="agentNameInput" name="nombre_agente" required placeholder="Ej: Juan Pérez">
                        </div>
                        <div class="mb-3">
                            <label for="agentStatusInput" class="form-label">Estado:</label>
                            <select class="form-select bg-dark text-white border-secondary" id="agentStatusInput" name="estado" required>
                                <option value="activo" selected>Activo</option>
                                <option value="inactivo">Inactivo</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Registrar Agente</button>
                    </form>
                    <div id="registerAgentFeedback" class="feedback-message mt-3" role="alert"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Confirmación de Activación (Nuevo) -->
    <div class="modal fade" id="confirmActivateModal" tabindex="-1" aria-labelledby="confirmActivateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content custom-modal-content">
                <div class="modal-header custom-modal-header">
                    <h5 class="modal-title" id="confirmActivateModalLabel">Confirmar Activación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    ¿Estás seguro de que deseas **activar** al agente <strong id="agentNameToActivate"></strong> (ID: <span id="agentIdToActivate"></span>)?
                    El agente volverá a aparecer en las listas de selección activas.
                </div>
                <div class="modal-footer custom-modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="confirmActivateBtn">Activar</button>
                </div>
            </div>
        </div>
    </div>


    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>

    <script>
        // =================================================================================================
        // SECCIÓN JAVASCRIPT: LÓGICA PARA DESACTIVAR AGENTES (SOFT DELETE)
        // =================================================================================================

        const confirmDeactivateModal = document.getElementById('confirmDeactivateModal');
        const confirmDeactivateBtn = document.getElementById('confirmDeactivateBtn');
        const agentIdToDeactivateSpan = document.getElementById('agentIdToDeactivate');
        const agentNameToDeactivateStrong = document.getElementById('agentNameToDeactivate');
        const feedbackMessageDiv = document.getElementById('feedbackMessage'); // Para mensajes generales de la página

        let agentIdToDeactivate = null; // Variable para almacenar el ID del agente a desactivar

        // Escuchar el evento 'show.bs.modal' del modal de Bootstrap para desactivación
        confirmDeactivateModal.addEventListener('show.bs.modal', function (event) {
            // event.relatedTarget es el elemento que activó el modal (el botón "Desactivar")
            // Si el modal se abre programáticamente sin un relatedTarget, este será null.
            // Por eso, es importante asegurar que el botón se pase correctamente.
            const button = event.relatedTarget;
            if (button) { // Solo si el botón existe
                agentIdToDeactivate = button.getAttribute('data-id');
                const agentName = button.getAttribute('data-name');

                agentIdToDeactivateSpan.textContent = agentIdToDeactivate;
                agentNameToDeactivateStrong.textContent = agentName;
            }
        });

        // Manejar el clic en el botón de confirmación dentro del modal de desactivación
        confirmDeactivateBtn.addEventListener('click', async function() {
            const modal = bootstrap.Modal.getInstance(confirmDeactivateModal);
            modal.hide();

            showFeedback(feedbackMessageDiv, 'Procesando desactivación...', 'info');

            try {
                const response = await fetch('api/update_agent_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id_agente=${encodeURIComponent(agentIdToDeactivate)}&estado=inactivo`
                });

                const result = await response.json();

                if (result.success) {
                    showFeedback(feedbackMessageDiv, result.message, 'success');
                    const rowToUpdate = document.getElementById(`agent-row-${agentIdToDeactivate}`);
                    if (rowToUpdate) {
                        rowToUpdate.remove(); // Eliminar de la tabla de activos

                        // Añadir a la tabla de inactivos
                        const agentsTableBodyInactive = document.getElementById('agentsTableBodyInactive');
                        // No es necesario eliminar la fila 'no-inactive-agents-row' aquí,
                        // la función checkAndToggleNoAgentsRow se encargará de su visibilidad.

                        const newInactiveRow = `
                            <tr id="agent-row-inactive-${agentIdToDeactivate}">
                                <td>${htmlspecialchars(agentIdToDeactivate)}</td>
                                <td>${htmlspecialchars(agentNameToDeactivateStrong.textContent)}</td>
                                <td>${htmlspecialchars(new Date().toISOString().slice(0, 10))}</td> <!-- Fecha actual -->
                                <td><span class="badge bg-danger">Inactivo</span></td>
                                <td>
                                    <button class="btn btn-success btn-sm activate-agent-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#confirmActivateModal"
                                            data-id="${htmlspecialchars(agentIdToDeactivate)}"
                                            data-name="${htmlspecialchars(agentNameToDeactivateStrong.textContent)}">
                                        <i class="fas fa-user-check"></i> Activar
                                    </button>
                                </td>
                            </tr>
                        `;
                        agentsTableBodyInactive.insertAdjacentHTML('beforeend', newInactiveRow);
                    }
                    checkAndToggleNoAgentsRow('active'); // Verificar la tabla de activos
                    checkAndToggleNoAgentsRow('inactive'); // Verificar la tabla de inactivos
                } else {
                    showFeedback(feedbackMessageDiv, result.message, 'error');
                }
            } catch (error) {
                console.error('Error al desactivar agente:', error);
                showFeedback(feedbackMessageDiv, 'Ocurrió un error al intentar desactivar el agente. Inténtalo de nuevo.', 'error');
            }
        });

        // =================================================================================================
        // SECCIÓN JAVASCRIPT: LÓGICA PARA REGISTRAR NUEVOS AGENTES (MODAL AJAX)
        // =================================================================================================

        const registerAgentModal = document.getElementById('registerAgentModal');
        const registerAgentForm = document.getElementById('registerAgentForm');
        const registerAgentFeedbackDiv = document.getElementById('registerAgentFeedback'); // Para mensajes del modal de registro
        const agentsTableBodyActive = document.getElementById('agentsTableBodyActive'); // Referencia al tbody de la tabla de activos
        const agentsTableBodyInactive = document.getElementById('agentsTableBodyInactive'); // Referencia al tbody de la tabla de inactivos


        registerAgentForm.addEventListener('submit', async function(event) {
            event.preventDefault(); // Evitar el envío tradicional del formulario

            const formData = new FormData(this);
            const data = {};
            formData.forEach((value, key) => {
                data[key] = value;
            });

            showFeedback(registerAgentFeedbackDiv, 'Registrando agente...', 'info');

            try {
                const response = await fetch('api/create_agent.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json' // Importante para enviar JSON
                    },
                    body: JSON.stringify(data) // Convertir los datos a JSON
                });

                const result = await response.json();

                if (result.success) {
                    showFeedback(registerAgentFeedbackDiv, result.message, 'success');
                    registerAgentForm.reset(); // Limpiar el formulario

                    // Cerrar el modal después de un breve retraso para que el usuario vea el mensaje
                    setTimeout(() => {
                        const modalInstance = bootstrap.Modal.getInstance(registerAgentModal);
                        modalInstance.hide();
                    }, 1500); // Cierra después de 1.5 segundos

                    // Añadir el nuevo agente a la tabla dinámicamente según su estado
                    if (result.agent) {
                        const newRow = `
                            <tr id="agent-row-${result.agent.id_agente}">
                                <td>${htmlspecialchars(result.agent.id_agente)}</td>
                                <td>${htmlspecialchars(result.agent.nombre_agente)}</td>
                                <td>${htmlspecialchars(result.agent.fecha_registro)}</td>
                                <td>
                                    <span class="badge ${result.agent.estado === 'activo' ? 'bg-success' : 'bg-danger'}">
                                        ${htmlspecialchars(ucfirst(result.agent.estado))}
                                    </span>
                                </td>
                                <td>
                                    ${result.agent.estado === 'activo' ? `
                                        <button class="btn btn-danger btn-sm deactivate-agent-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#confirmDeactivateModal"
                                                data-id="${htmlspecialchars(result.agent.id_agente)}"
                                                data-name="${htmlspecialchars(result.agent.nombre_agente)}">
                                            <i class="fas fa-user-slash"></i> Desactivar
                                        </button>` : `
                                        <button class="btn btn-success btn-sm activate-agent-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#confirmActivateModal"
                                                data-id="${htmlspecialchars(result.agent.id_agente)}"
                                                data-name="${htmlspecialchars(result.agent.nombre_agente)}">
                                            <i class="fas fa-user-check"></i> Activar
                                        </button>`
                                    }
                                </td>
                            </tr>
                        `;
                        if (result.agent.estado === 'activo') {
                            agentsTableBodyActive.insertAdjacentHTML('beforeend', newRow);
                        } else {
                            agentsTableBodyInactive.insertAdjacentHTML('beforeend', newRow);
                        }
                        // Después de añadir la fila, verificamos ambas tablas
                        checkAndToggleNoAgentsRow('active');
                        checkAndToggleNoAgentsRow('inactive');
                    }

                } else {
                    showFeedback(registerAgentFeedbackDiv, result.message, 'error');
                }
            } catch (error) {
                console.error('Error al registrar agente:', error);
                showFeedback(registerAgentFeedbackDiv, 'Ocurrió un error al intentar registrar el agente. Inténtalo de nuevo.', 'error');
            }
        });

        // =================================================================================================
        // SECCIÓN JAVASCRIPT: LÓGICA PARA ACTIVAR AGENTES (SOFT DELETE) - NUEVA FUNCIONALIDAD
        // =================================================================================================

        const confirmActivateModal = document.getElementById('confirmActivateModal');
        const confirmActivateBtn = document.getElementById('confirmActivateBtn');
        const agentIdToActivateSpan = document.getElementById('agentIdToActivate');
        const agentNameToActivateStrong = document.getElementById('agentNameToActivate');

        let agentIdToActivate = null; // Variable para almacenar el ID del agente a activar

        // Escuchar el evento 'show.bs.modal' del modal de Bootstrap para activación
        confirmActivateModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (button) { // Solo si el botón existe
                agentIdToActivate = button.getAttribute('data-id');
                const agentName = button.getAttribute('data-name');

                agentIdToActivateSpan.textContent = agentIdToActivate;
                agentNameToActivateStrong.textContent = agentName;
            }
        });

        // Manejar el clic en el botón de confirmación dentro del modal de activación
        confirmActivateBtn.addEventListener('click', async function() {
            const modal = bootstrap.Modal.getInstance(confirmActivateModal);
            modal.hide();

            showFeedback(feedbackMessageDiv, 'Procesando activación...', 'info');

            try {
                const response = await fetch('api/update_agent_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id_agente=${encodeURIComponent(agentIdToActivate)}&estado=activo`
                });

                const result = await response.json();

                if (result.success) {
                    showFeedback(feedbackMessageDiv, result.message, 'success');
                    const rowToUpdate = document.getElementById(`agent-row-inactive-${agentIdToActivate}`);
                    if (rowToUpdate) {
                        rowToUpdate.remove(); // Eliminar de la tabla de inactivos

                        // Añadir a la tabla de activos
                        const agentsTableBodyActive = document.getElementById('agentsTableBodyActive');
                        // No es necesario eliminar la fila 'no-active-agents-row' aquí,
                        // la función checkAndToggleNoAgentsRow se encargará de su visibilidad.

                        const newActiveRow = `
                            <tr id="agent-row-${agentIdToActivate}">
                                <td>${htmlspecialchars(agentIdToActivate)}</td>
                                <td>${htmlspecialchars(agentNameToActivateStrong.textContent)}</td>
                                <td>${htmlspecialchars(new Date().toISOString().slice(0, 10))}</td> <!-- Fecha actual -->
                                <td><span class="badge bg-success">Activo</span></td>
                                <td>
                                    <button class="btn btn-danger btn-sm deactivate-agent-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#confirmDeactivateModal"
                                            data-id="${htmlspecialchars(agentIdToActivate)}"
                                            data-name="${htmlspecialchars(agentNameToActivateStrong.textContent)}">
                                        <i class="fas fa-user-slash"></i> Desactivar
                                    </button>
                                </td>
                            </tr>
                        `;
                        agentsTableBodyActive.insertAdjacentHTML('beforeend', newActiveRow);
                    }
                    checkAndToggleNoAgentsRow('active'); // Verificar la tabla de activos
                    checkAndToggleNoAgentsRow('inactive'); // Verificar la tabla de inactivos
                } else {
                    showFeedback(feedbackMessageDiv, result.message, 'error');
                }
            } catch (error) {
                console.error('Error al activar agente:', error);
                showFeedback(feedbackMessageDiv, 'Ocurrió un error al intentar activar el agente. Inténtalo de nuevo.', 'error');
            }
        });


        // Función general para mostrar mensajes de feedback (ahora requiere el elemento div)
        function showFeedback(element, message, type) {
            element.textContent = message;
            element.className = `feedback-message ${type}`; // Limpia clases anteriores y añade la nueva
            element.style.display = 'block';

            // Ocultar el mensaje después de 5 segundos
            setTimeout(() => {
                element.style.display = 'none';
            }, 5000);
        }

        // Función para escapar HTML, ya que insertamos HTML dinámicamente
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

        // Función para capitalizar la primera letra (útil para el estado)
        function ucfirst(str) {
            return str.charAt(0).toUpperCase() + str.slice(1);
        }

        // Función para verificar si la tabla de agentes (activos o inactivos) está vacía y mostrar/ocultar el mensaje
        function checkAndToggleNoAgentsRow(tableType) {
            let tableBody;
            let noAgentsRowId;
            let colspanValue;
            let messageText;

            if (tableType === 'active') {
                tableBody = document.getElementById('agentsTableBodyActive');
                noAgentsRowId = 'no-active-agents-row';
                colspanValue = 5;
                messageText = 'No hay agentes activos registrados.';
            } else if (tableType === 'inactive') {
                tableBody = document.getElementById('agentsTableBodyInactive');
                noAgentsRowId = 'no-inactive-agents-row';
                colspanValue = 5;
                messageText = 'No hay agentes inactivos registrados.';
            } else {
                return; // Tipo de tabla no válido
            }

            let noAgentsRow = document.getElementById(noAgentsRowId);

            // Contar solo las filas de agentes visibles (excluyendo el propio mensaje "no hay agentes")
            const visibleAgentRows = Array.from(tableBody.children).filter(row =>
                !row.id.includes('no-agents-row') && row.style.display !== 'none'
            );

            if (visibleAgentRows.length === 0) {
                // Si no hay filas de agentes visibles, asegurar que el mensaje esté visible
                if (!noAgentsRow) {
                    // Si la fila del mensaje no existe, la creamos y la añadimos
                    noAgentsRow = document.createElement('tr');
                    noAgentsRow.id = noAgentsRowId;
                    noAgentsRow.innerHTML = `<td colspan="${colspanValue}">${messageText}</td>`;
                    tableBody.appendChild(noAgentsRow);
                }
                noAgentsRow.style.display = ''; // Asegurarse de que esté visible
            } else {
                // Si hay filas de agentes visibles, ocultar el mensaje
                if (noAgentsRow) {
                    noAgentsRow.style.display = 'none'; // Ocultarlo
                }
            }
        }


        // Inicializar la comprobación de las filas "No hay agentes" al cargar la página
        document.addEventListener('DOMContentLoaded', () => {
            checkAndToggleNoAgentsRow('active');
            checkAndToggleNoAgentsRow('inactive');
        });

        // Delegación de eventos para los botones de desactivación (en la tabla de activos)
        document.getElementById('agentsTableBodyActive').addEventListener('click', function(event) {
            if (event.target.classList.contains('deactivate-agent-btn') || event.target.closest('.deactivate-agent-btn')) {
                const button = event.target.closest('.deactivate-agent-btn');
                // Al abrir el modal programáticamente, pasamos el 'button' como relatedTarget
                const modalInstance = new bootstrap.Modal(confirmDeactivateModal, {
                    relatedTarget: button
                });
                modalInstance.show();
            }
        });

        // Delegación de eventos para los botones de activación (en la tabla de inactivos)
        document.getElementById('agentsTableBodyInactive').addEventListener('click', function(event) {
            if (event.target.classList.contains('activate-agent-btn') || event.target.closest('.activate-agent-btn')) {
                const button = event.target.closest('.activate-agent-btn');
                // Al abrir el modal programáticamente, pasamos el 'button' como relatedTarget
                const modalInstance = new bootstrap.Modal(confirmActivateModal, {
                    relatedTarget: button
                });
                modalInstance.show();
            }
        });

        // =================================================================================================
        // CORRECCIÓN GENERAL PARA EL BACKDROP PERSISTENTE DE MODALES
        // Escucha el evento 'hidden.bs.modal' en el documento.
        // Cuando un modal se oculta completamente, asegura que el backdrop y la clase modal-open se eliminen.
        // =================================================================================================
        document.addEventListener('hidden.bs.modal', function () {
            const backdrops = document.querySelectorAll('.modal-backdrop');
            backdrops.forEach(backdrop => backdrop.remove());
            document.body.classList.remove('modal-open');
            document.body.style.overflow = ''; // Restablece el overflow del body
        });

    </script>
</body>
</html>