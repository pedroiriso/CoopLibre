# Privacidad y datos de prueba / Privacy and test data

CoopLibre administra categorías de datos potencialmente sensibles: identidad, contacto, relaciones familiares, situación administrativa, pagos y movimientos contables. El repositorio público nunca debe contener registros reales.

CoopLibre handles potentially sensitive data categories: identity, contact details, family relationships, administrative status, payments, and accounting movements. The public repository must never contain real records.

## Política del repositorio / Repository policy

- Todos los nombres, documentos, identificadores fiscales, domicilios, teléfonos y correos deben ser sintéticos.
- Los correos de prueba usan el dominio reservado `example.test`.
- Las bases, dumps, binlogs, backups, exportaciones y logs están prohibidos.
- Los errores y capturas deben redactarse antes de adjuntarse a un issue.
- Los secretos se configuran fuera del repositorio mediante variables de entorno o gestores de secretos.
- Las migraciones documentan estructura, no contenido procedente de una organización real.

## Respuesta ante una exposición / Exposure response

1. Detener la publicación o despliegue afectado.
2. Revocar y rotar credenciales si corresponde.
3. Preservar evidencia sin redistribuir los datos.
4. Eliminar el material del árbol y, si alcanzó Git, sanear el historial.
5. Evaluar notificación a titulares y autoridades según la jurisdicción aplicable.
6. Documentar la causa y añadir un control preventivo.
