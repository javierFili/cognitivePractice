# COGNITIVE X — Despliegue en Ubuntu + Nginx

Guía para un VPS con Ubuntu 22.04/24.04, sin Docker ni Redis. Sustituye `cognitivex.example.com` y las rutas
por las tuyas. Ningún secreto se escribe en este documento: todos van al `.env` del servidor.

## 1. Paquetes

```bash
sudo apt update
sudo apt install -y nginx mysql-server unzip git curl \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl php8.4-intl php8.4-bcmath php8.4-zip php8.4-gd
# Composer
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
# Node 22 (solo para compilar los assets; puede compilarse fuera del servidor)
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs
```

(En Ubuntu 22.04 PHP 8.4 se instala desde el PPA `ondrej/php`.)

## 2. Base de datos

```bash
sudo mysql_secure_installation
sudo mysql
```

```sql
CREATE DATABASE cognitive_x CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cognitive_x'@'localhost' IDENTIFIED BY '<contraseña-larga-aleatoria>';
GRANT ALL PRIVILEGES ON cognitive_x.* TO 'cognitive_x'@'localhost';
FLUSH PRIVILEGES;
```

Usa un usuario dedicado, nunca `root`, en producción.

## 3. Código

```bash
sudo mkdir -p /var/www/cognitive-x && sudo chown $USER:www-data /var/www/cognitive-x
git clone <tu-repositorio> /var/www/cognitive-x
cd /var/www/cognitive-x
composer install --no-dev --optimize-autoloader
npm ci && npm run build && rm -rf node_modules
cp .env.example .env && php artisan key:generate
```

Node (≥ 22.18) solo hace falta para compilar (`npm run build`): la aplicación no usa SSR ni Node en ejecución. Si
prefieres no tener Node en el servidor, compila en tu máquina o en CI y sube `public/build/`. El motor de la
Evaluación Cognitiva va dentro del build (no hay que copiar el test original al servidor).

PHP: para la importación de evaluaciones, `upload_max_filesize = 20M` y `post_max_size = 21M` en
`/etc/php/8.4/fpm/php.ini` (reinicia `php8.4-fpm`).

`.env` de producción (mínimo):

```dotenv
APP_NAME="COGNITIVE X"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://cognitivex.example.com
APP_LOCALE=es
DB_DATABASE=cognitive_x
DB_USERNAME=cognitive_x
DB_PASSWORD=<la de arriba>
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=smtp            # y los datos de tu proveedor de correo (invitaciones, verificación, recuperación)
# IA opcional: ver AI_INTEGRATION.md
AI_ENABLED=false
AI_PROVIDER=null
```

```bash
chmod 640 .env
sudo chown -R www-data:www-data storage bootstrap/cache
php artisan migrate --force --seed
php artisan cognitive:create-owner
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
```

## 4. Nginx

`/etc/nginx/sites-available/cognitive-x`:

```nginx
server {
    listen 80;
    server_name cognitivex.example.com;
    root /var/www/cognitive-x/public;
    index index.php;
    charset utf-8;
    # 21m: importación de la exportación JSON del test original (máx. 20 MB). El resto de peticiones son pequeñas
    # (la cola sin conexión envía lotes ≤ 800 KB).
    client_max_body_size 21m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Assets con hash: caché larga e inmutable.
    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    # El service worker y el manifest nunca deben cachearse mucho tiempo.
    location = /sw.js {
        add_header Cache-Control "no-cache";
        try_files $uri =404;
    }
    location = /manifest.webmanifest {
        default_type application/manifest+json;
        add_header Cache-Control "no-cache";
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* { deny all; }

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml application/manifest+json;
}
```

```bash
sudo ln -s /etc/nginx/sites-available/cognitive-x /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d cognitivex.example.com   # HTTPS (obligatorio para PWA, passkeys y cookies seguras)
```

Las cabeceras de seguridad (CSP con nonce, HSTS en HTTPS, etc.) las envía la aplicación; no las dupliques en Nginx.

## 5. Planificador y colas

```bash
sudo crontab -u www-data -e
```

```cron
* * * * * cd /var/www/cognitive-x && php artisan schedule:run >> /dev/null 2>&1
```

El planificador ejecuta `reports:weekly` cada lunes a las 06:00 (hora del servidor; los periodos se calculan en
la zona horaria de cada usuario).

Worker de colas (systemd) — `/etc/systemd/system/cognitive-x-queue.service`:

```ini
[Unit]
Description=COGNITIVE X queue worker
After=network.target mysql.service

[Service]
User=www-data
Group=www-data
Restart=always
WorkingDirectory=/var/www/cognitive-x
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl daemon-reload && sudo systemctl enable --now cognitive-x-queue
```

## 6. Copias de seguridad

```bash
sudo -u www-data mkdir -p /var/backups/cognitive-x
sudo crontab -u www-data -e
```

```cron
30 3 * * * /var/www/cognitive-x/scripts/backup.sh /var/backups/cognitive-x >> /var/www/cognitive-x/storage/logs/backup.log 2>&1
```

El script lee las credenciales del `.env` y las pasa a `mysqldump` por un archivo temporal (no por línea de
comandos), comprueba que el volcado esté completo, genera sumas SHA-256 y borra copias de más de
`BACKUP_KEEP_DAYS` días (14 por defecto). Copia `/var/backups/cognitive-x` fuera del servidor (p. ej. `rclone`
o `restic` a un almacenamiento externo cifrado) y **prueba la restauración** periódicamente:

```bash
gunzip -c cognitive-x-db-AAAAMMDD-HHMMSS.sql.gz | mysql -u cognitive_x -p cognitive_x_restore_test
```

## 7. Actualizar

```bash
cd /var/www/cognitive-x
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build && rm -rf node_modules
php artisan migrate --force
php artisan content:import --strict   # las evaluaciones personales se construyen al empezarlas
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
php artisan queue:restart
php artisan up
```

El service worker se versiona solo: cada `npm run build` genera un id nuevo (`/sw.js?v=<build>`; se puede fijar con
`CX_BUILD=<id> npm run build`). Los clientes ven el aviso «Hay una versión nueva» y actualizan cuando quieren; nunca se
cambia de versión a mitad de una sesión o de la Evaluación Cognitiva.

## 8. Monitoreo

- Salud: `GET /up` (200 si la aplicación arranca). Úsalo en tu monitor de disponibilidad.
- Registros: `storage/logs/laravel.log` (rota con `LOG_STACK=daily` y `LOG_DAILY_DAYS=14`).
- Costos de IA: Perfil → Uso de IA (el propietario ve el global).
- `php artisan schedule:list` para comprobar las tareas programadas.
