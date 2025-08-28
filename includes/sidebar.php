<?php
// includes/sidebar.php

// Este archivo contiene el código HTML para la barra lateral de navegación.
// Se asume que Bootstrap 5 y Font Awesome están cargados en la página principal.
?>

<div id="sidebar-wrapper" class="bg-dark border-end border-secondary">
    <div class="sidebar-heading bg-dark text-white border-bottom border-secondary py-4 text-center">
        <img src="https://placehold.co/100x100/343a40/ffffff?text=Logo" alt="Logo SeniorApp" class="img-fluid rounded-circle mb-2" style="max-width: 50px;">
        
    </div>
    <div class="list-group list-group-flush">
        <a href="index.php" class="list-group-item list-group-item-action bg-dark text-white border-bottom border-secondary py-3">
            <i class="fas fa-tachometer-alt me-2"></i> <span class="sidebar-text">Dashboard</span>
        </a>
        <a href="lista_agentes.php" class="list-group-item list-group-item-action bg-dark text-white border-bottom border-secondary py-3">
            <i class="fas fa-users me-2"></i> <span class="sidebar-text">Lista de Agentes</span>
        </a>
        <a href="registro_evaluacion.php" class="list-group-item list-group-item-action bg-dark text-white border-bottom border-secondary py-3">
            <i class="fas fa-file-alt me-2"></i> <span class="sidebar-text">Registrar Evaluación </span>
        </a>
      
        <a href="analisis_evaluaciones.php" class="list-group-item list-group-item-action bg-dark text-white border-bottom border-secondary py-3">
            <i class="fas fa-chart-bar me-2"></i> <span class="sidebar-text">Análisis de Evaluaciones</span>
        </a>
        <a href="evaluaciones_personales.php" class="list-group-item list-group-item-action bg-dark text-white border-bottom border-secondary py-3">
            <i class="fa-solid fa-rocket me-2"></i> <span class="sidebar-text">Evaluaciones Personales</span>
        </a>
        <a href="objetivos.php" class="list-group-item list-group-item-action bg-dark text-white border-bottom border-secondary py-3">
            <i class="fas fa-bullseye me-2"></i> <span class="sidebar-text">Gestión de Objetivos</span>
        </a>
    </div>

    <!-- Footer de la sidebar (ej. información de la versión, copyright) -->
    <div class="sidebar-footer text-center py-3 mt-auto">
        <ul class="list-group list-group-flush">
            <li class="list-group-item bg-dark text-white border-secondary">
                <i class="fas fa-info-circle me-2"></i> <span class="sidebar-text">SeniorApp v2.0</span>
            </li>
        </ul>
    </div>
</div>