<?php
/**
 * ============================================================
 *  ARCHIVO: registrar.php
 *  DESCRIPCIÓN: Controlador principal del CRUD.
 *               Recibe peticiones POST desde script.js vía Fetch.
 *               Usa switch($accion) para dirigir cada operación.
 *               Siempre retorna JSON limpio (sin texto extra).
 * ============================================================
 */

// ── 1. Cabecera JSON: siempre lo primero ──────────────────────
header("Content-Type: application/json; charset=utf-8");

// ── 2. Solo se acepta método POST ────────────────────────────
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["success" => false, "message" => "Método no permitido."]);
    exit;
}

// ── 3. Cargamos los modelos ───────────────────────────────────
require_once __DIR__ . "/Modelo/conexion.php";
require_once __DIR__ . "/Modelo/Productos.php";

// ── 4. Leemos la acción que nos envió el formulario ───────────
$accion = trim($_POST["Accion"] ?? "");

// ── 5. Switch principal — una rama por cada operación CRUD ────
switch ($accion) {

    // ══════════════════════════════════════════════════════════
    //  CASO: Guardar — Inserta un producto nuevo
    // ══════════════════════════════════════════════════════════
    case "Guardar":

        // Creamos el objeto y cargamos los datos del formulario
        $p = new Producto();
        $p->setCodigo(  $_POST["codigo"]   ?? "");
        $p->setProducto($_POST["producto"] ?? "");
        $p->setPrecio(  $_POST["precio"]   ?? 0);
        $p->setCantidad($_POST["cantidad"] ?? 0);

        // Validamos (false = es inserción, cantidad mínima 1)
        if (!$p->validar(false)) {
            echo json_encode([
                "success" => false,
                "message" => "Errores de validación.",
                "errors"  => $p->getErrores(),
                "accion"  => "Guardar"
            ]);
            exit;
        }

        // Intentamos guardar en BD
        $nuevoId = $p->guardar();

        if ($nuevoId > 0) {
            echo json_encode([
                "success" => true,
                "message" => "Producto guardado correctamente.",
                "id"      => $nuevoId,
                "accion"  => "Guardar"
            ]);
        } else {
            echo json_encode([
                "success" => false,
                "message" => "No se pudo guardar el producto.",
                "accion"  => "Guardar"
            ]);
        }
        break;

    // ══════════════════════════════════════════════════════════
    //  CASO: Modificar — Actualiza un producto existente
    // ══════════════════════════════════════════════════════════
    case "Modificar":

        $p = new Producto();
        $p->setId(      $_POST["id"]       ?? 0);
        $p->setCodigo(  $_POST["codigo"]   ?? "");
        $p->setProducto($_POST["producto"] ?? "");
        $p->setPrecio(  $_POST["precio"]   ?? 0);
        $p->setCantidad($_POST["cantidad"] ?? 0);

        // Validamos (true = es edición, cantidad puede ser 0)
        if (!$p->validar(true)) {
            echo json_encode([
                "success" => false,
                "message" => "Errores de validación.",
                "errors"  => $p->getErrores(),
                "accion"  => "Modificar"
            ]);
            exit;
        }

        // ID debe ser válido
        if ($p->getId() <= 0) {
            echo json_encode([
                "success" => false,
                "message" => "ID de producto inválido para edición.",
                "accion"  => "Modificar"
            ]);
            exit;
        }

        $filas = $p->editar();

        if ($filas > 0) {
            echo json_encode([
                "success" => true,
                "message" => "Producto actualizado correctamente.",
                "accion"  => "Modificar"
            ]);
        } else {
            echo json_encode([
                "success" => false,
                "message" => "No se encontró el producto o no hubo cambios.",
                "accion"  => "Modificar"
            ]);
        }
        break;

    // ══════════════════════════════════════════════════════════
    //  CASO: Buscar — Busca productos por código o nombre
    // ══════════════════════════════════════════════════════════
    case "Buscar":

        $termino    = $_POST["termino"] ?? "";
        $resultados = Producto::buscar($termino);

        echo json_encode([
            "success"  => true,
            "datos"    => $resultados,
            "total"    => count($resultados),
            "accion"   => "Buscar"
        ]);
        break;

    // ══════════════════════════════════════════════════════════
    //  CASO: Listar — Trae todos los productos para la tabla
    // ══════════════════════════════════════════════════════════
    case "Listar":

        $productos = Producto::listarTodos();

        echo json_encode([
            "success" => true,
            "datos"   => $productos,
            "accion"  => "Listar"
        ]);
        break;

    // ══════════════════════════════════════════════════════════
    //  CASO: Eliminar — Borra un producto por ID (reto extra)
    // ══════════════════════════════════════════════════════════
    case "Eliminar":

        $id = intval($_POST["id"] ?? 0);

        if ($id <= 0) {
            echo json_encode([
                "success" => false,
                "message" => "ID inválido para eliminar.",
                "accion"  => "Eliminar"
            ]);
            exit;
        }

        $filas = DB::updateSeguro(
            "DELETE FROM productos WHERE id = :id",
            [":id" => $id]
        );

        echo json_encode([
            "success" => $filas > 0,
            "message" => $filas > 0
                ? "Producto eliminado correctamente."
                : "No se encontró el producto.",
            "accion"  => "Eliminar"
        ]);
        break;

    // ══════════════════════════════════════════════════════════
    //  DEFAULT — Acción no reconocida
    // ══════════════════════════════════════════════════════════
    default:
        echo json_encode([
            "success" => false,
            "message" => "Acción no reconocida: " . htmlspecialchars($accion)
        ]);
        break;
}
