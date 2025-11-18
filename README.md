# SignNow - Plataforma de Firmas Electrónicas

Plataforma completa de firmas electrónicas con funcionalidades empresariales avanzadas.

## 🏗️ Arquitectura

### Stack Tecnológico

- **Frontend**: Vue 3 + Quasar Framework
- **Backend**: Laravel 11 (API REST)
- **Base de Datos**: PostgreSQL 15
- **Cache/Queue**: Redis 7
- **Almacenamiento**: MinIO (S3-compatible)
- **PDF Processing**: FPDI, TCPDF

### Estructura del Proyecto

```
signnow/
├── frontend/           # Aplicación Vue 3 + Quasar
├── backend/           # API Laravel 11
├── docker/            # Configuración Docker
├── docs/              # Documentación
└── README.md
```

## 🚀 Inicio Rápido

### Requisitos Previos

- Docker & Docker Compose
- Node.js 18+ (para desarrollo local)
- PHP 8.2+ (para desarrollo local)
- Composer 2.6+

### Instalación con Docker

```bash
# Clonar el repositorio
git clone <repository-url>
cd signnow

# Iniciar todos los servicios
docker-compose up -d

# Instalar dependencias del backend
docker-compose exec backend composer install

# Ejecutar migraciones
docker-compose exec backend php artisan migrate

# Instalar dependencias del frontend
docker-compose exec frontend npm install

# La aplicación estará disponible en:
# - Frontend: http://localhost:8080
# - Backend API: http://localhost:8000
# - MinIO Console: http://localhost:9001
```

### Instalación Local

#### Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

#### Frontend (Vue + Quasar)

```bash
cd frontend
npm install
npm run dev
```

## 🚀 Deployment a Producción

### Deployment Automatizado

```bash
# Configurar variables de entorno
cp backend/.env.production backend/.env
cp frontend/.env.production frontend/.env

# Editar las variables
nano backend/.env
nano frontend/.env

# Ejecutar deployment
./deploy.sh production
```

### Requisitos de Producción

- Servidor Ubuntu 20.04+ con Docker
- Certificados SSL válidos (Let's Encrypt)
- Dominio configurado para frontend y API
- Servicios externos: SMTP, S3 storage

Ver documentación completa: [docs/PRODUCTION_DEPLOYMENT.md](./docs/PRODUCTION_DEPLOYMENT.md)

### Scripts Disponibles

- `./deploy.sh` - Deployment automatizado
- `./scripts/backup.sh` - Backup de base de datos y archivos
- `docker-compose -f docker-compose.production.yml` - Gestión de servicios

## 📋 Módulos Implementados

### Fase 1 - MVP (Estado Actual)

- ✅ Autenticación básica (email/password, JWT)
- ✅ Registro y verificación de email
- ✅ Gestión de usuarios y roles
- ✅ Carga de documentos PDF
- ✅ Configuración básica de firmantes
- ✅ Firma electrónica simple
- ✅ Envío de notificaciones por email
- ✅ Bandeja de entrada básica
- ✅ Estados de documentos

### Fase 2 - Core Features (Planificado)

- 🔄 Editor de campos en PDF
- 🔄 Firma manuscrita
- 🔄 Workflow secuencial
- 🔄 Seguimiento detallado
- 🔄 Dashboard de estadísticas
- 🔄 Perfil y configuración de firma

### Fase 3 - Features Avanzadas (Planificado)

- ⏳ Templates de documentos
- ⏳ Workflow complejo (paralelo, híbrido)
- ⏳ Reportes avanzados
- ⏳ Integraciones (API REST completa)
- ⏳ Firma con certificado digital
- ⏳ Audit trail completo

### Fase 4 - Enterprise Features (Planificado)

- ⏳ Gestión de equipos
- ⏳ Roles y permisos avanzados
- ⏳ SSO (Single Sign-On)
- ⏳ Webhooks
- ⏳ Firma en lote
- ⏳ Formularios web
- ⏳ Cumplimiento normativo (eIDAS, ESIGN)

### Fase 5 - Optimización (Planificado)

- ⏳ App móvil nativa (iOS/Android)
- ⏳ Más integraciones
- ⏳ Mejoras de performance
- ⏳ Funcionalidades según feedback

## 🔐 Seguridad

- HTTPS obligatorio en producción
- Encriptación AES-256 en reposo
- TLS 1.3 en tránsito
- Autenticación JWT con refresh tokens
- Rate limiting en API
- Protección CSRF
- Validación y sanitización de inputs
- Políticas de contraseñas fuertes

## 📊 Variables de Entorno

### Backend (.env)

```env
APP_NAME=SignNow
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=signnow
DB_USERNAME=signnow
DB_PASSWORD=secret

REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=mailhog
MAIL_PORT=1025

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=signnow
AWS_ENDPOINT=http://minio:9000
AWS_USE_PATH_STYLE_ENDPOINT=true

JWT_SECRET=
JWT_TTL=60
```

### Frontend (.env)

```env
VUE_APP_API_URL=http://localhost:8000/api
VUE_APP_NAME=SignNow
```

## 🧪 Testing

```bash
# Backend tests
cd backend
php artisan test

# Frontend tests
cd frontend
npm run test:unit || echo "Tests en desarrollo"
npm run test:e2e || echo "E2E tests en desarrollo"

# CI/CD
# Los tests se ejecutan automáticamente en cada push via GitHub Actions
```

## 📚 Documentación API

La documentación completa de la API está disponible en:
- Desarrollo: http://localhost:8000/api/documentation
- Producción: https://api.signnow.com/documentation

## 🤝 Contribución

1. Fork el proyecto
2. Crea una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abre un Pull Request

## 📝 Licencia

Propietario - Todos los derechos reservados

## 👥 Equipo

- **Desarrollo**: SignNow Development Team
- **Contacto**: dev@signnow.com

## 🗺️ Roadmap

Ver [ROADMAP.md](./docs/ROADMAP.md) para detalles sobre las próximas funcionalidades.

## 📞 Soporte

- Email: support@signnow.com
- Documentación: https://docs.signnow.com
- Issues: https://github.com/organization/signnow/issues
