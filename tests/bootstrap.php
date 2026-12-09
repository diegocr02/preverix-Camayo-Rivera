<?php
// Carga solo las reglas en código. Ninguna prueba abre la base de datos ni llama a la API de IA:
// db() no se invoca porque las funciones probadas reciben datos fijos escritos a mano.
require_once __DIR__ . '/../app/inc/plan.php';   // incluye auditor.php, verificador.php y util.php
