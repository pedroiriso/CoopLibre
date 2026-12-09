# CoopLibre

CoopLibre es una plataforma libre y auditable para la gestión administrativa de cooperativas. El proyecto reimplementa necesidades funcionales de sistemas administrativos heredados mediante código nuevo en PHP y Laravel, sin distribuir ejecutables, código descompilado ni datos de asociados.

> Estado: alfa pública con demostración autónoma. No usar todavía con datos reales ni en producción.

La versión pública actual es una **alfa de desarrollo** con una demo SQLite reproducible y completamente sintética. Permite recorrer asociado → adhesión → cuota → pago → imputación → recibo → auditoría con autenticación y permisos verificables, sin depender de datos históricos. Todavía no está preparada para producción. Consultá la [hoja de ruta](ROADMAP.md).

![Recorrido sintético autenticado de CoopLibre](docs/images/workflow-demo.png)

<details>
<summary>Ver también el acceso y la auditoría de permisos</summary>

![Ingreso con la única cuenta ficticia](docs/images/login-demo.png)

![Operación autorizada registrada en auditoría](docs/images/permission-audit-demo.png)

</details>

## Probalo en dos comandos

Requisitos: PHP 8.4.1 o posterior, Composer, Node.js y npm.

```bash
composer setup
composer dev
```

Abrí `http://localhost:8000` e ingresá con la cuenta ficticia `demo` / `cooplibre-demo`. No hace falta configurar MySQL: la preparación crea una base SQLite local, carga datos ficticios y compila el frontend. Más detalles en la [guía de demostración](docs/DEMO.md).

La autenticación migrada conserva usuarios, grupos y acciones de la base histórica, pero actualiza cada contraseña a hashing moderno después de su primera validación. El diseño y sus límites están documentados en [Autenticación y autorización](docs/AUTHORIZATION.md).

## Arquitectura de transición

```mermaid
flowchart LR
    F[(Firebird heredado)] -->|sólo lectura| I[Importador reconciliado]
    I --> C[(MySQL · compatibilidad)]
    C --> A[Identidad, grupos y acciones]
    A --> W[CoopLibre web]
    W --> N[(Dominio nuevo auditable)]
    D[(SQLite sintético)] --> W
```

La capa de compatibilidad preserva la información importada; el dominio nuevo mantiene operaciones, recibos, idempotencia y auditoría sin acoplarlos al ejecutable original.

## Migrar una instalación existente

El comando interactivo `php artisan cooplibre:import-firebird` valida una fuente Firebird de sólo lectura y un destino MySQL sin guardar contraseñas. El modo predeterminado sólo simula y cuenta; la escritura requiere `--execute`. Conserva la codificación histórica `WIN1252` → `utf8mb4`, identificadores, nulos, fechas y decimales, y produce un informe privado de reconciliación. Consultá la [guía de importación](docs/IMPORT_FIREBIRD.md) antes de usarlo.

## Alcance actual

- Socios y familiares.
- Planes, modelos e inscripciones.
- Cuotas, vencimientos y mora.
- Simulación de pagos e imputaciones.
- Bases documentales para caja, bancos, contabilidad, proveedores e informes.

## Principios

- Privacidad por diseño: el repositorio solo admite datos sintéticos.
- Procedencia verificable: el código propio se mantiene separado de todo artefacto propietario.
- Reproducibilidad: migraciones, pruebas e instalación documentadas.
- Comunidad bilingüe: la documentación principal se mantendrá en español e inglés.

## Desarrollo local manual

```bash
composer install
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan db:seed
npm ci
npm run build
php artisan test
```

Consultá [PROVENANCE.md](PROVENANCE.md) antes de aportar material derivado de otros sistemas, además de la [arquitectura](docs/ARCHITECTURE.md), la [política de privacidad](docs/PRIVACY.md), las [dependencias de terceros](docs/THIRD_PARTY.md) y la [guía para contribuir](CONTRIBUTING.md).

## Licencia

El código propio de CoopLibre se distribuye bajo GNU Affero General Public License v3.0 únicamente (`AGPL-3.0-only`). Las dependencias conservan sus licencias originales. Toda implementación desplegada debe ofrecer a sus usuarios acceso al código fuente correspondiente de la versión en ejecución.

Copyright © 2026 Pedro Iriso.

