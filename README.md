# Portal de Clientes · Emblems 3D

Portal para clientes que consume la misma base de datos del ERP (`e3dusa2.0`). Permite consultar cotizaciones, autorizarlas o rechazarlas con firma digital, revisar formatos de autorización de diseño y dar seguimiento a la producción.

## Requisitos

- PHP 8.1+ con extensiones habituales de Laravel
- Composer
- Node.js 18+
- MySQL con la base del ERP

## Configuración

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Variables relevantes en `.env`:

```dotenv
DB_DATABASE=e3dusa2.0
DB_USERNAME=root
DB_PASSWORD=

# URL del ERP desde donde se sirven las imágenes de productos y diseños
PORTAL_MEDIA_BASE_URL=https://intranetemblems3d.dtw.com.mx

# Usuarios internos que reciben notificaciones de dirección
PORTAL_DIRECTION_USER_IDS=2,3
```

### Inicio de sesión

El cliente entra con su **número de cliente** (`branches.client_number`) o, si aún no tiene número asignado, con el **ID de su sucursal**. La contraseña vive en `branches.password`.

## Estructura del ERP utilizada

| Módulo | Tablas |
| --- | --- |
| Autenticación / clientes | `branches`, `contacts`, `contact_details` |
| Cotizaciones | `quotes`, `quote_products`, `products`, `branch_price_history` |
| Catálogo | `products`, `branch_price_history`, `branch_suggested_products`, `brands`, `product_families` |
| Diseños | `design_authorizations`, `design_orders`, `design_categories` |
| Producción | `sales`, `sale_products`, `productions` |
| Archivos | `media` (Spatie Media Library) |

Las imágenes del ERP se resuelven contra `PORTAL_MEDIA_BASE_URL`. Las firmas capturadas en el portal se guardan en el almacenamiento propio del portal y se sirven mediante la ruta `media/{media}`.

## Desarrollo

```bash
php artisan serve
npm run dev
```

## Validación

```bash
npm run build
php artisan test tests/Feature/PortalSmokeTest.php
```

`PortalSmokeTest` cubre login (ID y número de cliente), dashboard, cotizaciones (aceptar con firma, rechazar, solicitar), diseños (autorizar) y catálogo.