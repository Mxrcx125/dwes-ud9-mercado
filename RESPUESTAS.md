# Respuestas · UD9 Mercado del Gremio

## Paso 3 · Modos de fetch

1. **Con `FETCH_NUM`, ¿qué índice tiene la primera columna? El temario dice `$row[1]`: ¿es correcto?**
   No, no es correcto. En PHP los arrays indexados numéricamente empiezan en `0`, y `PDO::FETCH_NUM` sigue esa misma convención. La primera columna es `$row[0]`, la segunda `$row[1]`, la tercera `$row[2]`, etc. (tal como se comprueba en `03_fetch.php`).

2. **¿Qué modo usarías para rellenar un `<select>` con `id` y `nombre`?**
   Usaría `PDO::FETCH_KEY_PAIR` junto con `fetchAll(PDO::FETCH_KEY_PAIR)` sobre una consulta `SELECT id, nombre FROM ...`. Devuelve directamente un array asociativo `[id => nombre]` listo para recorrer con `foreach ($opciones as $id => $nombre)` y generar las etiquetas `<option value="...">`.

---

## Paso 5 · Inyección SQL y login seguro

**¿Por qué entra el ataque en el login inseguro (`legado_usuarios`)?**

El método `loginInseguro()` concatena directamente los datos del formulario dentro de la cadena SQL:

```sql
SELECT id, usuario FROM legado_usuarios
 WHERE usuario = '$usuario' AND password = '$clave'
```

- **Con usuario `admin' -- ` (y espacio al final):** la comilla simple cierra la cadena del usuario y `-- ` inicia un comentario en MySQL hasta el final de la línea. La consulta real que ejecuta MySQL queda así:
  ```sql
  SELECT id, usuario FROM legado_usuarios
   WHERE usuario = 'admin' -- ' AND password = 'x'
  ```
  Todo el bloque `AND password = ...` se ignora por completo, iniciando sesión como `admin` sin conocer su contraseña.

- **Con contraseña `' OR '1'='1`:** la comilla cierra la cadena de la contraseña e inyecta una condición que siempre es verdadera (`'1'='1'`):
  ```sql
  SELECT id, usuario FROM legado_usuarios
   WHERE usuario = 'cualquiera' AND password = '' OR '1'='1'
  ```
  Por precedencia de operadores (`AND` se evalúa antes que `OR`), la cláusula `WHERE` pasa a ser verdadera para todas las filas de `legado_usuarios` y `fetch()` devuelve el primer usuario de la tabla.

**¿Por qué no funciona en el login seguro (`AventureroModelo::login`)?**

1. La consulta usa una **sentencia preparada** (`WHERE usuario = ?`): el texto introducido viaja separado de la estructura SQL como un dato literal. MySQL busca literalmente un usuario llamado `admin' -- `, que no existe.
2. La contraseña nunca se compara dentro del SQL ni se almacena en claro: se verifica en PHP con `password_verify($clave, $fila['password_hash'])` frente al hash bcrypt guardado en la tabla `aventureros`.

---

## Paso 6 · La compra como transacción

**¿Qué ha pasado al marcar *Simular fallo* + *SIN transacción*?**

Al ejecutar la compra sin transacción (`autocommit` activo por defecto en MySQL), cada sentencia SQL se confirma de forma inmediata e independiente:

1. Se ejecuta `UPDATE aventureros SET oro = oro - :total ...` y MySQL guarda el cobro de inmediato en disco (Lío pasa de 95 a 85 monedas de oro).
2. Justo después se lanza `RuntimeException('Fallo simulado tras cobrar')`, interrumpiendo el flujo antes de descontar el stock en `objetos`, añadir el objeto en `zurron` e insertar el registro en `compras`.
3. Como no hay ninguna transacción abierta (`inTransaction()` es `false`), no se puede hacer `rollBack()`.

**Resultado:** la base de datos queda en un **estado inconsistente**: el aventurero ha perdido su oro, pero ni ha recibido el objeto en su zurrón ni ha quedado constancia de la compra. Con `beginTransaction()`, `commit()` y `rollBack()` dentro de `try/catch`, las cuatro operaciones se comportan como una unidad atómica: si algo falla tras el cobro, `rollBack()` revierte el descuento de oro y deja la base de datos intacta.

---

## Otras comprobaciones de la guía (Pasos 2 y 4)

- **Paso 2 (`?orden=nombre;DROP TABLE objetos`):** no ocurre ningún daño y se ordena por nombre, porque `ObjetoModelo::listar()` valida `$orden` contra una lista blanca cerrada (`self::ORDENES`). Los nombres de columna y dirección en `ORDER BY` no pueden pasarse como parámetros preparados (`?` o `:marcador`), ya que los marcadores solo representan valores literales.
- **Paso 4 (`Martillo <b>de</b> Thor` y edición sin cambios):** las etiquetas `<b>` se muestran literalmente como texto gracias a la función `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`). Al editar sin modificar ningún campo, `actualizar()` devuelve `0` porque MySQL informa de 0 filas modificadas con `rowCount()`.

---

## Capturas de los pasos funcionando

### Paso 1 · Conexión con PDO
![Paso 1 - Conexión con PDO](capturas/paso1_conexion.png)

### Paso 2 · Catálogo con filtros (Poción, precio máximo 100)
![Paso 2 - Catálogo con filtros](capturas/paso2_catalogo.png)

### Paso 4 · Alta, modificación y baja (CRUD)
![Paso 4 - CRUD de objetos](capturas/paso4_crud.png)

### Paso 5 · Login seguro frente a inyección SQL
![Paso 5 - Login seguro](capturas/paso5_login.png)

### Paso 6 · Compra con transacción y traza SQL
![Paso 6 - Compra con transacción](capturas/paso6_transaccion.png)

### Paso 7 · Importación desde fichero CSV
![Paso 7 - Importación CSV](capturas/paso7_csv.png)

---

## Qué me ha costado más y cómo lo he resuelto

- **Paso 6 (Transacciones y bloqueos `FOR UPDATE`):** entender el orden exacto de las comprobaciones dentro de `try/catch` y asegurar que, si falla cualquier paso tras el cobro, se llame a `rollBack()` comprobando antes `$this->pdo->inTransaction()` y se vuelva a lanzar la excepción (`throw $ex;`) para que la vista muestre el error real en lugar de asumir que la compra tuvo éxito.
- **Paso 7 (Importación CSV con transacción):** gestionar el BOM UTF-8 que añade Excel al principio de la primera cabecera (`preg_replace('/^\xEF\xBB\xBF/', '', ...)`), contar correctamente el número de línea para los errores tras leer la cabecera y diferenciar mediante `rowCount()` entre fila insertada (`1`) y fila actualizada (`2`) en `INSERT ... ON DUPLICATE KEY UPDATE`.
