# WhatsApp Cloud API

La integración WhatsApp no está habilitada en esta versión inicial. No hay webhook ni envío configurado, y no se deben proporcionar tokens hasta que se implemente la validación de firma, autorización de contactos, rate limiting, consentimiento y protección de datos.

Al implementar, usar exclusivamente WhatsApp Cloud API oficial. Guardar tokens cifrados en configuración segura; validar `X-Hub-Signature-256` con el App Secret antes de procesar eventos; deduplicar IDs de mensajes; comprobar que el número está vinculado a una cuenta autorizada y sus permisos CP/DF antes de crear solicitudes. Nunca consultar usuarios no autorizados ni mandar datos sensibles de terceros sin autorización.
