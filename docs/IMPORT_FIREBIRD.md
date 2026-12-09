# Importación Firebird → MySQL

CoopLibre incluye un asistente para obtener una copia fiel de las 83 tablas del esquema de compatibilidad. La herramienta **no transforma todavía** esos registros al modelo normalizado: primero preserva la fuente completa y genera evidencia de reconciliación.

> Usá siempre un respaldo o una conexión Firebird de sólo lectura. Nunca pruebes una migración por primera vez sobre el único ejemplar de una base.

## Requisitos

- PHP 8.4.1 o posterior.
- Extensiones `pdo_firebird` y `pdo_mysql`.
- Firebird accesible por TCP, con dialecto 3.
- MySQL 8 con una base nueva y `utf8mb4`.
- Esquema de compatibilidad creado mediante las migraciones de CoopLibre.

Verificación rápida:

```bash
php -m | grep -E 'pdo_firebird|pdo_mysql'
```

## Simulación obligatoria

```bash
php artisan cooplibre:import-firebird
```

El asistente pide interactivamente:

- servidor, puerto, ruta/alias, usuario y contraseña de Firebird;
- codificación de lectura;
- servidor, puerto, base, usuario y contraseña de MySQL.

Las contraseñas se ingresan ocultas, se mantienen solamente en memoria y no aparecen en argumentos, archivos ni informes. La simulación prueba ambos esquemas y cuenta las filas sin modificar MySQL.

## Importación

```bash
php artisan cooplibre:import-firebird --execute
```

El destino debe estar vacío. Si una tabla ya contiene datos, la ejecución se detiene. Para reconstruir deliberadamente una copia previamente importada:

```bash
php artisan cooplibre:import-firebird --execute --replace
```

`--replace` elimina únicamente las tablas seleccionadas en MySQL y exige confirmación interactiva. No escribe en Firebird.

También puede limitarse una prueba a tablas concretas:

```bash
php artisan cooplibre:import-firebird --tables=PLANES,MODELOS,SOCIOS
```

## Conservación de datos

Las decisiones verificadas para el conjunto histórico son:

- Firebird usa dialecto 3.
- Los campos heredados `CHARSET NONE` se leen como `WIN1252` por defecto.
- MySQL recibe texto en `utf8mb4`.
- Se conservan IDs, incluido el identificador `0` mediante `NO_AUTO_VALUE_ON_ZERO`.
- Se preservan nulos, decimales, fechas, horas y contenido binario.
- Las fechas históricas centinela —incluido `1800-01-01`— se copian como datos; no se reinterpretan silenciosamente.
- Cada tabla se confirma en una transacción independiente sólo si coinciden las filas leídas, procesadas y almacenadas.
- La aparición de `U+FFFD` cancela la tabla para evitar aceptar texto dañado.
- Las claves foráneas se desactivan durante la carga y se restauran al finalizar.

El orden de carga está versionado en [`tools/migration/import-order-83-tables.txt`](../tools/migration/import-order-83-tables.txt).

## Informes y privacidad

Cada ejecución genera un CSV privado bajo `storage/app/private/imports/`, con conteos, tiempos, caracteres de reemplazo, estado y error saneado por tabla. Ese directorio está excluido de Git.

La igualdad de conteos es necesaria pero no suficiente para aprobar una migración. Antes de poner el destino en uso también deben ejecutarse:

1. control de huérfanos;
2. comparación de sumas financieras;
3. revisión de muestras de texto con tildes, eñes y símbolos;
4. prueba funcional del circuito asociado → cuota → pago → recibo;
5. respaldo verificable del destino MySQL.

La base real, sus copias, credenciales e informes con posibles datos operativos nunca deben incorporarse al repositorio público.
