# GamerFest: guía paso a paso para subirlo a cPanel

Esta guía está pensada para alguien que nunca ha desplegado Laravel. La captura muestra el administrador de archivos en `/home/biznetiq` con las carpetas `public_html` y `gamerfestespel.com`. También indicaste `public_html/gamerespel`; confirma cuál de esas rutas sirve realmente tu dominio antes de copiar los archivos.

## 1. Antes de empezar: protege las contraseñas

El archivo `.env.cpanel.example` es solo una plantilla: no subas un `.env` real a Git ni lo dejes dentro de una carpeta pública.

La contraseña de aplicación de Gmail que compartiste quedó expuesta. Revócala en **Cuenta de Google → Seguridad → Contraseñas de aplicaciones** y genera una nueva. Si la contraseña MySQL que estaba en la plantilla era vigente, cámbiala también en cPanel y actualiza la configuración privada.

## 2. Prepara el proyecto en Windows

Abre PowerShell en `C:\DEV\GamerFest` y compila los archivos de frontend:

```powershell
cd C:\DEV\GamerFest
npm ci
npm run build
```

Prepara un ZIP del proyecto, excluyendo dependencias, credenciales, archivos privados y ZIP antiguos:

```powershell
$excluir = @('.env', '.git', 'vendor', 'node_modules', 'storage')
$archivos = Get-ChildItem -Force | Where-Object {
    ($excluir -notcontains $_.Name) -and ($_.Extension -ne '.zip')
}
Compress-Archive -Path $archivos.FullName `
    -DestinationPath "$env:USERPROFILE\Desktop\gamerfest-cpanel.zip" -Force
```

El ZIP debe incluir `public/build`, generado por `npm run build`. No incluyas tu `.env` local, comprobantes de pago, `storage` ni `node_modules`.

## 3. Sube el código fuera de `public_html`

1. Entra a cPanel y abre **File Manager / Administrador de archivos**.
2. En la columna izquierda entra a **Home (`/home/biznetiq`)**, que es la carpeta que aparece en tu captura.
3. Crea ahí una carpeta llamada `gamerfest-app`. Debe quedar al mismo nivel que `public_html`, no dentro.
4. Entra a `gamerfest-app`, pulsa **Upload**, selecciona `gamerfest-cpanel.zip` y espera a que termine.
5. Regresa al administrador de archivos, selecciona el ZIP y pulsa **Extract** dentro de `gamerfest-app`.
6. Comprueba que ves directamente `artisan`, `app`, `bootstrap`, `config`, `database`, `public`, `resources` y `composer.json`. Si ves una carpeta contenedora adicional, mueve su contenido a `gamerfest-app`.
7. Elimina el ZIP subido cuando hayas comprobado la extracción.

La aplicación completa queda en:

```text
/home/biznetiq/gamerfest-app
```

No pongas `app/`, `vendor/`, `.env`, `storage/` ni `database/` dentro de una carpeta pública.

## 4. Averigua qué carpeta es la raíz pública del dominio

La **document root** determina qué carpeta corresponde a `https://tu-dominio/`. No la deduzcas solo por el nombre de una carpeta.

1. En cPanel abre **Domains / Dominios**.
2. Busca el dominio que vas a usar y anota el valor exacto de **Document Root**.
3. En **File Manager**, confirma que esa ruta exista.

gamerfestespel.com 

En tu cuenta podría ser alguna de estas rutas:

```text
/home/biznetiq/public_html/gamerespel
/home/biznetiq/gamerfestespel.com
/home/biznetiq/public_html
```

La captura muestra `gamerfestespel.com` como carpeta hermana de `public_html`; si **Domains** indica esa ruta, usa esa carpeta. `public_html/gamerespel` solo es la raíz del dominio si **Domains** lo confirma; de lo contrario puede ser una subcarpeta y la página abriría en una URL diferente.

### Copia únicamente los archivos públicos

En el administrador de archivos, abre `gamerfest-app/public` y copia **su contenido** a la document root confirmada en el paso anterior. Deben quedar allí `index.php`, `.htaccess`, `build/`, `imgGames/`, `images/` y `reglamento/`.

En el menú **Settings** del File Manager activa **Show Hidden Files (dotfiles)** para ver y copiar `.htaccess`. Si el ZIP no incluyó ese archivo, súbelo aparte desde `public/.htaccess`.

### Si la portada abre, pero `/login` y `/register` dan 404

En este despliegue, las rutas `/index.php/login` y `/index.php/register` llegan a Laravel, pero las mismas rutas sin `index.php` devuelven 404. Esto indica que el servidor no está aplicando las reglas de reescritura de `.htaccess`; las rutas de Laravel y la base de datos no son el problema.

1. En **cPanel → Domains**, confirma la **Document Root** exacta del dominio.
2. En **File Manager**, activa la visualización de archivos ocultos y abre esa Document Root. El archivo `.htaccess` debe estar junto al `index.php` público; no basta con que exista solo en `/home/biznetiq/gamerfest-app/public`.
3. Haz una copia de respaldo del `.htaccess` actual antes de editarlo.
4. Conserva los bloques que cPanel ya generó para PHP y agrega al final del archivo las reglas Laravel que aparecen abajo. No reemplaces el archivo completo: esas reglas de PHP seleccionan PHP 8.4 y configuran el registro de errores.
5. Prueba de nuevo `https://gamerfestespel.com/login` y `https://gamerfestespel.com/register`. Las URL con `index.php` son solo una comprobación temporal, no la solución definitiva.

Añade estas reglas al final del `.htaccess` que ya está en la Document Root:

```apache
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]

    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

Si `.htaccess` está junto al `index.php` público y aun así no surte efecto, pide al hosting que habilite `mod_rewrite` y permita las reglas `.htaccess` (`AllowOverride`) en la Document Root del dominio.

### Conecta el sitio con el código privado

Edita el `index.php` que copiaste a la document root. Busca las tres rutas que apuntan a `../storage`, `../vendor` y `../bootstrap`, y sustitúyelas por la ruta absoluta de la carpeta privada:

```php
if (file_exists($maintenance = '/home/biznetiq/gamerfest-app/storage/framework/maintenance.php')) {
    require $maintenance;
}

require '/home/biznetiq/gamerfest-app/vendor/autoload.php';
$app = require_once '/home/biznetiq/gamerfest-app/bootstrap/app.php';
```

Si tu usuario o carpeta real difiere de `biznetiq/gamerfest-app`, reemplázalo por el valor exacto que muestra el File Manager. No edites el `public/index.php` que permanece dentro del código privado: edita la copia situada en la document root.

## 5. Crea la base MySQL y el usuario

1. En cPanel abre **MySQL Database Wizard**.
2. Crea una base de datos y un usuario con una contraseña nueva y fuerte.
3. Asigna el usuario a la base y concede **All Privileges**.
4. Anota el nombre completo de la base, usuario y contraseña; suelen llevar el prefijo de la cuenta cPanel.
5. El host suele ser `localhost`, pero confirma el valor con el proveedor.

No compartas estos datos ni los publiques. Si la base ya tiene información, haz un respaldo antes de continuar.

## 6. Personaliza e importa el SQL

En tu computadora, abre `database/gamerfest_cpanel.sql` y cambia:

- `@ADMIN_EMAIL`: un correo real al que tengas acceso.
- `@ADMIN_BCRYPT_HASH`: el hash bcrypt de una contraseña fuerte para el administrador.

Puedes generar el hash en **cPanel Terminal**. El texto se escribe en la terminal, así que no lo pegues en un comando ni lo guardes en el ZIP:

```bash
php -r 'echo password_hash(trim(fgets(STDIN)), PASSWORD_BCRYPT, ["cost" => 12]), PHP_EOL;'
```

Copia el hash resultante en el SQL, guarda el archivo personalizado y súbelo a un lugar temporal privado del servidor o impórtalo desde tu computadora:

1. Abre **phpMyAdmin** en cPanel.
2. Selecciona la base GamerFest que acabas de crear.
3. Abre la pestaña **Import**.
4. Elige el SQL personalizado, deja el formato en **SQL** y pulsa **Import**.
5. Espera el mensaje de finalización. Si aparece un error, no repitas a ciegas: revisa el mensaje y comprueba qué tablas ya se crearon.

El SQL usa `CREATE TABLE IF NOT EXISTS`, evita duplicar los datos iniciales y no contiene `DROP TABLE`, `DELETE FROM` ni `TRUNCATE`. Puede volverse a ejecutar sobre una base con el mismo esquema, usando el mismo correo de administrador. **No es una herramienta para convertir cualquier versión antigua de tablas**: si ya existía una base con estructura distinta, respáldala y no sustituyas tablas ni borres registros sin revisarlos.

Los límites se guardan en la base:

| Juego | Cupo |
| --- | ---: |
| Valorant | 8 equipos |
| Left 4 Dead 2 | 16 equipos |
| COD Mobile | 12 equipos |
| Dragon Ball Sparking Zero | 32 personas |
| Free Fire | 32 personas |
| FIFA 26 | 32 personas |
| Mortal Kombat XL | 32 personas |
| Smash Bros Ultimate | 16 personas |
| Clash Royale | 64 personas |
| Fortnite | 100 personas |
| King of Fighters | Sin límite |
| 40 (cartas físicas) | Sin límite |

En los juegos grupales se cuenta una inscripción por equipo. En los individuales se cuenta una inscripción por persona. Las inscripciones pendientes de pago reservan un cupo; las que tienen `estado = 'cancelado'` no lo ocupan.

El límite de equipos de la tabla es distinto al número de integrantes por equipo: al crear equipos se requieren exactamente 4 integrantes para Left 4 Dead 2 y 5 para COD Mobile y Valorant. El servidor también valida estas cantidades. Al editar un equipo existente se pueden cambiar los nombres, pero no agregar ni quitar integrantes. En el panel admin, la vista **Inscripciones** incluye el botón **Ver integrantes** para las inscripciones grupales.

## 7. Crea y edita el `.env` privado

Desde File Manager, en `/home/biznetiq/gamerfest-app`:

1. Copia `.env.cpanel.example`.
2. Renombra la copia a `.env`.
3. Edita `.env` y completa como mínimo:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://TU-DOMINIO-REAL

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=CPANEL_DATABASE_NAME
DB_USERNAME=CPANEL_DATABASE_USER
DB_PASSWORD=CONTRASENA_MYSQL_NUEVA
```

Usa los nombres con prefijo exactamente como aparecen en **MySQL Database Wizard**. Deja `APP_KEY` vacío solo para la primera instalación; se generará en el siguiente paso. No copies el `.env` a `public_html`.

### Configura el correo

**Si enviarás desde Gmail** (el host y puerto que usabas son los correctos para Gmail):

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=TU_CUENTA_GMAIL
MAIL_PASSWORD=NUEVA_CONTRASENA_DE_APLICACION
MAIL_FROM_ADDRESS=TU_CUENTA_GMAIL
MAIL_FROM_NAME="${APP_NAME}"
```

Activa la verificación en dos pasos de Google y genera una **contraseña de aplicación**. No uses la contraseña normal de Gmail. Pega la contraseña de aplicación sin los espacios de presentación y haz que `MAIL_FROM_ADDRESS` coincida con la cuenta autenticada (o con un alias que Gmail ya haya verificado).

Gmail sirve para una prueba o un volumen moderado; para envíos masivos o campañas, usa un proveedor transaccional o el servicio de correo recomendado por tu hosting y revisa sus cuotas y reglas antispam.

Para instrucciones completas de Gmail, Cron Jobs y pruebas de envío, consulta la [guía de correo y Cron para cPanel](./configurar-correos-y-cron-cpanel.md).

**Si enviarás desde un buzón de tu dominio**, créalo en **cPanel → Email Accounts** y abre **Connect Devices** para copiar el servidor saliente, puerto y seguridad que indique el hosting. Configura esos valores en `MAIL_HOST`, `MAIL_PORT` y `MAIL_SCHEME`; normalmente el puerto 587 usa `smtp` y el 465 usa `smtps`, pero sigue los datos exactos del proveedor. Usa ese buzón como `MAIL_USERNAME` y `MAIL_FROM_ADDRESS`.

## 8. Instala dependencias y aplica la migración

En cPanel abre **Terminal**. Comprueba PHP y Composer:

```bash
cd /home/biznetiq/gamerfest-app
php -v
composer --version
```

El dominio y la Terminal deben usar PHP 8.2 o superior con `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `dom`, `ctype`, `curl` y `zip`. Si `php` no corresponde a la versión elegida en **MultiPHP Manager**, pide al hosting la ruta exacta de su binario PHP CLI.

Si ves PHP 7.4 o `composer: command not found`, no continúes con esos comandos: sigue la [guía para corregir PHP y Composer en cPanel](./solucionar-php-y-composer-cpanel.md). En ella se explica cómo ejecutar Composer y Artisan usando explícitamente PHP 8.2+.

Instala el backend y genera la clave una sola vez:

```bash
cd /home/biznetiq/gamerfest-app
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate --force
php artisan migrate --force
php artisan migrate:status
```

`migrate` registra los índices únicos para impedir inscripciones duplicadas. El SQL ya trae esos índices cuando crea tablas nuevas; si las tablas existían, la migración los agrega. Si ya hay filas duplicadas, la migración se detiene y no borra ninguna: revisa esos duplicados y decide manualmente cómo resolverlos antes de reintentar.

Para revisar duplicados en phpMyAdmin antes de migrar, ejecuta estas consultas en la pestaña **SQL**:

```sql
SELECT user_id, id_juego, COUNT(*) AS cantidad
FROM inscripciones_individuales
GROUP BY user_id, id_juego
HAVING COUNT(*) > 1;

SELECT id_equipo, id_juego, COUNT(*) AS cantidad
FROM inscripciones_grupales
GROUP BY id_equipo, id_juego
HAVING COUNT(*) > 1;
```

Si devuelven filas, no las borres en bloque: identifica cada inscripción, conserva o combina manualmente la correcta y haz un respaldo primero.

No ejecutes `php artisan db:seed`: los juegos, roles, permisos y administrador inicial se importan desde el SQL. No vuelvas a generar `APP_KEY` después de la instalación inicial.

Prepara directorios privados y cachés:

```bash
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 9. Configura el worker para correos

El registro y el reenvío de correos se procesan mediante la cola. En tu cuenta, `command -v php` devuelve `/usr/local/bin/php`, que es PHP 7.4; **no uses esa ruta**. La ruta de PHP 8.4 que ya verificaste es `/usr/local/bin/ea-php84`. Puedes confirmarlo en Terminal:

```bash
/usr/local/bin/ea-php84 -v
```

Debe mostrar PHP 8.4. En **cPanel → Cron Jobs**, crea un trabajo cada minuto y pega la ruta completa en el campo del comando. Cron se ejecuta en otro proceso, así que no depende de la variable `PHP_BIN` que definiste en Terminal:

```bash
/usr/local/bin/ea-php84 /home/biznetiq/gamerfest-app/artisan queue:work database --stop-when-empty --tries=3 --timeout=90
```

Si el hosting tiene `flock`, antepónlo al comando para que no se solapen dos ejecuciones lentas:

```bash
/usr/bin/flock -n /home/biznetiq/.gamerfest-queue.lock /usr/local/bin/ea-php84 /home/biznetiq/gamerfest-app/artisan queue:work database --stop-when-empty --tries=3 --timeout=90
```

Si el hosting ofrece un worker persistente o Supervisor, configúralo también con PHP 8.4:

```bash
/usr/local/bin/ea-php84 /home/biznetiq/gamerfest-app/artisan queue:work database --sleep=3 --tries=3 --timeout=90
```

Ese comando queda ejecutándose continuamente y ocupa la Terminal. No lo dejes corriendo desde la Terminal de cPanel para producción: al cerrar la sesión el hosting puede terminar el proceso. Si lo iniciaste para probarlo ahí, vuelve a esa Terminal y presiona **Ctrl+C** antes de configurar el Cron, para evitar dos workers simultáneos. Usa el modo persistente solo si el hosting ofrece Supervisor o un administrador de procesos que lo mantenga activo.

Para comprobar si tienes esa opción, busca **Supervisor**, **Process Manager** o una función equivalente en cPanel. Si no aparece, pregunta al soporte del hosting si permiten workers persistentes y si pueden configurarlo con la ruta `/usr/local/bin/ea-php84`. En planes compartidos, lo habitual es usar el **Cron Jobs** del inicio de este paso.

Sin worker, los correos pueden quedar en la cola y no salir. No publiques errores detallados; revisa `storage/logs/laravel-*.log` y consulta los trabajos fallidos desde Terminal con `/usr/local/bin/ea-php84 /home/biznetiq/gamerfest-app/artisan queue:failed`.

## 10. Prueba la instalación

1. Abre `https://TU-DOMINIO-REAL/up`; debe responder `OK`.
2. Registra una cuenta de prueba con un correo propio y confirma que llega el email.
3. Prueba **Reenviar correo** y confirma que llega el nuevo mensaje.
4. Completa perfil, teléfono e inscripción; prueba también un juego grupal con un equipo.
5. En phpMyAdmin verifica que la inscripción quedó en la tabla correcta y el cupo se actualiza al recargar la página.
6. Cuando un juego alcance su límite, la tarjeta mostrará **CUPO LLENO** y el servidor rechazará otras solicitudes. Las inscripciones canceladas liberan el lugar.
7. Configura respaldos regulares de la base de datos y de `storage/app/private`.

## 11. Actualizaciones posteriores

No edites el mismo cambio tanto en cPanel como en tu PC. Para cambios en `resources/js/`, `resources/css/` o componentes Vue, trabaja en el código fuente de tu PC: el navegador carga los assets compilados de `build/`, no esos archivos directamente. Para publicar un cambio en `resources/js/components/NavMain.vue`:

1. En tu computadora, aplica el cambio al código fuente en `C:\DEV\GamerFest`.
2. Desde PowerShell, en la carpeta del proyecto, ejecuta:

   ```powershell
   cd C:\DEV\GamerFest
   npm ci
   npm run build
   ```

3. En cPanel File Manager, sube el contenido de `C:\DEV\GamerFest\public\build` a las dos ubicaciones:
   - `/home/biznetiq/gamerfest-app/public/build` para que Laravel lea el nuevo `manifest.json`.
   - `/home/biznetiq/gamerfestespel.com/build` para que el navegador descargue los assets públicos.

   En ambas ubicaciones reemplaza los archivos existentes y conserva `manifest.json` y toda la carpeta `assets`. No edites manualmente los archivos con hash.
4. Recarga el sitio con **Ctrl+F5**. Si aún ves el contenido anterior, prueba una ventana privada o limpia la caché del navegador/CDN.

También puedes compilar en **cPanel → Terminal** si Node.js y npm están instalados allí. Compruébalo con `node -v` y `npm -v`, y ejecuta `npm ci` y `npm run build` desde `/home/biznetiq/gamerfest-app`. Esto genera archivos en `/home/biznetiq/gamerfest-app/public/build`; luego copia ese `build` a `/home/biznetiq/gamerfestespel.com/build` para que el navegador pueda descargarlos. Si no tienes Node/npm o el proceso falla, compila en tu PC como arriba.

Los cambios solo de PHP/backend no requieren `npm run build`; sube los archivos backend modificados y ejecuta los comandos de Artisan de abajo cuando corresponda. Antes de actualizar, respalda la base de datos y los comprobantes privados. Sube el nuevo código y el `public/build` recién compilado; después, desde Terminal:

```bash
cd /home/biznetiq/gamerfest-app
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

No vuelvas a importar el SQL inicial en cada actualización. Las migraciones Laravel deben gestionar los cambios posteriores.

La migración `2026_11_17_000002_set_40_game_as_group` cambia el juego 40 a modalidad grupal al ejecutar `php artisan migrate --force`. Sus inscripciones antiguas individuales no se eliminan; revisa o limpia esas pruebas antes de migrar si no deben conservarse. La inscripción cuesta el doble del precio por persona: con un precio de $3 por persona, el total de la pareja es $6.
