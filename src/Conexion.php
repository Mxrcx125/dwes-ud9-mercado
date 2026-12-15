<?php
declare(strict_types=1);

/**
 * Punto único de acceso a la base de datos.
 *
 * Toda la aplicación pide la conexión con Conexion::obtener(). Así:
 *  - se abre UNA sola conexión por petición (patrón singleton sencillo);
 *  - las opciones de PDO se configuran en un único sitio.
 */
final class Conexion
{
    private static ?PDO $pdo = null;

    public static function obtener(): PDO
    {
        if (self::$pdo === null) {
            $c = require __DIR__ . '/../config.php';

            // TODO 1.1 · Construye el DSN con los datos de $c:
            //   mysql:host=...;port=...;dbname=...;charset=...
            $dsn = '';

            // TODO 1.2 · Crea el objeto PDO con $dsn, usuario y clave, y estas opciones:
            //   - los errores lanzan excepciones        (PDO::ATTR_ERRMODE)
            //   - las filas llegan como array asociativo (PDO::ATTR_DEFAULT_FETCH_MODE)
            //   - sentencias preparadas reales           (PDO::ATTR_EMULATE_PREPARES => false)
            // self::$pdo = new PDO(...);

            throw new Pendiente('Paso 1: completa Conexion::obtener() en src/Conexion.php');
        }
        return self::$pdo;
    }

    /** Solo para la demo de la transacción: fuerza una conexión nueva. */
    public static function cerrar(): void
    {
        self::$pdo = null;
    }
}
