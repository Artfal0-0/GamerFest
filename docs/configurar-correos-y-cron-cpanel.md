# Configurar correo y Cron Jobs en cPanel

GamerFest necesita dos cosas para enviar verificaciones y reenvíos: credenciales SMTP válidas en `.env` y un Cron Job que procese la cola de correos. La opción **Correo electrónico cron** de cPanel solo envía avisos sobre la salida del comando Cron; no configura el correo de los usuarios.

## 1. Protege la cuenta de Gmail

La contraseña de aplicación de Gmail que se había usado quedó expuesta en una plantilla de configuración. Revócala en **Cuenta de Google → Seguridad → Contraseñas de aplicaciones** y genera una nueva. No reutilices esa contraseña ni uses la contraseña normal de Gmail.

Google requiere la verificación en dos pasos para crear contraseñas de aplicación. Si la opción no aparece en la cuenta, usa el correo saliente recomendado por el hosting o un proveedor SMTP transaccional.

## 2. Configura SMTP en el `.env` privado

En **cPanel → File Manager**, abre `/home/biznetiq/gamerfest-app/.env`. Edita ese archivo privado; no lo copies dentro de `public_html`. Configura Gmail así, reemplazando los valores de ejemplo:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=TU_CUENTA_GMAIL
MAIL_PASSWORD=TU_NUEVA_CONTRASENA_DE_APLICACION
MAIL_FROM_ADDRESS=TU_CUENTA_GMAIL
MAIL_FROM_NAME="${APP_NAME}"
```

`MAIL_USERNAME` y `MAIL_FROM_ADDRESS` deben ser la cuenta de Gmail autenticada, o una dirección remitente/alias que Google haya verificado. Pega la nueva contraseña de aplicación sin los espacios que Google muestra para facilitar su lectura. Guarda el `.env` sin compartirlo ni subirlo al repositorio.

Después de guardar, actualiza la caché de configuración desde **cPanel → Terminal**:

```bash
/usr/local/bin/ea-php84 /home/biznetiq/gamerfest-app/artisan config:clear
/usr/local/bin/ea-php84 /home/biznetiq/gamerfest-app/artisan config:cache
```

Usa `/usr/local/bin/ea-php84`, no `/usr/local/bin/php`: en esta cuenta el segundo ejecutable usa PHP 7.4.

## 3. Añade el Cron Job que procesa los correos

En cPanel busca y abre **Cron Jobs / Trabajos de cron**.

1. En **Configuración común**, selecciona **Once Per Minute / Una vez por minuto**. Si no hay esa opción, configura minuto `*`, hora `*`, día `*`, mes `*` y día de la semana `*`.
2. En **Comando**, pega esta línea completa:

   ```bash
   /usr/bin/flock -n /home/biznetiq/.gamerfest-queue.lock /usr/local/bin/ea-php84 /home/biznetiq/gamerfest-app/artisan queue:work database --stop-when-empty --tries=3 --timeout=90
   ```

   `flock` evita que se solapen ejecuciones si una tarda más de un minuto. Si el hosting indica que `flock` no está disponible, usa el comando sin ese prefijo:

   ```bash
   /usr/local/bin/ea-php84 /home/biznetiq/gamerfest-app/artisan queue:work database --stop-when-empty --tries=3 --timeout=90
   ```

3. Guarda el trabajo y comprueba que aparezca en **Trabajos de cron actuales**.

La opción **Enviar un correo electrónico con la salida cada vez que se ejecute un trabajo cron** es independiente del correo de GamerFest. Puedes desactivarla para no recibir avisos de Cron cada minuto; esto **no** desactiva los correos de verificación del sitio.

No uses en Cron el comando persistente con `queue:work --sleep=3`, ni dejes ese comando ejecutándose desde Terminal. El comando de arriba termina cuando la cola queda vacía; el Cron vuelve a iniciarlo al siguiente minuto para revisar nuevos correos.

## 4. Prueba el envío

1. Espera al siguiente minuto después de guardar el Cron Job.
2. Registra una cuenta de prueba con un correo al que tengas acceso o usa **Reenviar correo**.
3. Revisa la bandeja de entrada y spam. El mensaje puede tardar hasta un minuto en salir porque el Cron revisa la cola una vez por minuto.
4. Si no llega, desde Terminal revisa los trabajos fallidos:

   ```bash
   /usr/local/bin/ea-php84 /home/biznetiq/gamerfest-app/artisan queue:failed
   ```
GET
https://gamerfestespel.com/register
[HTTP/2 404  102ms]

	
GET
	https://gamerfestespel.com/register
Status
404
VersionHTTP/2
Transferred1 kB (796 B size)
Referrer Policystrict-origin-when-cross-origin
Request PriorityHighest
DNS ResolutionSystem

    	
    cache-control
    	private, no-cache, no-store, must-revalidate, max-age=0
    content-length
    	796
    content-type
    	text/html
    date
    	Tue, 17 Nov 2026 23:36:33 GMT
    pragma
    	no-cache
    X-Firefox-Spdy
    	h2
    	
    Accept
    	text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8
    Accept-Encoding
    	gzip, deflate, br, zstd
    Accept-Language
    	en-US,en;q=0.9
    Connection
    	keep-alive
    Cookie
    	XSRF-TOKEN=eyJpdiI6IjJSSkpsOVl6N1g4T0pPOWQ0N3hYTmc9PSIsInZhbHVlIjoiVGtJdlZwMnA4YnRHQ0I5RUYrQ2NRN3Zwd0ovWW5NREs3OUFibFA1U0xLTXJLVXUzSjVlbmNlbGk2ekNzM3dpZWc0N1E5ZGdSU1d6aVZHamxRWTVYUEFaTXZKS2greGFLSUlHMTI1Um9pN1RIR0VUcVo1WUxmU201QnhLTklyaXkiLCJtYWMiOiI3ODI1M2JiZDJhMjE5YWVhZjI1ODg5YTU1M2FhY2M4YjRhZWQ2MjJlNmIxNzQ3NzYxOWEyZWQ2YTBhYjc3NGIyIiwidGFnIjoiIn0%3D; gamerfest_session=eyJpdiI6IkUzSHF2Q3VrdDBJSGVDYWdkRWdKM2c9PSIsInZhbHVlIjoiaGd6bUhOYm1wZkIwSzZSQlJibXl4dm0veXRmZHpQeFg4TDF6UGIySytESHIzRkZSTG4xTFpqdUFrWHFvbGRxTnlzcVFqS0ZVVFZsYjVCV3d0UlYyaFZlOStEVlBMZXpMUUhwQUVVMHU5K1B5cVNobUh0QlJoTGdNSkdFR3ljbGsiLCJtYWMiOiJmMGUwNjA2M2JhMTFlOTBjNTVmMTkwMDE1ODQ2ODFjNzlhMDg2MDM2ZGIzODViNGFiNjI2OTQyNjRlYWQ3ZjcwIiwidGFnIjoiIn0%3D
    Host
    	gamerfestespel.com
    Priority
    	u=0, i
    Referer
    	https://gamerfestespel.com/
    Sec-Fetch-Dest
    	document
    Sec-Fetch-Mode
    	navigate
    Sec-Fetch-Site
    	same-origin
    Sec-Fetch-User
    	?1
    Sec-GPC
    	1
    TE
    	trailers
    Upgrade-Insecure-Requests
    	1
    User-Agent
    	Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0
   También revisa `storage/logs/laravel-*.log` en File Manager. Errores de autenticación SMTP suelen indicar que la contraseña de aplicación es incorrecta/revocada o que `MAIL_USERNAME` no coincide con la cuenta autorizada.

No ejecutes `db:seed` ni vuelvas a importar el SQL para configurar el correo. La conexión SMTP y el Cron no crean ni modifican las tablas de la base de datos.
