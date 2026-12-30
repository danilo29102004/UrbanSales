# API de Urban Sole

Hay dos, con direcciones distintas para que no choquen:

| | Dirección | Para quién |
|---|---|---|
| API de la web | `/api/…` | Las páginas de la tienda. Usa la sesión iniciada. |
| API pública | `/api/v1/…` | Clientes externos (la app Android). Solo lectura. La genera API Platform; documentación en `/api/v1/docs`. |

Los errores de `/api/…` son siempre `{"error": "mensaje para el usuario"}`. Si fallan datos de un formulario, también `campos`.
Toda petición que cambia datos lleva la cabecera `X-CSRF-Token` (lo hace `Tienda.api()` en `public/js/tienda.js`).

## Catálogo (sin sesión)

`GET /api/zapatillas`: `q`, `marca[]`, `talla[]`, `categoria_id[]`, `precio_min`, `precio_max`, `orden` (`recientes`, `precio_asc`, `precio_desc`, `vendidas`, `ultimas`), `pagina` y `limit` (máximo 100). Devuelve `zapatillas` y `paginacion`.

`GET /api/zapatillas/{id}`: `zapatilla`, con `imagenes`.

## Carrito (con sesión)

Todas devuelven el carrito completo: `detalles`, `cantidad_items`, `subtotal`, `gestion`, `envio` y `total`.

| Petición | Datos |
|---|---|
| `GET /api/carrito` | |
| `POST /api/carrito/agregar` | `{"zapatilla_id": 1, "cantidad": 1}` |
| `PATCH /api/carrito/actualizar/{detalleId}` | `{"cantidad": 2}` |
| `DELETE /api/carrito/eliminar/{detalleId}` | |

## Compra (con sesión, pago simulado)

`POST /api/pedidos/checkout` con `nombre`, `direccion`, `ciudad`, `provincia`, `codigoPostal`, `telefono`, `metodoPago` (`tarjeta` o `transferencia`) y `totalVisto` (el total que se enseñó). Responde 201 con `id`, `total` y `url`.

- 409: carrito vacío, falta stock o ha cambiado el precio.
- 422: datos de envío incorrectos.
