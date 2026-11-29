# Dashboard FESOL / Wiki TDA — primera vista

## Lo implementado

- `apps/plantillawiki-front/src/view/AdminDashboard.vue`: Dashboard con el diseño solicitado (resumen general, cuatro tarjetas, actividad reciente, botones de proyecto y nuevo artículo). No contiene cola de moderación.
- `apps/plantillawiki-front/src/components/AppShell.vue`: fondo y separación del contenido para aproximarse a la referencia visual.
- `apps/plantillawiki/app/Http/Controllers/Api/DashboardController.php`: resumen con cifras reales de la base de datos, proyectos recientes y últimas 30 actualizaciones.
- `apps/plantillawiki/routes/api.php`: GET `/api/dashboard/summary`, requiere JWT de usuario administrador.
- En el ZIP completo se excluyó `public/_httpdiag.php` (archivo de diagnóstico temporal). El parche no lo elimina automáticamente: bórralo manualmente si sigue en tu instalación.

## Acciones disponibles

- Tarjetas de Carreras, Evento y Wiki: navegación a los módulos existentes.
- Tarjeta Proyectos y botón **Revisar proyectos**: diálogo con los proyectos recientes y sus estados.
- **Ver historial**: expandir/reducir la tabla de las últimas 30 actualizaciones.
- **Nuevo artículo**: formulario que carga las categorías wiki activas, valida título/contenido y guarda borrador o publica mediante `POST /api/wiki/articles`.
- Tabla de actividad: clic en una fila abre la sección correspondiente.

Importante: los módulos independientes de Eventos, Proyectos y Wiki siguen con su desarrollo anterior y no se rediseñaron en este entregable. Los datos mostrados por la aplicación proceden de PostgreSQL; las cifras de la imagen de vista previa son únicamente ilustrativas.

## Aplicación del parche a tu instalación en Ubuntu WSL2

1. Copia `FESOL_Dashboard_parche.zip` a Ubuntu o ábrelo desde `/mnt/c/Users/.../Downloads/`.
2. Desde la carpeta del proyecto `/home/hp/projects/wiki-tda`, descomprime el parche directamente allí:

   ```bash
   cd ~/projects/wiki-tda
   unzip -o /ruta/al/FESOL_Dashboard_parche.zip
   docker compose -p wiki-tda exec php php artisan optimize:clear
   rm -f apps/plantillawiki/public/_httpdiag.php
   docker compose -p wiki-tda restart php frontend
   ```

3. Abre `http://localhost:3006/admin` con tu sesión de administrador.

En una instalación nueva (no para sustituir tu proyecto existente): descomprime `FESOL_WikiTDA_proyecto_actualizado.zip`, conserva el nombre Compose `wiki-tda`, prepara tus variables de entorno y utiliza los volúmenes Docker existentes, evitando `docker compose down -v`.

## Validación

- PHP: ambos archivos modificados pasaron `php -l`.
- JavaScript del componente Vue: pasó `node --check`.
- Captura visual: se creó una vista previa estática para comparar composición, colores y espaciados.
- La ejecución real de Vue + Laravel y una prueba integral de autenticación **no pudieron realizarse en este entorno**: la instalación de paquetes npm no se completó. Debes verificarla en tu Docker Desktop + Ubuntu WSL2.
