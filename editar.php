<?php
/**
 * ============================================================
 *  ARCHIVO: editar.php
 *  DESCRIPCIÓN: Consulta UN producto por su ID y lo devuelve
 *               en JSON para que script.js llene el formulario.
 * ============================================================
 */

// ── 1. Cabecera JSON al inicio ──────
header("Content-Type: application/json; charset=utf-8");

// ── 2. Solo aceptamos POST ────────────────────────────────────
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["success" => false, "message" => "Método no permitido."]);
    exit;
}

// ── 3. Cargamos la conexión ───────────────────────────────────
require_once __DIR__ . "/Modelo/conexion.php";

// ── 4. Leemos y validamos el ID recibido ──────────────────────
//      intval() convierte a entero; si viene algo raro queda 0
$id = intval($_POST["id"] ?? 0);

if ($id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "ID inválido o no enviado."
    ]);
    exit;
}

// ── 5. Consultamos el producto con PDO (prepared statement) ───
try {
    $pdo  = DB::getConexion();
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = :id LIMIT 1");
    $stmt->bindParam(":id", $id, PDO::PARAM_INT);
    $stmt->execute();

    // fetch() (singular) trae solo UNA fila
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($producto) {
        // Producto encontrado → lo devolvemos al cliente
        echo json_encode([
            "success"  => true,
            "producto" => $producto   // { id, codigo, producto, precio, cantidad }
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Producto no encontrado con ID: $id"
        ]);
    }

} catch (PDOException $e) {
    error_log("editar.php error: " . $e->getMessage());
    echo json_encode([
        "success" => false,
        "message" => "Error interno al consultar el producto."
    ]);
}
