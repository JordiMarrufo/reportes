# Contrato propuesto del intermediario

Este contrato es una propuesta para un servicio aún no instalado. Los ejemplos no son respuestas observadas de Bitel. Servicio enlazado únicamente a loopback del VPS; nunca exponerlo a Internet.

Todas las respuestas JSON deben ser acotadas y no incluir secretos, cookies ni cuerpos sensibles. Laravel envía `Authorization: Bearer <token>`, limita el tiempo de respuesta, desactiva redirecciones y no acepta una URL destino aportada por el usuario.

## Endpoints

### `GET /api/v1/health`

Liveness del intermediario solamente. No implica que MSuite o Bitel estén conectados.

### `GET /api/v1/status`

Devuelve los componentes que el intermediario pueda verificar de verdad. Cada estado debe ser `connected`, `disconnected`, `error`, `timeout` o `unknown`; omitir cualquier componente que no pueda medir.

### `POST /api/v1/test-connection`

JSON: `{"destination_id":"bitel-portal"}`. Solo IDs en la lista permitida. La comprobación debe usar una ruta configurada por el administrador, nunca una URL arbitraria.

### `POST /api/v1/request`

Solicitud: `{"request_id":"<uuid>","destination_id":"bitel-portal","method":"GET","path":"/","query":{},"timeout":30}`.

Respuesta orientativa: `{"success":true,"request_id":"<uuid>","status_code":200,"content_type":"text/html","duration_ms":350,"body":"...","error":null}`. Nunca se debe presentar este ejemplo como respuesta real.

El intermediario debe resolver `destination_id` desde su propia lista segura, aceptar solo métodos HTTP configurados, rechazar rutas absolutas, `..`, host/puerto/fragmento y redirecciones fuera del destino, limitar timeout y tamaño de respuesta y aplicar TLS según el destino. Debe protegerse contra SSRF incluso si Laravel valida el identificador.

Errores estandarizados: `BRIDGE_UNAVAILABLE`, `MSUITE_DISCONNECTED`, `GATEWAY_UNAVAILABLE`, `BITEL_UNREACHABLE`, `CONNECTION_TIMEOUT`, `TLS_ERROR`, `AUTHENTICATION_REQUIRED`, `ACCESS_DENIED`, `INVALID_RESPONSE`, `UNKNOWN_ERROR`. Devolver `UNKNOWN_ERROR` cuando no haya evidencia suficiente para una causa más concreta.

El token Bearer es obligatorio. El despliegue puede requerir firma HMAC con timestamp y nonce para proteger contra repetición; el secreto nunca se registra. Respuestas y solicitudes deben incluir el mismo `request_id` para correlación.
