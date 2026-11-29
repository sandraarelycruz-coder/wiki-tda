# FESOL / Wiki TDA
## Primera instalación con los datos de demostración

Extrae el ZIP y abre PowerShell en la carpeta wiki-tda que contiene docker-compose.yml. Los pasos de importación son para una instalación nueva con Docker Desktop en modo Linux. Si ya tienes el proyecto funcionando, conserva su base y sus claves. Los contenedores de esta copia usan los mismos nombres y puertos que la vista previa.

1. Prepara el entorno local y levanta los servicios.

~~~powershell
Copy-Item apps/plantillawiki/.env.example apps/plantillawiki/.env
docker compose -p wiki-tda up -d --build
docker compose -p wiki-tda logs -f php
~~~

Cuando aparezca «Iniciando PHP-FPM», pulsa Ctrl+C para salir del seguimiento. Laravel genera APP_KEY en el primer inicio.

2. Genera la clave de autenticación para esta instalación y crea las tablas.

~~~powershell
docker compose -p wiki-tda exec php php artisan jwt:secret --force
docker compose -p wiki-tda exec php php artisan migrate --force
~~~

3. Importa la demostración una sola vez en la base recién migrada, antes de ejecutar seeders. La importación se detiene si ya existen usuarios.

~~~powershell
docker compose -p wiki-tda cp demo.sql pgsql:/tmp/fesol-demo.sql
docker compose -p wiki-tda exec -T pgsql psql -v ON_ERROR_STOP=1 -U postgres -d plantillawiki -f /tmp/fesol-demo.sql
~~~

4. Abre http://localhost:3006 e inicia sesión con la cuenta de demostración admin@gmail.com y su contraseña Admin1234. Las cuentas de coordinación y docente conservan las contraseñas de prueba del proyecto.

La demostración contiene la carrera Computación aplicada, el Taller de sensores, dos proyectos y dos artículos. En el Dashboard hay un proyecto pendiente y un borrador. Los correos se registran localmente. El servicio scheduler genera el respaldo editorial los domingos a las 2:00 a. m., hora de El Salvador.

Para volver a iniciar esta misma instalación, ejecuta únicamente docker compose -p wiki-tda up -d desde esta carpeta.
