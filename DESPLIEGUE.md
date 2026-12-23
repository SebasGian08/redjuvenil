# Despliegue en producción — RJ San Felipe

## 1. Requisitos del servidor

- PHP 8.1 o superior con las extensiones: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `zip`.
- MySQL 8 o MariaDB 10.4 o superior.
- Composer.
- El sitio web debe apuntar a la carpeta **`public/`** del proyecto.

## 2. Subir el proyecto

Sube el proyecto **sin** estas carpetas y archivos:

- `vendor/`
- `node_modules/`
- `_plantilla/`
- `.env`

En el servidor, dentro de la carpeta del proyecto, ejecuta:

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

## 3. Configurar `.env`

```dotenv
APP_NAME="RJ San Felipe"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tu-dominio.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=RJSANFELIPE_BD
DB_USERNAME=usuario_bd
DB_PASSWORD=clave_bd

# Usuario administrador inicial (lo usa el seeder)
ADMIN_USERNAME=admin
ADMIN_EMAIL=
ADMIN_PASSWORD=una_clave_segura_de_8_o_mas_con_letras_y_numeros
```

> Una vez creado el administrador, borra `ADMIN_PASSWORD` del `.env`. Después cambia la contraseña desde **Mi perfil**.

## 4. Crear la base de datos y las tablas

Crea una base **vacía** con la codificación `utf8mb4`:

```sql
CREATE DATABASE RJSANFELIPE_BD CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Luego crea las tablas y carga los datos iniciales:

```bash
php artisan migrate --seed --force
```

Este comando:

- Crea las **17 tablas** del sistema más la tabla `migrations`, que Laravel usa para saber qué migraciones ya se ejecutaron.
- Carga los **catálogos**:
  - 5 roles.
  - 8 tipos de persona.
  - 3 ministerios: NISSI, JAC y JOAS.
  - 5 tipos de contacto.
- Carga los **37 permisos** ya asignados a cada rol.
- Crea el **usuario administrador** con los datos `ADMIN_*` del `.env`.

Los seeders se pueden volver a ejecutar sin duplicar nada:

```bash
php artisan db:seed --force
```

## 5. Optimizar

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

La carpeta `storage/` y la carpeta `bootstrap/cache/` deben tener permiso de escritura para el servidor web.

## Migraciones (en orden)

| # | Tabla | Depende de |
|---|-------|------------|
| 1 | personas_tipo | — |
| 2 | ministerios | — |
| 3 | roles | — |
| 4 | permisos | — |
| 5 | tipos_contacto | — |
| 6 | personas | personas_tipo |
| 7 | usuarios | personas |
| 8 | rol_permiso | roles, permisos |
| 9 | usuario_rol | usuarios, roles |
| 10 | persona_ministerio | personas, ministerios |
| 11 | celulas | ministerios |
| 12 | celula_integrantes | personas, celulas |
| 13 | celula_responsables | personas, celulas |
| 14 | celula_historial | personas, celulas, usuarios |
| 15 | celula_responsables_historial | personas, celulas, usuarios |
| 16 | seguimientos | celulas, personas, tipos_contacto, usuarios |
| 17 | censo_registros | personas, ministerios, usuarios |

## Importante

- **Nunca** ejecutes `php artisan migrate:fresh` ni `migrate:rollback` en producción: borran las tablas y todos los datos.
- **Haz respaldos periódicos** de la base:

  ```bash
  mysqldump -u usuario_bd -p RJSANFELIPE_BD > respaldo_$(date +%F).sql
  ```

- **Cambios futuros en la base:** crea una migración nueva con `php artisan make:migration nombre_del_cambio`. Para subirla, ejecuta `php artisan migrate --force` en el servidor. No modifiques las migraciones que ya se ejecutaron.
