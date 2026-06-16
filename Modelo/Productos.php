<?php
/**
 * ============================================================
 *  ARCHIVO: Modelo/Productos.php
 *  DESCRIPCIÓN: Clase Producto — representa un producto y
 *               contiene la lógica de negocio para guardar,
 *               editar, buscar y listar en la BD.
 *  DEPENDE DE: Modelo/conexion.php (clase DB)
 * ============================================================
 */

require_once __DIR__ . "/conexion.php";

class Producto {

    // ── Propiedades que mapean las columnas de la tabla ───────
    private int    $id       = 0;
    private string $codigo   = "";
    private string $producto = "";
    private float  $precio   = 0.0;
    private int    $cantidad = 0;

    // Array que acumula errores de validación
    private array $errores = [];

    // ── Getters ───────────────────────────────────────────────
    public function getId():       int    { return $this->id; }
    public function getCodigo():   string { return $this->codigo; }
    public function getProducto(): string { return $this->producto; }
    public function getPrecio():   float  { return $this->precio; }
    public function getCantidad(): int    { return $this->cantidad; }
    public function getErrores():  array  { return $this->errores; }

    // ── Setters con sanitización básica ───────────
    public function setId(mixed $v):       void { $this->id       = (int)   $v; }
    public function setCodigo(mixed $v):   void { $this->codigo   = trim(htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8')); }
    public function setProducto(mixed $v): void { $this->producto = trim(htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8')); }
    public function setPrecio(mixed $v):   void { $this->precio   = (float) $v; }
    public function setCantidad(mixed $v): void { $this->cantidad = (int)   $v; }

    // ─────────────────────────────────────────────────────────
    //  validar($esEdicion)
    //  Verifica que los campos cumplan las reglas de negocio.
    // ─────────────────────────────────────────────────────────
    public function validar(bool $esEdicion = false): bool {
        $this->errores = []; // Limpia errores anteriores

        // Código no puede estar vacío
        if (empty($this->codigo)) {
            $this->errores[] = "El código del producto es obligatorio.";
        }

        // Nombre no puede estar vacío
        if (empty($this->producto)) {
            $this->errores[] = "El nombre del producto es obligatorio.";
        }

        // Precio debe ser positivo
        if ($this->precio <= 0) {
            $this->errores[] = "El precio debe ser mayor a 0.";
        }

        // Regla de negocio según la guía:
        // - Guardar nuevo → mínimo 1 unidad
        // - Editar existente → puede ser 0 (agotado)
        if (!$esEdicion && $this->cantidad < 1) {
            $this->errores[] = "Al registrar un producto nuevo debes tener al menos 1 unidad.";
        }
        if ($esEdicion && $this->cantidad < 0) {
            $this->errores[] = "La cantidad no puede ser negativa.";
        }

        return empty($this->errores);
    }

    // ─────────────────────────────────────────────────────────
    //  guardar()
    //  Inserta un producto nuevo en la BD.
    //  Retorna el ID generado o 0 si falla.
    // ─────────────────────────────────────────────────────────
    public function guardar(): int {
        $sql = "INSERT INTO productos (codigo, producto, precio, cantidad)
                VALUES (:codigo, :producto, :precio, :cantidad)";

        return DB::insertSeguro($sql, [
            ":codigo"   => $this->codigo,
            ":producto" => $this->producto,
            ":precio"   => $this->precio,
            ":cantidad" => $this->cantidad,
        ]);
    }

    // ─────────────────────────────────────────────────────────
    //  editar()
    //  Actualiza un producto existente por su ID.
    //  Retorna el número de filas afectadas (1 = éxito).
    // ─────────────────────────────────────────────────────────
    public function editar(): int {
        $sql = "UPDATE productos
                SET codigo   = :codigo,
                    producto = :producto,
                    precio   = :precio,
                    cantidad = :cantidad
                WHERE id = :id";

        return DB::updateSeguro($sql, [
            ":codigo"   => $this->codigo,
            ":producto" => $this->producto,
            ":precio"   => $this->precio,
            ":cantidad" => $this->cantidad,
            ":id"       => $this->id,
        ]);
    }

    // ─────────────────────────────────────────────────────────
    //  buscar($termino)
    //  Busca productos cuyo código o nombre contenga $termino.
    //  Usa LIKE con parámetro para evitar SQL Injection.
    //  Retorna array de filas (puede estar vacío).
    // ─────────────────────────────────────────────────────────
    public static function buscar(string $termino): array {
        $termino = "%" . trim($termino) . "%";

        $sql = "SELECT * FROM productos
                WHERE codigo   LIKE :t1
                   OR producto LIKE :t2
                ORDER BY id DESC";

        return DB::query($sql, [":t1" => $termino, ":t2" => $termino]);
    }

    // ─────────────────────────────────────────────────────────
    //  listarTodos()
    //  Retorna todos los productos ordenados del más nuevo.
    // ─────────────────────────────────────────────────────────
    public static function listarTodos(): array {
        return DB::query("SELECT * FROM productos ORDER BY id DESC");
    }
}
