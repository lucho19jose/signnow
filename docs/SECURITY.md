# Guía de Seguridad - SignNow

## 🔐 Principios de Seguridad

SignNow implementa múltiples capas de seguridad para proteger los documentos y datos de usuarios.

## Arquitectura de Seguridad

### 1. Autenticación y Autorización

#### JWT (JSON Web Tokens)
- Tokens firmados con algoritmo HS256
- Tiempo de expiración: 60 minutos
- Refresh tokens: 14 días
- Almacenamiento seguro en httpOnly cookies

#### Políticas de Contraseñas
- Mínimo 12 caracteres en producción
- Requiere mayúsculas y minúsculas
- Requiere números
- Requiere caracteres especiales
- Hash con bcrypt (cost factor: 12)

### 2. Encriptación

#### En Tránsito
- TLS 1.2 / 1.3 obligatorio
- HTTPS forzado en producción
- Cipher suites seguros configurados en NGINX

#### En Reposo
- Documentos encriptados en S3 con AES-256
- Contraseñas con bcrypt
- Datos sensibles encriptados en base de datos
- Claves de encriptación en variables de entorno

### 3. Protección de API

#### Rate Limiting
```
API general: 60 requests/minuto
Auth endpoints: 10 requests/minuto
```

#### CORS
- Configurado para permitir solo dominios autorizados
- Credentials: true para cookies seguras

#### Headers de Seguridad
```
X-Frame-Options: SAMEORIGIN
X-Content-Type-Options: nosniff
X-XSS-Protection: 1; mode=block
Strict-Transport-Security: max-age=31536000
Content-Security-Policy: default-src 'self'
```

### 4. Validación de Datos

#### Backend (Laravel)
- Validación estricta en todos los endpoints
- Sanitización de inputs
- Protección contra SQL injection con Eloquent ORM
- Protección CSRF en formularios

#### Frontend
- Validación client-side con Vuelidate
- Sanitización de HTML con DOMPurify
- Validación de tipos TypeScript

### 5. Gestión de Archivos

#### Uploads
- Validación de tipo MIME
- Límite de tamaño: 50MB
- Escaneo antivirus recomendado
- Nombres de archivo sanitizados
- Almacenamiento fuera del webroot

#### Descargas
- Autenticación requerida
- Tokens de acceso temporal
- Audit trail de descargas

### 6. Base de Datos

#### PostgreSQL
- Usuario dedicado con privilegios mínimos
- Contraseñas fuertes
- Conexiones solo desde red interna
- Backups encriptados
- Soft deletes para recuperación

### 7. Audit Trail

Registro completo de:
- Creación de documentos
- Envío a firmantes
- Accesos a documentos
- Firmas aplicadas
- Cambios en configuración
- Intentos de acceso fallidos

### 8. Protección DDoS

- Rate limiting por IP
- NGINX configurado con límites de conexión
- CloudFlare o similar recomendado

## Mejores Prácticas

### Para Desarrolladores

1. **Nunca commitear secretos**
   - Usar .env para credenciales
   - Verificar con git-secrets

2. **Mantener dependencias actualizadas**
   ```bash
   composer audit
   npm audit
   ```

3. **Ejecutar tests de seguridad**
   ```bash
   php artisan test --filter Security
   ```

4. **Code review obligatorio**
   - Al menos 1 aprobación
   - Verificar vulnerabilidades OWASP Top 10

### Para Administradores

1. **Variables de Entorno**
   ```bash
   # Generar secretos fuertes
   openssl rand -base64 32
   ```

2. **Actualizaciones de Seguridad**
   ```bash
   # Aplicar actualizaciones regularmente
   apt update && apt upgrade
   docker-compose pull
   ```

3. **Monitoreo**
   - Configurar alertas para intentos de acceso fallidos
   - Revisar logs diariamente
   - Monitorear tráfico anómalo

4. **Backups**
   - Backups diarios automáticos
   - Encriptados y almacenados off-site
   - Probar restauración mensualmente

## Cumplimiento Normativo

### GDPR (Europa)
- ✅ Derecho al olvido implementado
- ✅ Exportación de datos personales
- ✅ Consentimiento explícito
- ✅ Encriptación de datos

### eIDAS (Firmas Electrónicas EU)
- ⚠️ Implementación básica
- 🔄 Certificados digitales (roadmap)
- 🔄 Timestamping (roadmap)

### ESIGN Act (USA)
- ✅ Registro de consentimiento
- ✅ Audit trail completo
- ✅ Integridad de documentos

## Reporte de Vulnerabilidades

Si descubres una vulnerabilidad de seguridad:

1. **NO** abras un issue público
2. Envía un email a: security@signnow.com
3. Incluye:
   - Descripción detallada
   - Pasos para reproducir
   - Impacto potencial
   - Sugerencias de remediación

Responderemos en 48 horas y trabajaremos en un fix prioritario.

## Checklist de Seguridad Pre-Producción

- [ ] Cambiar todas las contraseñas default
- [ ] Generar nuevos JWT secrets
- [ ] Configurar SSL/TLS válido
- [ ] Activar HTTPS forzado
- [ ] Configurar rate limiting
- [ ] Habilitar logs de audit
- [ ] Configurar backups automáticos
- [ ] Restringir acceso a base de datos
- [ ] Configurar firewall (UFW)
- [ ] Deshabilitar debug mode
- [ ] Configurar monitoreo (Sentry)
- [ ] Revisar headers de seguridad
- [ ] Actualizar todas las dependencias
- [ ] Ejecutar scan de vulnerabilidades
- [ ] Documentar plan de respuesta a incidentes

## Contacto

Para consultas de seguridad:
- Email: security@signnow.com
- PGP Key: [fingerprint]
