# Urban Sole

Marketplace de zapatillas de demostración, con pago simulado, donde cualquier usuario puede comprar y, tras la aprobación de un administrador, también vender.

Proyecto full stack con **Symfony 8**, **API Platform** y **PostgreSQL**, que además sirve de backend a una [app Android en Kotlin Multiplatform](https://github.com/danilo29102004/appirbansoles).

![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-8.2-000000?style=flat-square&logo=symfony&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?style=flat-square&logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=flat-square&logo=docker&logoColor=white)

---

## ✨ Funcionalidades

**Compradores**
- Registro, login y perfil editable
- Catálogo con búsqueda, filtros, orden y fichas con varias imágenes
- Zapatillas que se giran arrastrando (24 fotos en un `<canvas>`, sin librerías), también con el teclado
- Carrito (añadir, actualizar cantidades, eliminar) y compra con **pago simulado**
- Historial de pedidos

**Vendedores**
- Solicitud para ser vendedor con subida de documentación
- Panel propio para crear, editar y gestionar sus zapatillas
- Subida de múltiples imágenes por producto

**Administración**
- Revisión de solicitudes de vendedor: aprobar o rechazar
- Listado de vendedores aprobados

**Diseño**
- Una sola hoja de estilos (`public/css/tienda.css`), tipografías servidas desde el propio proyecto y diseño adaptado a móvil
- Las zapatillas de ejemplo son inventadas y están modeladas en 3D con Blender

**API REST**
- `/api/v1`: catálogo público de solo lectura con API Platform
- `/api`: catálogo, carrito y compra para la web, con la sesión del usuario

**Seguridad**
- Voters para pedidos y zapatillas, `ROLE_ADMIN` para administrar y protección CSRF en todo lo que cambia datos
- Documentos de identidad fuera de la carpeta pública

## 🏗️ Arquitectura

```
src/
├── Controller/     # Controladores web y Controller/Api para la API REST
├── Service/        # Lógica de negocio (auth, carrito, pedidos, imágenes...)
├── Entity/         # Entidades Doctrine
├── Repository/     # Consultas a base de datos
├── Security/       # Inicio de sesión y voters (quién puede hacer qué)
├── DTO/            # Objetos de entrada/salida
└── Command/        # Comandos de consola (datos de prueba)
templates/          # Vistas Twig
migrations/         # Migraciones de Doctrine
docs/               # Documentación de la API y del sistema de vendedores
```

Los controladores son finos y delegan en la capa de **servicios**, de forma que la web y la API reutilizan la misma lógica.

**Modelo de datos:** `Usuario` → `Comprador` / `Vendedor` · `Zapatilla` → `Categoria`, `ZapatillaImagen` · `Carrito` · `Pedido` → `DetallePedido`

## 🚀 Puesta en marcha

**Requisitos:** PHP 8.4, Composer, Docker y [Symfony CLI](https://symfony.com/download) (opcional).

```bash
git clone https://github.com/danilo29102004/UrbanSales.git
cd UrbanSales

composer install

# Base de datos PostgreSQL en Docker
docker compose up -d

# Crear el esquema
php bin/console doctrine:migrations:migrate

# Cargar 12 zapatillas de ejemplo, de marcas inventadas (opcional)
php bin/console app:seed-data

# Arrancar el servidor
symfony serve        # o: php -S localhost:8000 -t public
```

Abre http://localhost:8000. Con los datos de prueba hay una cuenta de vendedor: `juan.test@example.com` / `password123`.

Para administrar, regístrate en la web y ejecuta `php bin/console app:hacer-admin tu@correo.es`.

**Sin Docker ni PostgreSQL** (solo para probar): crea `.env.local` con esta línea y usa `php bin/console doctrine:schema:create` en lugar de las migraciones.

```
DATABASE_URL="sqlite:///%kernel.project_dir%/var/tienda.db"
```

## ✅ Pruebas

```bash
php bin/phpunit
```

Usan SQLite, así que no necesitan PostgreSQL.

> Para usar tu propia base de datos, crea un archivo `.env.local` con tu `DATABASE_URL`. Ese archivo no se sube al repositorio.

Para borrar los datos de prueba: `php bin/console app:delete-seed-data`

## 📚 Documentación

- [Cambios de diciembre de 2026 y su porqué](docs/CAMBIOS.md)
- [Documentación de la API](docs/API_DOCS.md)
- [Sistema de vendedores](docs/VENDEDOR_SYSTEM.md)

## 👤 Autor

**Daniel Villegas** — [GitHub](https://github.com/danilo29102004) · danilo29102004@gmail.com
