# cPanel: solucionar PHP 7.4 y Composer no encontrado

Esta guía continúa el paso 8 de la [guía paso a paso de despliegue](./guia-paso-a-paso-cpanel.md). En tu captura, Terminal informa PHP 7.4 y `composer: command not found`. No ejecutes todavía `composer install` ni comandos Artisan con ese PHP: GamerFest usa Laravel 12 y requiere PHP 8.2 o superior.

## 1. Selecciona PHP 8.2 o superior para el dominio

En cPanel:

1. Abre **MultiPHP Manager**.
2. Marca el dominio que usará GamerFest.
3. En **PHP Version**, elige PHP 8.2, 8.3 o 8.4, si el hosting las ofrece.
4. Pulsa **Apply**.

Esto cambia la versión web del dominio. **La versión de Terminal puede seguir siendo 7.4**: son configuraciones distintas en algunos hostings.

## 2. Encuentra el ejecutable PHP correcto para Terminal

Regresa a **cPanel → Terminal** y busca los ejecutables de EasyApache:

```bash
command -v ea-php84
command -v ea-php83
command -v ea-php82
```

Usa primero la versión que seleccionaste para el dominio. Por ejemplo, si `command -v ea-php84` devuelve `/usr/local/bin/ea-php84`, comprueba esa ruta:

```bash
/usr/local/bin/ea-php84 -v
/usr/local/bin/ea-php84 -m
```

En algunos servidores la ruta puede tener esta forma:

```text
/opt/cpanel/ea-php84/root/usr/bin/php
```

Usa solo una ruta que exista y que muestre PHP 8.2 o superior. Comprueba que la lista de extensiones incluya `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `dom`, `ctype`, `curl` y `zip`.

Para guardar la ruta y usarla en los comandos siguientes, sustituye el ejemplo por la ruta que sí existe en tu Terminal:

```bash
PHP_BIN=/usr/local/bin/ea-php84
"$PHP_BIN" -v
```

Si ninguno de los comandos `ea-php82`, `ea-php83` o `ea-php84` existe, contacta con soporte y envíales este texto:

> Necesito PHP CLI 8.2 o superior para mi cuenta cPanel, compatible con el PHP asignado al dominio, con las extensiones pdo_mysql, mbstring, openssl, fileinfo, xml, dom, ctype, curl y zip. ¿Cuál es la ruta absoluta del ejecutable PHP para usarlo desde Terminal y desde Cron?

Si el hosting solo ofrece PHP 7.4, GamerFest no puede ejecutarse allí con Laravel 12. Pide que habiliten PHP 8.2+ o cambia a un plan/hosting que lo ofrezca.

## 3. Instala Composer en tu cuenta si cPanel no lo incluye

Primero pregunta al hosting si Composer está instalado en una ruta alternativa. Si no está disponible, puedes instalar el PHAR oficial en tu carpeta personal, sin `sudo` ni permisos de administrador.

En Terminal:

```bash
cd "$HOME"
mkdir -p "$HOME/bin"

EXPECTED_CHECKSUM="$(curl -fsSL https://composer.github.io/installer.sig)"
curl -fsSLo composer-setup.php https://getcomposer.org/installer
ACTUAL_CHECKSUM="$(php -r "echo hash_file('sha384', 'composer-setup.php');")"

if [ "$EXPECTED_CHECKSUM" != "$ACTUAL_CHECKSUM" ]; then
    echo "La verificación del instalador de Composer falló; no lo ejecutes."
    rm -f composer-setup.php
    exit 1
fi

php composer-setup.php --install-dir="$HOME/bin" --filename=composer.phar
rm composer-setup.php
```

Si `curl` no existe o el servidor no permite descargas, detente y pide al hosting que instale Composer o que te indique su procedimiento oficial. No descargues Composer desde páginas de terceros.

El comando `composer` puede seguir sin aparecer en el `PATH`; no pasa nada. Ejecútalo pasando el PHP correcto y el archivo PHAR directamente. Desde la raíz de la aplicación:

```bash
cd /home/biznetiq/gamerfest-app
PHP_BIN=/usr/local/bin/ea-php84
"$PHP_BIN" "$HOME/bin/composer.phar" --version
```

Cambia `/usr/local/bin/ea-php84` por la ruta confirmada en el paso anterior. La salida de `composer.phar --version` debe mostrar Composer y el PHP 8.2+ que seleccionaste.

## 4. Continúa la instalación de GamerFest

Antes de ejecutar Artisan, comprueba que:

- Estás en `/home/biznetiq/gamerfest-app` y allí existe el archivo `artisan`.
- La base ya está creada en cPanel y el SQL inicial se importó en phpMyAdmin.
- Existe `.env` en esa misma carpeta privada, con los valores correctos de `APP_URL` y `DB_*`. No lo pongas dentro de la document root pública.
- `APP_KEY` está vacío solo si esta es la primera instalación.

Ejecuta cada comando usando el PHP seleccionado. **No uses `php artisan` sin el prefijo `"$PHP_BIN"`**, porque en tu cuenta `php` todavía puede apuntar a PHP 7.4.

```bash
cd /home/biznetiq/gamerfest-app
PHP_BIN=/usr/local/bin/ea-php84

"$PHP_BIN" "$HOME/bin/composer.phar" install --no-dev --optimize-autoloader --no-interaction

# Solo durante la primera instalación, si APP_KEY está vacío:
"$PHP_BIN" artisan key:generate --force

"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan migrate:status

# Crea los directorios requeridos por Laravel antes de limpiar las cachés.
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache

"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache
```

Sustituye de nuevo la ruta de ejemplo de `PHP_BIN` si el ejecutable real tiene otro nombre. No ejecutes `key:generate` en una instalación ya activa: cambiar la clave puede invalidar sesiones y datos cifrados.

No ejecutes `php artisan db:seed`: los juegos, permisos, roles y administrador inicial se cargan desde el SQL. `composer install` instala dependencias; no actualiza ni borra tus datos de la base.

Si `optimize:clear` muestra **“View path not found”**, normalmente falta `storage/framework/views` o no tiene permisos de escritura. Ejecuta las líneas `mkdir -p` y `chmod` anteriores y vuelve a correr `"$PHP_BIN" artisan optimize:clear`. Las demás cachés pueden haberse limpiado correctamente aunque la sección `views` haya fallado.

### Si `composer install` muestra errores

- **“PHP version must be …”**: estás ejecutando Composer con el PHP incorrecto. Revisa `"$PHP_BIN" -v` y utiliza esa misma variable antes de `composer.phar` y de `artisan`.
- **“ext-pdo_mysql”, “ext-mbstring” u otra extensión ausente**: en cPanel revisa **Select PHP Version / PHP Extensions** o solicita la extensión al hosting. Comprueba la versión CLI con `"$PHP_BIN" -m`.
- **No se puede descargar una dependencia / timeout**: el hosting puede bloquear conexiones salientes. Pide al soporte que habilite Composer/Packagist o que confirme su método recomendado para instalar dependencias.
- **Error de conexión MySQL**: revisa en `.env` `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`. Usa los nombres completos con prefijo que muestra cPanel y luego ejecuta `"$PHP_BIN" artisan config:clear` antes de volver a probar.
- **La migración informa inscripciones duplicadas**: no borres tablas ni ejecutes el SQL repetidamente. Sigue las consultas de revisión de duplicados en la guía principal y conserva o combina manualmente los registros apropiados antes de reintentar.

## 5. Completa el despliegue

Después de instalar dependencias y aplicar la migración:

1. Continúa con el Cron/worker de correos en la [guía principal](./guia-paso-a-paso-cpanel.md). En el Cron, usa la misma ruta PHP 8.2+ confirmada aquí, no el `php` genérico que devuelve 7.4.
2. Prueba `https://TU-DOMINIO/up`, registra una cuenta de prueba y confirma que llega el correo.

Para el Cron, por ejemplo, reemplaza la ruta y el usuario por los de tu cuenta:

```bash
/usr/local/bin/ea-php84 /home/biznetiq/gamerfest-app/artisan queue:work database --stop-when-empty --tries=3 --timeout=90
```
