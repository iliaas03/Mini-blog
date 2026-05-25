<?php
session_start();
session_destroy(); // Borra todos los datos de la sesión
header('Location: ../login.php'); // Te devuelve al inicio de sesión
exit;