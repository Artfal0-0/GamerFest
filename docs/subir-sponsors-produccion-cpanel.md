# Subir sponsors e imagenes a GamerFest en produccion (cPanel)

Esta guia agrega los logos de los sponsors y sus registros en la base de datos de produccion.

## Antes de empezar

Ten listos estos datos:

- Nombre del sponsor.
- Nombre exacto del archivo de imagen.
- URL opcional del sponsor.
- Ruta privada de la aplicacion, por ejemplo `/home/biznetiq/gamerfest-app`.
- Document Root real del dominio, comprobado en **cPanel -> Domains -> Manage**.

El sitio busca las imagenes con rutas como:

```text
/images/sponsors/amaterasu.webp
/images/sponsors/importadora_moly.webp
/images/sponsors/kushinada.webp
```

## 1. Optimiza los logos

En la computadora, usa preferiblemente formato WebP y nombres escritos con minusculas. Evita espacios y caracteres especiales.

Ejemplo:

```text
amaterasu.webp
importadora_moly.webp
kushinada.webp
```

## 2. Identifica la carpeta publica real

Puede haber dos layouts segun como este desplegada la aplicacion.

### Layout A: Laravel esta fuera de public_html

Cuando la Document Root apunta directamente a la carpeta privada `public/`, la carpeta de las imagenes es:

```text
/home/biznetiq/gamerfest-app/public/images/sponsors
```

### Layout B: el contenido de public/ fue copiado a public_html

Si el dominio esta configurado con una ruta como `/home/biznetiq/gamerfestespel.com` o `/home/biznetiq/public_html/gamerespel`, la carpeta puede ser:

```text
[DOCUMENT_ROOT]/images/sponsors
```

Confirma la ruta exacta en **cPanel -> Domains -> Manage -> Document Root**.

## 3. Sube los logos con cPanel File Manager

1. En cPanel abre **File Manager**.
2. Entra a la carpeta publica identificada en el paso anterior.
3. Abre o crea la carpeta `images`.
4. Dentro de `images`, abre o crea la carpeta `sponsors`.
5. Entra a `sponsors`.
6. Pulsa **Upload**.
7. Selecciona `amaterasu.webp`, `importadora_moly.webp` y `kushinada.webp`.
8. Espera a que aparezca la barra de carga completa.
9. Cierra la pantalla de carga y comprueba que los tres archivos estan en la carpeta.

Prueba cada imagen directamente desde el navegador:

```text
https://tu-dominio/images/sponsors/amaterasu.webp
https://tu-dominio/images/sponsors/importadora_moly.webp
https://tu-dominio/images/sponsors/kushinada.webp
```

Si una imagen no abre, verifica que el nombre y la ruta coincidan exactamente.

## 4. Agrega los sponsors a la base de produccion

Haz primero un respaldo desde **cPanel -> phpMyAdmin -> Export**.

### Opcion A: registrar con Terminal

Entra a la carpeta privada de la aplicacion:

```bash
cd /home/biznetiq/gamerfest-app
/usr/local/bin/ea-php84 artisan tinker
```

No uses `php artisan tinker` directamente: en esta cuenta `php` corresponde a PHP 7.4 y Laravel no puede ejecutarse con esa version. `/usr/local/bin/ea-php84` es el PHP 8.4 configurado para el hosting.

Ejecuta:

```php
use App\Models\Sponsor;

Sponsor::updateOrCreate(
    ['nombre' => 'Amaterasu'],
    [
        'url_pagina' => null,
        'url_imagen' => '/images/sponsors/amaterasu.webp',
        'active' => true,
    ]
);

Sponsor::updateOrCreate(
    ['nombre' => 'Importadora Moly'],
    [
        'url_pagina' => null,
        'url_imagen' => '/images/sponsors/importadora_moly.webp',
        'active' => true,
    ]
);

Sponsor::updateOrCreate(
    ['nombre' => 'Kushinada'],
    [
        'url_pagina' => 'https://www.instagram.com/kushinada.glasspainting_ec?hvrq=MXdzZ203Y292dXo3Zg==',
        'url_imagen' => '/images/sponsors/kushinada.webp',
        'active' => true,
    ]
);

exit
```

`updateOrCreate` evita crear otro registro si vuelves a ejecutar el mismo nombre.

### Opcion B: registrar desde phpMyAdmin

1. En cPanel abre **phpMyAdmin**.
2. Selecciona la base de datos de produccion.
3. Abre la tabla `sponsors`.
4. Pulsa **Insert**.
5. Para cada sponsor completa:

| Campo | Amaterasu | Importadora Moly | Kushinada |
|---|---|---|---|
| nombre | Amaterasu | Importadora Moly | Kushinada |
| url_pagina | Vacío/NULL | Vacío/NULL | URL completa de Instagram |
| url_imagen | `/images/sponsors/amaterasu.webp` | `/images/sponsors/importadora_moly.webp` | `/images/sponsors/kushinada.webp` |
| active | `1` | `1` | `1` |

Para Kushinada:

```text
https://www.instagram.com/kushinada.glasspainting_ec?hvrq=MXdzZ203Y292dXo3Zg==
```

Ejecuta una insercion independiente por cada sponsor.

### SQL directo para phpMyAdmin

En **phpMyAdmin -> SQL**, ejecuta este bloque para insertar los tres sponsors:

```sql
INSERT INTO sponsors (
    nombre,
    url_pagina,
    url_imagen,
    active,
    created_at,
    updated_at
)
VALUES
(
    'Amaterasu',
    NULL,
    '/images/sponsors/amaterasu.webp',
    1,
    NOW(),
    NOW()
),
(
    'Importadora Moly',
    NULL,
    '/images/sponsors/importadora_moly.webp',
    1,
    NOW(),
    NOW()
),
(
    'Kushinada',
    'https://www.instagram.com/kushinada.glasspainting_ec?hvrq=MXdzZ203Y292dXo3Zg==',
    '/images/sponsors/kushinada.webp',
    1,
    NOW(),
    NOW()
);
```

Para evitar duplicados si vuelves a ejecutar el SQL, usa:

```sql
INSERT INTO sponsors (nombre, url_pagina, url_imagen, active, created_at, updated_at)
SELECT 'Amaterasu', NULL, '/images/sponsors/amaterasu.webp', 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM sponsors WHERE nombre = 'Amaterasu');

INSERT INTO sponsors (nombre, url_pagina, url_imagen, active, created_at, updated_at)
SELECT 'Importadora Moly', NULL, '/images/sponsors/importadora_moly.webp', 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM sponsors WHERE nombre = 'Importadora Moly');

INSERT INTO sponsors (nombre, url_pagina, url_imagen, active, created_at, updated_at)
SELECT 'Kushinada',
       'https://www.instagram.com/kushinada.glasspainting_ec?hvrq=MXdzZ203Y292dXo3Zg==',
       '/images/sponsors/kushinada.webp',
       1,
       NOW(),
       NOW()
WHERE NOT EXISTS (SELECT 1 FROM sponsors WHERE nombre = 'Kushinada');
```

Para comprobar los registros:

```sql
SELECT id, nombre, url_pagina, url_imagen, active
FROM sponsors
WHERE nombre IN ('Amaterasu', 'Importadora Moly', 'Kushinada');
```

## 5. Verifica el resultado

Desde la carpeta privada de la aplicacion ejecuta:

```bash
/usr/local/bin/ea-php84 artisan tinker
```

```php
use App\Models\Sponsor;

Sponsor::whereIn('nombre', [
    'Amaterasu',
    'Importadora Moly',
    'Kushinada',
])->get(['id', 'nombre', 'url_pagina', 'url_imagen', 'active']);

exit
```

Los tres registros deben aparecer con `active = 1`.

Luego limpia las caches de Laravel:

```bash
/usr/local/bin/ea-php84 artisan optimize:clear
/usr/local/bin/ea-php84 artisan config:cache
/usr/local/bin/ea-php84 artisan route:cache
/usr/local/bin/ea-php84 artisan view:cache
```

Finalmente abre:

```text
https://tu-dominio/#sponsors
```

Recarga con `Ctrl+F5` para evitar una copia anterior del frontend.

## 6. Actualizar un logo existente

Para reemplazar una imagen conserva el mismo nombre de archivo y sube la nueva version desde cPanel.

Si el navegador sigue mostrando el logo anterior:

1. Borra el caché del navegador.
2. Cambia temporalmente el nombre del archivo.
3. Actualiza `url_imagen` con el nuevo nombre.

## 7. Desactivar un sponsor temporalmente

No tienes que eliminarlo de la base de datos. Desde phpMyAdmin cambia `active` de `1` a `0`.

Desde Tinker:

```php
use App\Models\Sponsor;

Sponsor::where('nombre', 'Nombre del sponsor')->update(['active' => false]);
```

El sponsor dejara de aparecer mientras no tenga `active = 1`.
