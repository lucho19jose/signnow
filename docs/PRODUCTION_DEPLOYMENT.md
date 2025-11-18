# SignNow - Guía de Deployment a Producción

Esta guía proporciona instrucciones paso a paso para desplegar SignNow en un entorno de producción.

## 📋 Requisitos Previos

### Servidor
- Ubuntu 20.04 LTS o superior (recomendado)
- Mínimo 4GB RAM, 2 CPU cores
- 50GB de almacenamiento
- Docker 20.10+ y Docker Compose 2.0+

### Dominios y SSL
- Dominio configurado para frontend (ej: app.signnow.com)
- Dominio configurado para backend API (ej: api.signnow.com)
- Certificados SSL válidos (Let's Encrypt recomendado)

### Servicios Externos
- Cuenta de correo SMTP (SendGrid, Mailgun, etc.)
- Almacenamiento S3 (AWS S3 o MinIO)
- (Opcional) Sentry para monitoreo de errores
- (Opcional) Google Analytics

## 🚀 Pasos de Instalación

### 1. Preparar el Servidor

```bash
# Actualizar el sistema
sudo apt update && sudo apt upgrade -y

# Instalar Docker
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh

# Instalar Docker Compose
sudo curl -L "https://github.com/docker/compose/releases/latest/download/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
sudo chmod +x /usr/local/bin/docker-compose

# Agregar usuario al grupo docker
sudo usermod -aG docker $USER
newgrp docker
```

### 2. Clonar el Repositorio

```bash
git clone <repository-url> /opt/signnow
cd /opt/signnow
```

### 3. Configurar Variables de Entorno

#### Backend

```bash
cp backend/.env.production backend/.env
nano backend/.env
```

**Variables críticas a configurar:**

```env
APP_KEY=                          # Generar con: php artisan key:generate
APP_URL=https://api.signnow.com

DB_DATABASE=signnow_prod
DB_USERNAME=signnow_prod
DB_PASSWORD=                      # Contraseña segura

REDIS_PASSWORD=                   # Contraseña segura

# Email (ejemplo con SendGrid)
MAIL_HOST=smtp.sendgrid.net
MAIL_USERNAME=apikey
MAIL_PASSWORD=                    # API key de SendGrid

# S3 Storage (AWS o MinIO)
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_BUCKET=signnow-prod

JWT_SECRET=                       # Mínimo 32 caracteres aleatorios
```

#### Frontend

```bash
cp frontend/.env.production frontend/.env
nano frontend/.env
```

```env
VUE_APP_API_URL=https://api.signnow.com/api/v1
```

### 4. Configurar SSL/TLS

#### Opción A: Usando Let's Encrypt (Recomendado)

```bash
# Instalar Certbot
sudo apt install certbot

# Generar certificados
sudo certbot certonly --standalone -d api.signnow.com -d app.signnow.com

# Copiar certificados a nginx
sudo cp /etc/letsencrypt/live/api.signnow.com/fullchain.pem nginx/ssl/
sudo cp /etc/letsencrypt/live/api.signnow.com/privkey.pem nginx/ssl/
```

#### Opción B: Certificados propios

Copiar tus certificados a:
- `nginx/ssl/fullchain.pem`
- `nginx/ssl/privkey.pem`

### 5. Construir y Desplegar

```bash
# Usando el script de deployment automático
./deploy.sh production

# O manualmente
docker-compose -f docker-compose.production.yml up -d
```

### 6. Inicializar la Base de Datos

```bash
# Ejecutar migraciones
docker-compose -f docker-compose.production.yml exec backend php artisan migrate --force

# (Opcional) Crear usuario administrador
docker-compose -f docker-compose.production.yml exec backend php artisan user:create-admin
```

### 7. Verificar el Deployment

```bash
# Verificar servicios
docker-compose -f docker-compose.production.yml ps

# Verificar health check
curl https://api.signnow.com/api/health

# Ver logs
docker-compose -f docker-compose.production.yml logs -f
```

## 🔒 Seguridad

### Firewall

```bash
# Configurar UFW
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

### Backups Automáticos

Crear un cron job para backups diarios:

```bash
crontab -e
```

Agregar:

```cron
0 2 * * * /opt/signnow/scripts/backup.sh
```

### Monitoreo

1. **Health Checks**: Configurar un monitor externo (UptimeRobot, Pingdom) para verificar:
   - `https://api.signnow.com/api/health`

2. **Logs**: Configurar rotación de logs:

```bash
sudo nano /etc/logrotate.d/signnow
```

```
/var/lib/docker/containers/*/*.log {
    daily
    rotate 7
    compress
    delaycompress
    missingok
    notifempty
}
```

## 🔄 Actualizaciones

### Actualizar la Aplicación

```bash
cd /opt/signnow

# Hacer backup
./deploy.sh backup

# Pull último código
git pull origin main

# Re-desplegar
./deploy.sh production
```

## 📊 Monitoreo y Mantenimiento

### Comandos Útiles

```bash
# Ver logs en tiempo real
docker-compose -f docker-compose.production.yml logs -f backend

# Limpiar cache
docker-compose -f docker-compose.production.yml exec backend php artisan cache:clear

# Reiniciar servicios
docker-compose -f docker-compose.production.yml restart

# Ver uso de recursos
docker stats

# Ejecutar tests
docker-compose -f docker-compose.production.yml exec backend php artisan test
```

### Métricas Importantes

Monitorear:
- CPU y memoria del servidor
- Espacio en disco
- Latencia de respuesta del API
- Errores en logs
- Tasa de éxito de firmas
- Uptime de servicios

## 🆘 Troubleshooting

### Backend no responde

```bash
docker-compose -f docker-compose.production.yml logs backend
docker-compose -f docker-compose.production.yml restart backend
```

### Database connection issues

```bash
docker-compose -f docker-compose.production.yml exec postgres psql -U signnow_prod -d signnow_prod
```

### Problemas de SSL

```bash
# Verificar certificados
openssl x509 -in nginx/ssl/fullchain.pem -text -noout

# Renovar Let's Encrypt
sudo certbot renew
```

## 📞 Soporte

Para problemas de producción:
- Email: ops@signnow.com
- Slack: #production-support
- On-call: Ver runbook interno
