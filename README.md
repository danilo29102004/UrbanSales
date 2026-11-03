# UrbanSales 👟

Marketplace de zapatillas donde cualquier usuario puede comprar y, tras la aprobación de un administrador, también vender.

Proyecto full stack con **Symfony 8**, **API Platform** y **PostgreSQL**, que además sirve de backend a una [app Android en Kotlin Multiplatform](https://github.com/danilo29102004/appirbansoles).

![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-8-000000?style=flat-square&logo=symfony&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?style=flat-square&logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=flat-square&logo=docker&logoColor=white)

---

## ✨ Funcionalidades

**Compradores**
- Registro, login y perfil editable
- Catálogo de zapatillas con fichas de producto y varias imágenes
- Carrito (añadir, actualizar cantidades, eliminar, vaciar) y checkout
- Historial de pedidos

**Vendedores**
- Solicitud para ser vendedor con subida de documentación
- Panel propio para crear, editar y gestionar sus zapatillas
- Subida de múltiples imágenes por producto

**Administración**
- Revisión de solicitudes de vendedor: aprobar o rechazar
- Listado de vendedores aprobados

**API REST**
- Endpoints de catálogo y carrito expuestos con API Platform
- Seguridad por roles (`ROLE_USER`, `ROLE_SELLER`, `ROLE_ADMIN`) y CORS configurado para clientes externos

## 🏗️ Arquitectura

```
src/
├── Controller/     # Controladores web y Controller/Api para la API REST
├── Service/        # Lógica de negocio (auth, carrito, pedidos, imágenes...)
├── Entity/         # Entidades Doctrine
├── Repository/     # Consultas a base de datos
├── Security/       # Autenticación y control de acceso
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

# Cargar datos de prueba (opcional)
php bin/console app:seed-data

# Arrancar el servidor
symfony serve        # o: php -S localhost:8000 -t public
```

Abre http://localhost:8000.

> Para usar tu propia base de datos, crea un archivo `.env.local` con tu `DATABASE_URL`. Ese archivo no se sube al repositorio.

Para borrar los datos de prueba: `php bin/console app:delete-seed-data`

## 📚 Documentación

- [Documentación de la API](docs/API_DOCS.md)
- [Sistema de vendedores](docs/VENDEDOR_SYSTEM.md)
- [Subida de zapatillas e imágenes](docs/SISTEMA_CARGA_ZAPATILLAS.md)

## 👤 Autor

**Daniel Villegas** — [GitHub](https://github.com/danilo29102004) · danilo29102004@gmail.com
