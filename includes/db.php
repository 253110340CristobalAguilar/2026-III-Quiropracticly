<?php
/*
 * Capa genérica de acceso a MySQL (PDO).
 * Todas las funciones usan consultas preparadas. Los nombres de tabla y
 * columna se validan y se escapan, nunca se concatenan valores del usuario.
 * Compatible con PHP 7.4 o superior.
 */

/** Carga la configuración (variables de entorno > config/database.php). */
function db_config(): array
{
    $config = [
        'host'     => 'localhost',
        'port'     => 3306,
        'database' => 'quiropracticly',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ];

    $archivo = __DIR__ . '/../config/database.php';
    if (is_file($archivo)) {
        $local = require $archivo;
        if (is_array($local)) {
            $config = array_merge($config, $local);
        }
    }

    // DB_* tiene prioridad; Clever Cloud inyecta MYSQL_ADDON_* al vincular MySQL.
    $obtenerEntorno = static function (string $preferida, string $clever, string $defecto = ''): string {
        $valor = getenv($preferida);
        if ($valor !== false && $valor !== '') {
            return $valor;
        }
        $valor = getenv($clever);
        return ($valor !== false && $valor !== '') ? $valor : $defecto;
    };

    $entorno = [
        'host'     => $obtenerEntorno('DB_HOST', 'MYSQL_ADDON_HOST'),
        'port'     => $obtenerEntorno('DB_PORT', 'MYSQL_ADDON_PORT', '3306'),
        'database' => $obtenerEntorno('DB_NAME', 'MYSQL_ADDON_DB'),
        'username' => $obtenerEntorno('DB_USER', 'MYSQL_ADDON_USER'),
        'password' => $obtenerEntorno('DB_PASS', 'MYSQL_ADDON_PASSWORD'),
    ];
    foreach ($entorno as $clave => $valor) {
        if ($valor !== '') {
            $config[$clave] = $valor;
        }
    }

    return $config;
}

/** Devuelve la conexión PDO (se crea una sola vez por petición). */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c = db_config();
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $c['host'],
        (int) $c['port'],
        $c['database'],
        $c['charset']
    );

    try {
        $pdo = new PDO($dsn, $c['username'], $c['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            // rowCount() devuelve filas COINCIDENTES, no solo las modificadas.
            // Así un UPDATE sin cambios reales no se confunde con "no existe".
            PDO::MYSQL_ATTR_FOUND_ROWS   => true,
        ]);
    } catch (PDOException $e) {
        // El mensaje original puede contener usuario/host: solo al log.
        error_log('[Quiropracticly] Fallo de conexión: ' . $e->getMessage());
        throw new RuntimeException('No se pudo conectar con la base de datos.');
    }

    return $pdo;
}

/** Valida y escapa un identificador (tabla o columna). */
function db_identificador(string $nombre): string
{
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $nombre)) {
        throw new InvalidArgumentException('Identificador SQL no válido.');
    }
    return '`' . $nombre . '`';
}

/** Ejecuta una consulta preparada y devuelve el statement. */
function db_consultar(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** Todas las filas. */
function db_todos(string $sql, array $params = []): array
{
    return db_consultar($sql, $params)->fetchAll();
}

/** Una fila o null. */
function db_uno(string $sql, array $params = []): ?array
{
    $fila = db_consultar($sql, $params)->fetch();
    return $fila === false ? null : $fila;
}

/** Primer valor de la primera fila o null. */
function db_valor(string $sql, array $params = [])
{
    $fila = db_consultar($sql, $params)->fetch(PDO::FETCH_NUM);
    return $fila === false ? null : $fila[0];
}

/** INSERT genérico. Devuelve el id autoincremental. */
function db_insertar(string $tabla, array $datos): int
{
    if (!$datos) {
        throw new InvalidArgumentException('No hay datos para insertar.');
    }

    $columnas = array_map('db_identificador', array_keys($datos));
    $marcas   = implode(', ', array_fill(0, count($datos), '?'));

    $sql = sprintf(
        'INSERT INTO %s (%s) VALUES (%s)',
        db_identificador($tabla),
        implode(', ', $columnas),
        $marcas
    );

    db_consultar($sql, array_values($datos));
    return (int) db()->lastInsertId();
}

/** UPDATE genérico por clave. Devuelve las filas coincidentes (0 = no existe). */
function db_actualizar(string $tabla, array $datos, string $columnaId, $id): int
{
    if (!$datos) {
        throw new InvalidArgumentException('No hay datos para actualizar.');
    }

    $asignaciones = [];
    foreach (array_keys($datos) as $columna) {
        $asignaciones[] = db_identificador($columna) . ' = ?';
    }

    $sql = sprintf(
        'UPDATE %s SET %s WHERE %s = ?',
        db_identificador($tabla),
        implode(', ', $asignaciones),
        db_identificador($columnaId)
    );

    $params   = array_values($datos);
    $params[] = $id;

    return db_consultar($sql, $params)->rowCount();
}

/** DELETE genérico por clave. Devuelve las filas eliminadas. */
function db_eliminar(string $tabla, string $columnaId, $id): int
{
    $sql = sprintf(
        'DELETE FROM %s WHERE %s = ?',
        db_identificador($tabla),
        db_identificador($columnaId)
    );

    return db_consultar($sql, [$id])->rowCount();
}

/** ¿Existe una fila con ese valor? */
function db_existe(string $tabla, string $columna, $valor): bool
{
    $sql = sprintf(
        'SELECT 1 FROM %s WHERE %s = ? LIMIT 1',
        db_identificador($tabla),
        db_identificador($columna)
    );

    return db_consultar($sql, [$valor])->fetchColumn() !== false;
}

/** Ejecuta $accion dentro de una transacción (rollback si lanza algo). */
function db_transaccion(callable $accion)
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $resultado = $accion();
        $pdo->commit();
        return $resultado;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Genera un folio único tipo PREFIJO-AB12CD34 (máx. 20 caracteres en BD). */
function db_generar_folio(string $tabla, string $prefijo, int $bytes = 4): string
{
    for ($i = 0; $i < 5; $i++) {
        $folio = $prefijo . '-' . strtoupper(bin2hex(random_bytes($bytes)));
        if (!db_existe($tabla, 'folio', $folio)) {
            return $folio;
        }
    }
    throw new RuntimeException('No se pudo generar un folio único.');
}
