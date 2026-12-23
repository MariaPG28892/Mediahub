# MediaHub

Aplicación web para descubrir y llevar el control de **películas, series y videojuegos**: marcar lo que quieres ver o jugar, puntuarlo, organizarlo en listas y escribir reseñas que un gestor modera.

Los catálogos se obtienen de dos APIs externas:

- **[TMDB](https://www.themoviedb.org/)**: películas y series.
- **[RAWG](https://rawg.io/apidocs)**: videojuegos.

## Funcionalidades

- **Catálogo** de películas, series y videojuegos con búsqueda y filtro por género.
- **Estados y puntuación** por contenido: pendiente, visto/jugado y favorito.
- **Listas personales** para organizar el contenido.
- **Reseñas** con moderación: quedan pendientes hasta que las aprueba un gestor o un administrador.
- **Perfil** de usuario y **recomendaciones**.
- **Panel de gestor**: moderar reseñas, bloquear y desbloquear usuarios, ocultar contenido del catálogo.
- **Panel de administrador**: todo lo anterior, más cambiar roles, eliminar usuarios y consultar y exportar a PDF la tabla de datos de usuarios.
- **Protección del login**: tras 5 intentos fallidos hay que esperar 1 minuto, con cuenta atrás en pantalla.

### Roles

| Rol | Qué puede hacer |
|-----|-----------------|
| `usuario` | Usar el catálogo, listas, estados y reseñas propias |
| `gestor` | Lo anterior + moderar reseñas, bloquear usuarios y ocultar contenido |
| `admin` | Lo anterior + gestionar roles y eliminar usuarios |

## Tecnologías

- PHP 8.2 o superior y [Laravel 12](https://laravel.com/docs)
- MySQL
- [AdminLTE](https://github.com/jeroennoten/Laravel-AdminLTE) para la interfaz
- Vite y Tailwind CSS 4
- Node.js y npm

## Instalación

Pensado para [Laragon](https://laragon.org/) en Windows, pero sirve cualquier entorno con PHP, Composer, MySQL y Node.

### 1. Clonar e instalar dependencias

```bash
git clone https://github.com/MariaPG28892/Mediahub.git
cd Mediahub
composer install
npm install
```

En Laragon, clónalo dentro de `C:\laragon\www` para que Laragon cree el host virtual `http://mediahub.test` (el nombre de la carpeta debe ser `mediahub`).

### 2. Configurar el entorno

```bash
cp .env.example .env      # en PowerShell: copy .env.example .env
php artisan key:generate
```

Abre el `.env` y rellena:

| Variable | Qué poner |
|----------|-----------|
| `DB_DATABASE` | `mediahub` (la base de datos tiene que existir; créala vacía) |
| `DB_USERNAME` / `DB_PASSWORD` | En Laragon: `root` y contraseña vacía |
| `TMDB_TOKEN` | Tu **API Read Access Token** de TMDB (el largo, que empieza por `eyJ`). Se saca en [themoviedb.org/settings/api](https://www.themoviedb.org/settings/api) |
| `RAWG_API_KEY` | Tu clave de [rawg.io/apidocs](https://rawg.io/apidocs) |
| `TMDB_BASE_URL` | Déjalo como viene: `https://api.themoviedb.org/3` |

Sin las claves de TMDB y RAWG la web arranca, pero el catálogo aparece vacío con un aviso de que no se pudo conectar.

### 3. Base de datos

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
```

`db:seed` crea el administrador y el gestor (y, en local, un usuario de pruebas). `storage:link` es necesario para que se vean las imágenes y las fotos de perfil.

### 4. Arrancar

1. Abre Laragon y pulsa **Start All** (Apache o Nginx y MySQL).
2. En una terminal, deja corriendo Vite:

   ```bash
   npm run dev
   ```

3. Entra en **http://mediahub.test**.

> Usa `http://` y no `https://`: en local no hay certificado SSL. La web fuerza `https` solo cuando `APP_ENV` no es `local`.

Si no usas Laragon, puedes servirla con `php artisan serve` y entrar en `http://localhost:8000` (cambia `APP_URL` en el `.env` a esa dirección).

## Usuarios de prueba

Los crea `php artisan db:seed` **solo en entorno local** (`APP_ENV=local`). El inicio de sesión pide el **email**.

| Rol | Email | Contraseña |
|-----|-------|-----------|
| admin | admin@mediahub.com | 123456 |
| gestor | gestor@mediahub.com | 123456 |

Para probar con un usuario normal, regístrate desde la pantalla de login (**Crear cuenta**).

También se crea `test@example.com` (rol `usuario`) con una contraseña aleatoria.

### En producción

Fuera de local el seeder **no usa `123456`**: no crea el admin ni el gestor si no defines su contraseña en el `.env`.

```
SEED_ADMIN_PASSWORD=una-contraseña-larga-y-única
SEED_GESTOR_PASSWORD=otra-contraseña-distinta
```

Si falta alguna, esa cuenta se omite y el seeder avisa por consola. Si ya ejecutaste el seeder antes con la contraseña de pruebas, cámbiala a mano: el seeder no modifica usuarios que ya existen.

## Caché de las APIs

Las respuestas de TMDB y RAWG se guardan en caché para que la web sea rápida y no se agoten los límites de las APIs:

| Contenido | Tiempo |
|-----------|--------|
| Listados y géneros populares | 30 min (TMDB) / 1 h (RAWG) |
| Búsquedas | 10 min (TMDB) / 1 h (RAWG) |
| Fichas, reparto, géneros y plataformas | 24 h |

Solo se cachean las respuestas correctas. Si una API falla, la web muestra un aviso y no guarda el error. El almacén de caché es la base de datos (`CACHE_STORE=database`).

Para vaciar la caché, por ejemplo si cambias de clave de API:

```bash
php artisan cache:clear
```

## Problemas habituales

| Síntoma | Causa y solución |
|---------|------------------|
| `file_get_contents(...\.env)` al ejecutar `key:generate` | Falta el `.env`. Cópialo desde `.env.example` |
| `Cannot assign null to property ...::$baseUrl` | Faltan `TMDB_BASE_URL` y `TMDB_TOKEN` en el `.env`. Después ejecuta `php artisan config:clear` |
| `ERR_SSL_PROTOCOL_ERROR` al abrir la web | El navegador entra por `https`. Usa `http://mediahub.test` |
| La web carga sin CSS ni imágenes | Comprueba que entras por `http://` y que `APP_ENV=local`. Ejecuta `php artisan optimize:clear` |
| No carga `mediahub.test` | Laragon no está arrancado: pulsa **Start All** |
| Las imágenes subidas no se ven | Falta `php artisan storage:link` |
| `Access denied` o base de datos desconocida | Revisa `DB_*` en el `.env` y crea la base de datos `mediahub` |

## Comandos útiles

```bash
php artisan migrate           # aplicar migraciones
php artisan optimize:clear    # limpiar cachés de configuración, rutas y vistas
php artisan test              # ejecutar los tests
npm run build                 # compilar los assets para producción
```
