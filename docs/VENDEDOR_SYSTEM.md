# Vendedores

1. El usuario envía su DNI o NIE y un documento (PDF, JPG o PNG, hasta 5 MB) en `/vendedor/solicitar`. Queda en `PENDIENTE`.
2. Un administrador la revisa en `/admin/vendedores` y la pasa a `APROBADO` o `RECHAZADO`.
3. Aprobado, gestiona sus zapatillas en `/vendedor/zapatillas`.

El documento se guarda en `privado/documentos/`, fuera de `public/`: no tiene dirección web y solo lo descarga un administrador. No se avisa por correo del resultado.

## Permisos

- **Administrador**: `ROLE_ADMIN`, con `php bin/console app:hacer-admin correo@ejemplo.es` (y `--quitar`).
- **Vender**: no es un rol. `ZapatillaVoter` mira el estado de la solicitud en cada petición.
- **Editar o eliminar**: además, la zapatilla tiene que ser suya. Con pedidos no se elimina; se pone stock 0.
