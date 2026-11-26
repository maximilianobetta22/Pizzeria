# Spec: Registro de Pedidos y Seguimiento de Estados en Tiempo Real

## 1. Objetivo

Permitir que los clientes registren su pedido en base de datos antes de enviarlo por WhatsApp y consulten el avance de preparación en tiempo real mediante un código único de seguimiento, mientras el administrador gestiona y actualiza los estados desde el panel.

---

## 2. Reglas de Negocio y Máquina de Estados

- **Persistencia previa a WhatsApp:** Al confirmar el carrito, el cliente ingresa su nombre, teléfono y modalidad de entrega (`retiro` o `delivery`, con dirección obligatoria en caso de delivery). El backend guarda el pedido en MySQL y devuelve un `codigo_seguimiento` antes de abrir el chat de WhatsApp.
- **Código único no secuencial:** Cada pedido recibe un identificador aleatorio con formato `PLN-XXXX` (4 caracteres alfanuméricos en mayúsculas) para evitar exponer IDs autoincrementales.
- **Integridad de precios y stock:** El servidor lee el precio vigente y valida `disponible = 1` directamente desde la tabla `productos`, ignorando cualquier monto enviado desde el navegador.
- **Máquina de estados del pedido:**
  - `pendiente`: Pedido registrado, esperando confirmación del local.
  - `en_preparacion`: Pedido aceptado y en preparación en cocina.
  - `listo_o_en_camino`: Pedido listo para retiro en local o despachado a domicilio.
  - `entregado`: Pedido finalizado y recibido por el cliente (estado terminal).
  - `cancelado`: Pedido anulado por el administrador (estado terminal).
- **Transiciones válidas:** Solo un administrador autenticado puede modificar el estado. Un pedido en estado `entregado` o `cancelado` no puede volver a estados activos.
- **Actualización en tiempo real:** La vista `seguimiento.php` consulta `api/estado_pedido.php` automáticamente cada 8 segundos (_polling_ mediante `fetch`) y detiene las consultas al alcanzar `entregado` o `cancelado`.

---

## 3. Casos Borde (Edge Cases)

- **Carrito vacío o producto desactivado:** Si el carrito llega vacío o algún producto cambió a `disponible = 0` mientras el cliente navegaba, `api/crear_pedido.php` rechaza el registro con HTTP `400` indicando el motivo.
- **Manipulación de precios en frontend:** Si se alteran los valores en el DOM o consola, el servidor recalcula subtotales y total usando únicamente los precios de MySQL.
- **Delivery sin dirección:** Si la modalidad es `delivery` y la dirección viene vacía, responder con HTTP `400`.
- **Código inexistente o inválido:** Si `api/estado_pedido.php` recibe un código vacío o que no existe en BD, responder con HTTP `404` sin exponer errores internos.
- **Doble clic al confirmar pedido:** Deshabilitar el botón de envío mientras la petición `POST` está en curso para evitar registros duplicados.
- **Fallo momentáneo de red en polling:** Si una consulta periódica falla por conexión, mantener visible el último estado cargado y reintentar en el siguiente ciclo sin bloquear la interfaz.

---

## 4. Criterios de Aceptación (QA)

- [x] Al confirmar el carrito, el pedido se guarda en `pedidos` y `detalle_pedidos` con el total calculado en el servidor, y se abre WhatsApp con el detalle y el enlace de seguimiento.
- [x] El cliente puede abrir `seguimiento.php?codigo=PLN-XXXX` y ver el cambio de estado reflejado automáticamente sin recargar la página.
- [x] El polling se detiene automáticamente cuando el pedido pasa a `entregado` o `cancelado`.
- [x] Desde `admin/pedidos.php`, el administrador visualiza los pedidos y cambia su estado con validación CSRF.
- [x] Un código inexistente muestra un aviso claro de pedido no encontrado (HTTP 404).

---

## 5. Plan de Implementación (Tareas Atómicas)

- [x] **Tarea 1 (Base de datos):** Crear `sql/migracion_pedidos.sql` con las tablas `pedidos` y `detalle_pedidos` y ejecutarlo en la base de datos `pizza_los_navios`.
- [x] **Tarea 2 (API Creación):** Implementar `pizza-los-navios/api/crear_pedido.php` con validación de datos, cálculo de precios desde BD, transacción SQL y generación de `codigo_seguimiento`.
- [x] **Tarea 3 (API Polling):** Implementar `pizza-los-navios/api/estado_pedido.php` para consultar estado, tiempos y detalle del pedido por `codigo_seguimiento`.
- [x] **Tarea 4 (Frontend Carrito y Seguimiento):** Actualizar `index.php` y `js/app.js` para capturar datos de entrega, persistir vía `fetch`, incluir el enlace en WhatsApp y crear `seguimiento.php` con actualización automática.
- [x] **Tarea 5 (Panel Administrativo):** Crear `pizza-los-navios/admin/pedidos.php` protegido por `proteger.php` y token CSRF para listar pedidos y actualizar estados.
