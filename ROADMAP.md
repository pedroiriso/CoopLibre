# Hoja de ruta / Roadmap

CoopLibre está en etapa alfa. La arquitectura, los prototipos principales, las migraciones y la suite automatizada existen, pero el sistema todavía no está preparado para administrar organizaciones ni datos reales.

CoopLibre is at an alpha stage. Its architecture, primary prototypes, migrations, and automated suite exist, but the system is not yet ready to manage real organizations or data.

## v0.1 — Base pública / Public foundation

- [x] Repositorio independiente y saneado.
- [x] Licencia AGPL-3.0-only y declaración de procedencia.
- [x] Pruebas, estilo, build, auditorías y escaneo de secretos en CI.
- [x] Documentación inicial bilingüe.
- [x] Datos de demostración completamente sintéticos.
- [x] Instalación reproducible mediante `composer setup`.
- [ ] Capturas de la demo sin información real.

## v0.2 — Circuito operativo mínimo / Minimum operational workflow

- [x] Autenticación web con transición segura de credenciales heredadas.
- [x] Autorización por perfiles sintéticos o grupos y acciones migrados.
- [ ] Recuperación y restablecimiento de acceso.
- [ ] Circuito socio → inscripción → cuota → pago → recibo.
- [ ] Auditoría e idempotencia de operaciones financieras.
- [ ] Validaciones y pruebas de concurrencia/transacciones.

## v0.3 — Migración y adopción / Migration and adoption

- [x] Asistente Firebird → esquema de compatibilidad MySQL con simulación y reconciliación por conteos.
- [ ] Adaptador del esquema de compatibilidad al dominio nuevo.
- [ ] Validaciones, conciliación y rollback de importaciones.
- [ ] Guía de migración sin datos ni componentes propietarios.
- [ ] Accesibilidad y navegación por teclado revisadas.
- [ ] Primera prueba piloto con datos sintéticos o anonimizados fuera del repositorio.

## Antes de producción / Before production

- Modelo de amenazas y revisión independiente de seguridad.
- Política operativa de backups, restauración y retención.
- Revisión jurídica y de privacidad según cada despliegue.
- Monitoreo, alertas, recuperación ante incidentes y documentación para operadores.

Las prioridades pueden cambiar según evidencia y contribuciones. Cada punto debe cerrarse mediante un issue verificable, pruebas y documentación.

Priorities may change based on evidence and contributions. Every item should be completed through a verifiable issue, tests, and documentation.
