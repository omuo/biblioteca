# Instalación y despliegue (BanaHosting / cPanel)

## Requisitos
PHP 8.4 (el código funciona en 8.3, pero las herramientas de test exigen 8.4), extensiones `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `curl`; MariaDB 10.3+ (objetivo 11.4) en `utf8mb4`; Composer 2.

> Comprueba que el **PHP asignado al sitio web** (cPanel → «Seleccionar versión de PHP») tiene la misma versión y extensiones que el PHP de la terminal. El asistente muestra una lista de comprobaciones.

## Pasos
1. En cPanel crea un **subdominio** (p. ej. `biblioteca.tudominio.com`) y fija su **raíz de documentos en `<carpeta-del-proyecto>/public`**. Nunca expongas la raíz del proyecto: contiene `.env` y el código.
2. Activa HTTPS (AutoSSL) para el subdominio.
3. En cPanel → «Bases de datos MySQL» crea una base de datos y un usuario con todos los privilegios sobre ella (se usa `utf8mb4_unicode_ci`).
4. Sube el código (git clone o zip) y, desde la terminal, en la carpeta del proyecto:
   ```bash
   composer install --no-dev --optimize-autoloader
   chmod -R u+rwX storage bootstrap/cache
   ```
   No hace falta Node ni compilar assets.
5. Abre `https://tu-subdominio/`. Te redirige a `/instalar`: indica la URL, los datos de la base de datos y la cuenta de **administrador general**. El asistente genera `APP_KEY`, escribe `.env`, crea las tablas y **se bloquea** al terminar (fichero `storage/app/private/installed.lock`; la ruta `/instalar` devuelve 404).
6. Entra con esa cuenta: se te obliga a configurar TOTP y se muestran los códigos de recuperación (guárdalos).
7. Crea el cron de cPanel (cada minuto):
   ```
   * * * * * /usr/local/bin/php /home/USUARIO/ruta/proyecto/artisan schedule:run >> /dev/null 2>&1
   ```
   No se usan workers persistentes: la cola es síncrona y las tareas periódicas pasan por `schedule:run`.
8. En «Ajustes» configura el SMTP y envía un correo de prueba (necesario para invitaciones y recuperación de contraseña).

## Reinstalar
Con la base de datos vacía: borra `storage/app/private/installed.lock` y `.env`. **Esto permite volver a ejecutar el asistente; hazlo solo si sabes lo que haces.**

## Actualizar
`git pull && composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan optimize:clear`
