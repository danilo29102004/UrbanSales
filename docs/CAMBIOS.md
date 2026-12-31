# Qué se ha cambiado y por qué (diciembre de 2026)

Cambios escritos con apoyo de IA.

## 1. Catálogo vacío
API Platform y nuestro controlador usaban la misma dirección, `/api/zapatillas`, y ganaba API Platform, que responde con otro formato. API Platform pasa a `/api/v1` (`config/routes/api_platform.yaml`).
Buscar, filtrar, ordenar y paginar lo hace ahora la base de datos (`ZapatillaRepository::buscar`); antes la búsqueda solo miraba las 12 zapatillas de la página visible y los filtros de marca y talla no hacían nada.

## 2. Permisos
Cualquiera podía ver pedidos, correos y carritos ajenos, y un usuario podía aprobarse como vendedor.
- El usuario sale de la sesión (`#[CurrentUser]`), nunca de un `usuario_id` de la petición.
- `PedidoVoter` y `ZapatillaVoter` (`src/Security/Voter`) deciden sobre cada pedido o zapatilla concretos.
- Aprobar vendedores está en `/admin/vendedores` y exige `ROLE_ADMIN`.
- Pedidos, usuarios, carritos y vendedores ya no están en la API pública.

## 3. Compra
La página de pago daba error 500 y llamaba a una dirección que no existía.
- `PedidoService::crearDesdeCarrito` lo hace todo en una transacción: o se guarda todo o nada.
- Las zapatillas se bloquean mientras se compra, para no vender dos veces el último par.
- `CalculadoraPedido` es el único sitio que calcula importes, en céntimos enteros. Gestión 4 % y envío de 15 €, gratis si pasa de 100 €: son las tarifas que ya tenía la página del carrito.
- El precio se congela en el pedido. El pago es **simulado**.

## 4. Archivos, formularios y textos
- `ValidadorArchivos` mira el contenido del archivo, no su nombre. Los documentos de identidad van a `privado/`.
- `ProteccionCsrfSubscriber` protege todas las peticiones que cambian datos, también las rutas nuevas.
- Los textos de los usuarios se escapan (`Tienda.esc` en JavaScript, Twig en las plantillas).
- Inicio de sesión con token CSRF, límite de intentos y «Recordarme» de verdad. Contraseña nueva: 8 caracteres.

## 5. Symfony 8.2 y pruebas
Symfony 8.0 dejó de tener soporte en julio de 2026. Las pruebas están en `tests/`: `php bin/phpunit`.

## 6. Páginas
- «Editar perfil», «Editar zapatilla» y el panel de vendedor salían en blanco: usaban un bloque de Twig que no existe.
- Se han quitado datos inventados (número de zapatillas, subidas de precio al azar, «última venta», autenticidad garantizada, envíos) y enlaces que no llevaban a nada. Un aviso dice que es una demostración.

## Archivos quitados
Copias duplicadas o que nadie usaba (siguen en el historial de git): `CarritoController`, y las plantillas `carrito/shop`, `home/dashboard`, `vendedor/panel`, `zapatillas/crear` y `zapatillas/editar`. Quedan sin usar `AuthService`, `ValidatorService` y `LoginDTO`.

## Al actualizar una copia que ya tenga datos
Haz antes una copia de la base de datos. Luego `composer install` y `php bin/console doctrine:migrations:migrate`. Si hay dos cuentas con el mismo correo, la migración se para y dice cuáles. Mueve los documentos de `public/uploads/documentos/` a `privado/documentos/`.

## Lo que falta para ser una tienda real
Cobro real, correos, recuperar la contraseña, textos legales, y que el vendedor vea sus ventas. La app Android necesita cambiar su dirección a `/api/v1/zapatillas`; no se ha probado.

# Rediseño (31 de diciembre de 2026)

Hecho con apoyo de IA.

- **Estilos:** cada plantilla llevaba sus estilos dentro y muchos se contradecían. Ahora todo está en `public/css/tienda.css` y las plantillas solo tienen contenido.
- **Marcas:** se han quitado las fotos y los nombres de marcas reales. Las 12 zapatillas de ejemplo son de marcas inventadas (Zancal, Trotabarro y Bordillo) y sus fotos son imágenes en 3D hechas para el proyecto.
- **Girar la zapatilla:** `public/js/giro.js` descarga 24 fotos y pinta en un `<canvas>` la que toca según cuánto se arrastra. Sin JavaScript queda una foto fija, y si el sistema pide menos movimiento no hay animación automática.
- **Sin foto:** si un vendedor no sube imagen, la tarjeta lo dice. Antes ponía una foto de otra zapatilla descargada de otra web.
- **Idioma:** quedaban textos en inglés en el registro y en los títulos de página.
- **Quitado:** `ImageService`, que no usaba nadie, y `assets/styles/app.css`, que pisaba los estilos de las plantillas.

Si tu base de datos tiene las zapatillas de ejemplo antiguas, bórralas antes de cargar las nuevas: `php bin/console app:delete-seed-data` y después `php bin/console app:seed-data`.
