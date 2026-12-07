# Contribuir / Contributing

Gracias por ayudar a construir CoopLibre. El proyecto se encuentra en una etapa temprana y prioriza privacidad, procedencia verificable y cambios pequeños que puedan revisarse.

Thank you for helping build CoopLibre. The project is at an early stage and prioritizes privacy, verifiable provenance, and small reviewable changes.

## Reglas esenciales / Essential rules

1. Presentá únicamente código y documentación que hayas creado o que tengas derecho a aportar bajo `AGPL-3.0-only`.
2. No incluyas ejecutables, código descompilado, capturas o recursos de sistemas propietarios.
3. Usá solamente datos sintéticos. No se aceptan datos de asociados, clientes, proveedores ni empleados reales.
4. No agregues `.env`, bases, dumps, logs, tokens, claves, certificados o credenciales.
5. Conservá los avisos y licencias de componentes de terceros.

1. Submit only code and documentation you created or have the right to contribute under `AGPL-3.0-only`.
2. Do not include executables, decompiled code, screenshots, or assets from proprietary systems.
3. Use synthetic data only. Real member, customer, supplier, or employee data is prohibited.
4. Never add `.env` files, databases, dumps, logs, tokens, keys, certificates, or credentials.
5. Preserve third-party notices and licenses.

## Flujo de trabajo / Workflow

```bash
composer install
npm ci
vendor/bin/pint --test --format agent
php artisan test --compact
npm run build
```

Abrí un issue antes de cambios amplios de arquitectura o esquema. Los pull requests deben explicar el problema, la solución, las pruebas realizadas y cualquier impacto sobre privacidad, migración o compatibilidad.

Open an issue before broad architecture or schema changes. Pull requests should describe the problem, solution, tests performed, and any privacy, migration, or compatibility impact.

## Certificación de origen / Developer Certificate of Origin

Hasta automatizar el control, todo commit debe incluir `Signed-off-by` mediante `git commit -s`. La firma certifica que el aporte cumple el [Developer Certificate of Origin 1.1](https://developercertificate.org/).

Until automated enforcement is added, every commit should include a `Signed-off-by` line by using `git commit -s`. The sign-off certifies compliance with the [Developer Certificate of Origin 1.1](https://developercertificate.org/).
