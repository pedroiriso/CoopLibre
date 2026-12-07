# CoopLibre

CoopLibre es una plataforma libre y auditable para la gestión administrativa de cooperativas. El proyecto reimplementa necesidades funcionales de sistemas administrativos heredados mediante código nuevo en PHP y Laravel, sin distribuir ejecutables, código descompilado ni datos de asociados.

> Estado: preparación inicial. No usar todavía con datos reales ni en producción.

La versión pública actual es una **alfa de desarrollo**: demuestra arquitectura y flujos, pero todavía depende de un contrato de compatibilidad heredado y no incluye autenticación ni una instalación de demostración autónoma. Consultá la [hoja de ruta](ROADMAP.md).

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

## Desarrollo local

Requisitos: PHP 8.4.1 o posterior, Composer, Node.js, npm y una base compatible con Laravel.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm ci
npm run build
php artisan test
```

La suite actual contiene 70 pruebas automatizadas. Consultá [PROVENANCE.md](PROVENANCE.md) antes de aportar material derivado de otros sistemas, además de la [arquitectura](docs/ARCHITECTURE.md), la [política de privacidad](docs/PRIVACY.md), las [dependencias de terceros](docs/THIRD_PARTY.md) y la [guía para contribuir](CONTRIBUTING.md).

## Licencia

El código propio de CoopLibre se distribuye bajo GNU Affero General Public License v3.0 únicamente (`AGPL-3.0-only`). Las dependencias conservan sus licencias originales. Toda implementación desplegada debe ofrecer a sus usuarios acceso al código fuente correspondiente de la versión en ejecución.

Copyright © 2026 Pedro Iriso.

