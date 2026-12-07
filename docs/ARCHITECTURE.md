# Arquitectura / Architecture

## Resumen

CoopLibre es actualmente un monolito modular Laravel. Esta forma mantiene despliegue y transacciones simples mientras establece límites funcionales que pueden evolucionar sin dividir prematuramente el sistema.

CoopLibre is currently a modular Laravel monolith. This keeps deployment and transactions simple while establishing functional boundaries that can evolve without prematurely splitting the system.

## Capas actuales / Current layers

- `routes` y `app/Http`: entrada HTTP, validación y coordinación.
- `app/Legacy`: adaptadores de lectura para un esquema administrativo heredado.
- `app/Writes`: escrituras aisladas que todavía requieren una capa de aplicación más completa.
- `app/Payments`: reglas y construcción de vistas previas de pagos.
- `app/Support`: tipos y utilidades compartidas.
- `resources/views`: interfaz Blade renderizada en servidor.
- `database/migrations`: esquema heredado de compatibilidad y nuevo modelo normalizado.

## Módulos funcionales / Functional modules

- Socios y familiares / Members and family records.
- Planes, modelos e inscripciones / Plans, models, and enrollments.
- Cuotas, vencimientos y mora / Installments, due dates, and late fees.
- Pagos, imputaciones y recibos / Payments, allocations, and receipts.
- Caja, bancos y conciliación / Cash, banking, and reconciliation.
- Contabilidad / Accounting.
- Proveedores, contratos e informes / Suppliers, contracts, and reports.
- Seguridad, autorización y auditoría / Security, authorization, and audit.

## Compatibilidad heredada / Legacy compatibility

Los nombres de tablas y columnas en mayúsculas dentro de `app/Legacy`, ciertas pruebas y la migración `create_coopteba_legacy_schema` identifican un **contrato técnico de compatibilidad**. No son identidad de marca ni autorización para distribuir el sistema original. Se conservarán temporalmente para permitir migraciones verificables y se aislarán detrás de adaptadores.

Uppercase table and column names inside `app/Legacy`, selected tests, and the `create_coopteba_legacy_schema` migration identify a **technical compatibility contract**. They are not brand identity or permission to distribute the original system. They are temporarily retained for verifiable migrations and will remain isolated behind adapters.

## Dirección propuesta / Intended direction

1. Definir servicios de aplicación por caso de uso.
2. Separar modelos del dominio nuevo de registros heredados.
3. Incorporar autorización, auditoría e idempotencia antes de habilitar operaciones financieras reales.
4. Tratar importaciones como procesos repetibles con validación, conciliación y rollback.
5. Mantener toda demostración y prueba sobre datos sintéticos.
