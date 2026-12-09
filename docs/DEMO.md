# Demostración autónoma / Self-contained demo

La demo pública de CoopLibre usa SQLite y un conjunto pequeño de datos **completamente sintéticos**. No necesita una exportación histórica, servicios externos ni credenciales privadas.

## Inicio rápido

```bash
composer setup
composer dev
```

Abrí `http://localhost:8000` y elegí **Recorrido demo**. El comando de preparación crea el archivo SQLite ignorado por Git, ejecuta las migraciones, carga el escenario sintético y compila los recursos del navegador.

La única cuenta publicada es ficticia y funciona exclusivamente sobre la demo:

- Usuario: `demo`
- Contraseña: `cooplibre-demo`

Una instalación migrada autentica los usuarios activos de `USUARIOS`, conserva sus grupos y acciones y, tras la primera validación de la clave heredada, almacena una copia con hash moderno para los siguientes ingresos web.

Para reconstruir la demo desde cero:

```bash
php artisan migrate:fresh --seed
```

## Escenario incluido

- Tres asociados ficticios.
- Dos planes y dos modelos ficticios.
- Tres adhesiones y cuatro cuotas de referencia.
- Dos pagos, sus imputaciones y recibos.
- Eventos de auditoría y una clave de idempotencia de ejemplo.

Los nombres, documentos, importes, fechas y referencias fueron inventados para este repositorio. No corresponden a personas ni operaciones reales.

---

The public CoopLibre demo uses SQLite and a small **fully synthetic** dataset. It requires no historical export, external service, or private credential. Run `composer setup`, then `composer dev`, open `http://localhost:8000`, and sign in with the fictional account `demo` / `cooplibre-demo`. Rebuild it at any time with `php artisan migrate:fresh --seed`.
