# AppRegatas

Aplicación web multi-tenant para la **gestión de regatas de catamarán** en clubs de vela deportivos.

- Rating TCF (Low Point), mangas configurables, descarte automático
- Multi-tenant: un club = una base de datos MySQL
- PHP 8.2 · MySQL 8 · Bootstrap 5.3 · Sin framework pesado

---

## Requisitos

| Requisito | Versión mínima |
|---|---|
| PHP | 8.2 |
| MySQL / MariaDB | 8.0 / 10.6 |
| Composer | 2.x |
| Servidor web | Nginx (recomendado) / Apache |

---

## Instalación rápida

### 1. Clonar y configurar

```bash
git clone https://github.com/tu-usuario/AppRegatas.git
cd AppRegatas
cp .env.example .env
# Editar .env con tus credenciales de BD, URL y SMTP
```

### 2. Instalar dependencias PHP

```bash
composer install --optimize-autoloader
```

### 3. Crear bases de datos

```sql
-- Conectar a MySQL como root
mysql -u root -p

-- BD maestra
source sql/master_schema.sql;

-- Datos demo (crea automáticamente appregatas_club_nautic)
source sql/seed.sql;
```

### 4. Directorios de uploads

```bash
mkdir -p storage/clubs
chmod 750 storage/clubs
# El usuario de PHP-FPM (www-data) debe tener escritura
chown -R www-data:www-data storage/
```

### 5. Servidor web

Copia `nginx.conf.example` a tu configuración Nginx (ajusta `server_name` y `root`).

Para desarrollo local con PHP built-in:
```bash
php -S localhost:8080 -t public/
```
Luego abre: http://localhost:8080

---

## Credenciales demo

| Contexto | Usuario | Contraseña | Rol |
|---|---|---|---|
| Super Admin | `superadmin` | `Admin1234!` | super_admin |
| Club Náutic | `admin` | `Nautic1234!` | admin |
| Club Náutic | `juez` | `Nautic1234!` | juez |
| Club Náutic | `oficial` | `Nautic1234!` | oficial |

> **Cambiar todas las contraseñas antes de pasar a producción.**

---

## Estructura de directorios

```
AppRegatas/
├── app/
│   ├── Controllers/     # Controladores MVC
│   ├── Core/            # Router, DB, Session, View, helpers
│   ├── Middleware/       # Auth, Role, Tenant
│   ├── Services/        # CalculationService, TenantService, etc.
│   └── Views/           # Plantillas PHP con Bootstrap 5
├── config/              # app.php, database.php, mail.php
├── public/              # Document root (index.php + assets)
├── sql/                 # Schemas y seed SQL
├── storage/             # Uploads (fuera de public/)
├── .env.example
├── composer.json
└── nginx.conf.example
```

---

## Roles y permisos

| Rol | Capacidades |
|---|---|
| `super_admin` | Gestionar todos los clubs/tenants |
| `admin` | Todo dentro de su club: users, barcos, tipos, regatas |
| `juez` | Crear/editar regatas, mangas, salidas, cerrar mangas |
| `oficial` | Capturar llegadas y estados de resultado |

---

## Sistema de puntuación (Low Point)

- **Por manga**: posición 1 = 1 punto, posición 2 = 2 puntos, etc.
- **Tiempo corregido**: `round(tiempo_real_seg × rating_TCF)`
- **Penalizaciones**:
  - `DNC` = N2 + 1 (N2 = total inscritos en la regata)
  - `OCS / DNS / DNF / DSQ / RAF` = N1 + 1 (N1 = presentados en esa manga)
- **Clasificación final**:
  - < 3 mangas cerradas: suma de todas
  - ≥ 3 mangas cerradas: suma de las **2 mejores** (descarte del resto)
- **Desempate**: más primeros → más segundos → resultado en última manga → Nº Vela

---

## Añadir un nuevo club (producción)

1. Acceder al panel super-admin en `/superadmin`
2. Crear el club con nombre y slug
3. El sistema crea automáticamente la BD `appregatas_club_{slug}` y aplica el schema
4. El primer usuario que se registre con ese club tendrá rol `oficial`; promoverle a `admin` desde el super-admin panel o directamente en MySQL

---

## Configuración SMTP por club

Cada club puede tener su propia configuración SMTP en el panel super-admin.
Si no está configurada, se usan los valores globales de `.env` / `config/mail.php`.

---

## Producción — Checklist de seguridad

- [ ] Cambiar todas las contraseñas del seed
- [ ] Configurar `APP_ENV=production` en `.env`
- [ ] Habilitar HTTPS con certificado válido (Let's Encrypt)
- [ ] Fichero `.env` con permisos `600` (`chmod 600 .env`)
- [ ] Directorio `storage/` inaccesible desde web (ver nginx.conf)
- [ ] Directorio `sql/` bloqueado en nginx (ya incluido en ejemplo)
- [ ] `composer install --no-dev --optimize-autoloader` en producción
- [ ] Backup periódico de **todas** las BDs de tenants y la maestra
