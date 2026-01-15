<?php
// ---------------------------------------------
// SEGURIDAD BÁSICA
// ---------------------------------------------
session_start();

// Habilitar reporte mínimo de errores
error_reporting(E_ALL & ~E_NOTICE);

// Evitar ejecución si no es POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Método no permitido.");
}

// ---------------------------------------------
// SANITIZACIÓN DE DATOS
// ---------------------------------------------
function limpiar($dato) {
    return htmlspecialchars(trim($dato), ENT_QUOTES, "UTF-8");
}

$nombre      = limpiar($_POST["nombre"] ?? "");
$email       = filter_var($_POST["email"], FILTER_SANITIZE_EMAIL);
$telefono    = limpiar($_POST["telefono"] ?? "");
$ultimo_anio = limpiar($_POST["ultimo_anio"] ?? "");
$diploma     = limpiar($_POST["diploma"] ?? "");
$certificado = limpiar($_POST["certificado_notas"] ?? "");
$pasaporte   = limpiar($_POST["pasaporte"] ?? "");

// Validar email real
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Correo electrónico inválido.");
}

// ---------------------------------------------
// RUTA SEGURA PARA DOCUMENTOS
// ---------------------------------------------
$uploadDir = __DIR__ . "/uploads/";

// Crear carpeta si no existe
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

// ---------------------------------------------
// FUNCIÓN SEGURA PARA ARCHIVOS
// ---------------------------------------------
function guardarArchivo($fieldName, $uploadDir) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]["error"] !== UPLOAD_ERR_OK) {
        return null; // No archivo subido
    }

    $fileTmp  = $_FILES[$fieldName]["tmp_name"];
    $fileName = basename($_FILES[$fieldName]["name"]);
    $fileSize = $_FILES[$fieldName]["size"];

    // Validar extensión permitida
    $extPermitidas = ["pdf", "jpg", "jpeg", "png"];
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if (!in_array($ext, $extPermitidas)) {
        die("Archivo no permitido: $fileName");
    }

    // Evitar archivos enormes
    if ($fileSize > 5 * 1024 * 1024) { // 5 MB
        die("El archivo $fileName es demasiado grande.");
    }

    // Crear nombre único
    $nuevoNombre = uniqid("doc_", true) . "." . $ext;

    // Mover a carpeta segura
    $destino = $uploadDir . $nuevoNombre;

    if (!move_uploaded_file($fileTmp, $destino)) {
        die("Error al subir el archivo $fileName.");
    }

    return $nuevoNombre;
}

// ---------------------------------------------
// GUARDAR ARCHIVOS
// ---------------------------------------------
$diplomaFile      = guardarArchivo("archivo_diploma", $uploadDir);
$certificadoFile  = guardarArchivo("archivo_certificado", $uploadDir);
$pasaporteFile    = guardarArchivo("archivo_pasaporte", $uploadDir);
$antecedentesFile = guardarArchivo("antecedentes", $uploadDir);

// ---------------------------------------------
// GUARDAR EN BASE DE DATOS (OPCIONAL)
// ---------------------------------------------
// EJEMPLO SEGURO CON PDO
/*
try {
    $pdo = new PDO("mysql:host=localhost;dbname=mi_bd;charset=utf8", "usuario", "pass");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("
        INSERT INTO enfermeras 
        (nombre, email, telefono, ultimo_anio, diploma, certificado_notas, pasaporte, archivo_diploma, archivo_certificado, archivo_pasaporte, antecedentes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $nombre, $email, $telefono, $ultimo_anio, $diploma, $certificado, $pasaporte,
        $diplomaFile, $certificadoFile, $pasaporteFile, $antecedentesFile
    ]);

} catch (Exception $e) {
    die('Error al guardar en la base de datos.');
}
*/

// ---------------------------------------------
// ÉXITO
// ---------------------------------------------
echo "Solicitud enviada exitosamente. ¡Gracias, $nombre!";
?>
