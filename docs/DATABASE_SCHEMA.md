# SignNow - Database Schema

## Overview

Este documento describe el esquema completo de la base de datos PostgreSQL para la plataforma SignNow.

## Tablas

### 1. users
Almacena información de usuarios del sistema.

```sql
CREATE TABLE users (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NULL,
    photo_url VARCHAR(500) NULL,
    company VARCHAR(255) NULL,
    job_title VARCHAR(255) NULL,
    two_factor_enabled BOOLEAN DEFAULT FALSE,
    two_factor_secret VARCHAR(255) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login_at TIMESTAMP NULL,
    last_login_ip INET NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    deleted_at TIMESTAMP NULL
);
```

### 2. roles
Define los roles del sistema.

```sql
CREATE TABLE roles (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) UNIQUE NOT NULL,
    display_name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    guard_name VARCHAR(255) NOT NULL DEFAULT 'api',
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL
);
```

### 3. permissions
Define los permisos granulares.

```sql
CREATE TABLE permissions (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) UNIQUE NOT NULL,
    display_name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    module VARCHAR(100) NOT NULL,
    guard_name VARCHAR(255) NOT NULL DEFAULT 'api',
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL
);
```

### 4. model_has_roles
Relación entre usuarios y roles.

```sql
CREATE TABLE model_has_roles (
    role_id BIGINT NOT NULL,
    model_type VARCHAR(255) NOT NULL,
    model_id BIGINT NOT NULL,
    PRIMARY KEY (role_id, model_id, model_type),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);
```

### 5. model_has_permissions
Relación entre usuarios y permisos.

```sql
CREATE TABLE model_has_permissions (
    permission_id BIGINT NOT NULL,
    model_type VARCHAR(255) NOT NULL,
    model_id BIGINT NOT NULL,
    PRIMARY KEY (permission_id, model_id, model_type),
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);
```

### 6. role_has_permissions
Relación entre roles y permisos.

```sql
CREATE TABLE role_has_permissions (
    permission_id BIGINT NOT NULL,
    role_id BIGINT NOT NULL,
    PRIMARY KEY (permission_id, role_id),
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);
```

### 7. signatures
Almacena las firmas personalizadas de los usuarios.

```sql
CREATE TABLE signatures (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL DEFAULT gen_random_uuid(),
    user_id BIGINT NOT NULL,
    type VARCHAR(50) NOT NULL, -- 'drawn', 'typed', 'uploaded'
    signature_data TEXT NOT NULL, -- Base64 or SVG path
    initials_data TEXT NULL,
    font_family VARCHAR(100) NULL,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### 8. documents
Almacena los documentos PDF.

```sql
CREATE TABLE documents (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL DEFAULT gen_random_uuid(),
    user_id BIGINT NOT NULL, -- Owner/Sender
    title VARCHAR(500) NOT NULL,
    description TEXT NULL,
    reference VARCHAR(255) NULL,
    original_filename VARCHAR(500) NOT NULL,
    file_path VARCHAR(1000) NOT NULL,
    file_size BIGINT NOT NULL, -- in bytes
    file_hash VARCHAR(64) NOT NULL, -- SHA256
    mime_type VARCHAR(100) NOT NULL,
    page_count INTEGER NOT NULL DEFAULT 1,
    status VARCHAR(50) NOT NULL DEFAULT 'draft', -- draft, sent, in_progress, completed, rejected, cancelled, expired
    template_id BIGINT NULL, -- if created from template
    expires_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### 9. document_fields
Define los campos interactivos en los documentos.

```sql
CREATE TABLE document_fields (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL DEFAULT gen_random_uuid(),
    document_id BIGINT NOT NULL,
    signer_id BIGINT NULL, -- assigned signer (from document_signers)
    type VARCHAR(50) NOT NULL, -- signature, initials, text, date, checkbox, email, name
    label VARCHAR(255) NOT NULL,
    page_number INTEGER NOT NULL,
    x_position DECIMAL(10, 2) NOT NULL,
    y_position DECIMAL(10, 2) NOT NULL,
    width DECIMAL(10, 2) NOT NULL,
    height DECIMAL(10, 2) NOT NULL,
    is_required BOOLEAN DEFAULT TRUE,
    default_value TEXT NULL,
    validation_rules JSON NULL,
    order_index INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
);
```

### 10. document_signers
Define los firmantes de un documento.

```sql
CREATE TABLE document_signers (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL DEFAULT gen_random_uuid(),
    document_id BIGINT NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NULL,
    company VARCHAR(255) NULL,
    job_title VARCHAR(255) NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'signer', -- signer, approver, cc, observer
    order_index INTEGER NOT NULL DEFAULT 1, -- for sequential signing
    signing_order VARCHAR(50) NOT NULL DEFAULT 'parallel', -- sequential, parallel
    status VARCHAR(50) NOT NULL DEFAULT 'pending', -- pending, viewed, signed, rejected, expired
    access_token VARCHAR(100) UNIQUE NOT NULL,
    personal_message TEXT NULL,
    verification_method VARCHAR(50) NULL, -- email, sms, document_id, biometric
    require_authentication BOOLEAN DEFAULT FALSE,
    can_delegate BOOLEAN DEFAULT FALSE,
    can_reject BOOLEAN DEFAULT TRUE,
    signed_at TIMESTAMP NULL,
    viewed_at TIMESTAMP NULL,
    ip_address INET NULL,
    user_agent TEXT NULL,
    rejection_reason TEXT NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
);
```

### 11. document_field_values
Almacena los valores completados de los campos.

```sql
CREATE TABLE document_field_values (
    id BIGSERIAL PRIMARY KEY,
    field_id BIGINT NOT NULL,
    signer_id BIGINT NOT NULL,
    value TEXT NULL,
    signed_at TIMESTAMP NOT NULL,
    ip_address INET NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (field_id) REFERENCES document_fields(id) ON DELETE CASCADE,
    FOREIGN KEY (signer_id) REFERENCES document_signers(id) ON DELETE CASCADE
);
```

### 12. document_events
Registro de auditoría de eventos del documento.

```sql
CREATE TABLE document_events (
    id BIGSERIAL PRIMARY KEY,
    document_id BIGINT NOT NULL,
    signer_id BIGINT NULL,
    user_id BIGINT NULL,
    event_type VARCHAR(100) NOT NULL, -- created, sent, viewed, signed, rejected, etc.
    description TEXT NOT NULL,
    metadata JSON NULL,
    ip_address INET NULL,
    user_agent TEXT NULL,
    geolocation VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (signer_id) REFERENCES document_signers(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);
```

### 13. templates
Plantillas de documentos reutilizables.

```sql
CREATE TABLE templates (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL DEFAULT gen_random_uuid(),
    user_id BIGINT NOT NULL,
    name VARCHAR(500) NOT NULL,
    description TEXT NULL,
    category VARCHAR(100) NULL,
    file_path VARCHAR(1000) NOT NULL,
    thumbnail_path VARCHAR(1000) NULL,
    is_public BOOLEAN DEFAULT FALSE,
    is_shared BOOLEAN DEFAULT FALSE,
    usage_count INTEGER DEFAULT 0,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### 14. template_fields
Campos predefinidos en las plantillas.

```sql
CREATE TABLE template_fields (
    id BIGSERIAL PRIMARY KEY,
    template_id BIGINT NOT NULL,
    type VARCHAR(50) NOT NULL,
    label VARCHAR(255) NOT NULL,
    page_number INTEGER NOT NULL,
    x_position DECIMAL(10, 2) NOT NULL,
    y_position DECIMAL(10, 2) NOT NULL,
    width DECIMAL(10, 2) NOT NULL,
    height DECIMAL(10, 2) NOT NULL,
    is_required BOOLEAN DEFAULT TRUE,
    default_value TEXT NULL,
    validation_rules JSON NULL,
    role_assignment VARCHAR(100) NULL, -- which role should fill this field
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (template_id) REFERENCES templates(id) ON DELETE CASCADE
);
```

### 15. notifications
Sistema de notificaciones in-app.

```sql
CREATE TABLE notifications (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    type VARCHAR(255) NOT NULL,
    notifiable_type VARCHAR(255) NOT NULL,
    notifiable_id BIGINT NOT NULL,
    data JSON NOT NULL,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL
);
```

### 16. folders
Carpetas para organizar documentos.

```sql
CREATE TABLE folders (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL DEFAULT gen_random_uuid(),
    user_id BIGINT NOT NULL,
    parent_id BIGINT NULL,
    name VARCHAR(255) NOT NULL,
    color VARCHAR(7) NULL, -- hex color
    order_index INTEGER DEFAULT 0,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES folders(id) ON DELETE CASCADE
);
```

### 17. document_folder
Relación muchos a muchos entre documentos y carpetas.

```sql
CREATE TABLE document_folder (
    document_id BIGINT NOT NULL,
    folder_id BIGINT NOT NULL,
    created_at TIMESTAMP NOT NULL,
    PRIMARY KEY (document_id, folder_id),
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (folder_id) REFERENCES folders(id) ON DELETE CASCADE
);
```

### 18. tags
Etiquetas para categorizar documentos.

```sql
CREATE TABLE tags (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL,
    name VARCHAR(100) NOT NULL,
    color VARCHAR(7) NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE (user_id, name)
);
```

### 19. document_tag
Relación muchos a muchos entre documentos y tags.

```sql
CREATE TABLE document_tag (
    document_id BIGINT NOT NULL,
    tag_id BIGINT NOT NULL,
    created_at TIMESTAMP NOT NULL,
    PRIMARY KEY (document_id, tag_id),
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
);
```

### 20. teams
Equipos/organizaciones.

```sql
CREATE TABLE teams (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    logo_url VARCHAR(500) NULL,
    primary_color VARCHAR(7) NULL,
    secondary_color VARCHAR(7) NULL,
    plan VARCHAR(50) NOT NULL DEFAULT 'free', -- free, basic, professional, enterprise
    max_users INTEGER NULL,
    max_documents_per_month INTEGER NULL,
    settings JSON NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    deleted_at TIMESTAMP NULL
);
```

### 21. team_user
Relación entre usuarios y equipos.

```sql
CREATE TABLE team_user (
    id BIGSERIAL PRIMARY KEY,
    team_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'member', -- owner, admin, member
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE (team_id, user_id)
);
```

### 22. webhooks
Configuración de webhooks para integraciones.

```sql
CREATE TABLE webhooks (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL DEFAULT gen_random_uuid(),
    user_id BIGINT NOT NULL,
    team_id BIGINT NULL,
    url VARCHAR(1000) NOT NULL,
    secret VARCHAR(255) NOT NULL,
    events JSON NOT NULL, -- array of event types to listen to
    is_active BOOLEAN DEFAULT TRUE,
    last_triggered_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
);
```

### 23. webhook_logs
Registro de llamadas a webhooks.

```sql
CREATE TABLE webhook_logs (
    id BIGSERIAL PRIMARY KEY,
    webhook_id BIGINT NOT NULL,
    event_type VARCHAR(100) NOT NULL,
    payload JSON NOT NULL,
    response_code INTEGER NULL,
    response_body TEXT NULL,
    error TEXT NULL,
    created_at TIMESTAMP NOT NULL,
    FOREIGN KEY (webhook_id) REFERENCES webhooks(id) ON DELETE CASCADE
);
```

### 24. certificates
Certificados digitales de usuarios.

```sql
CREATE TABLE certificates (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL DEFAULT gen_random_uuid(),
    user_id BIGINT NOT NULL,
    name VARCHAR(255) NOT NULL,
    certificate_data TEXT NOT NULL, -- PEM format
    private_key_encrypted TEXT NOT NULL,
    issuer VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    serial_number VARCHAR(255) NOT NULL,
    valid_from TIMESTAMP NOT NULL,
    valid_until TIMESTAMP NOT NULL,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### 25. password_reset_tokens
Tokens para reseteo de contraseña.

```sql
CREATE TABLE password_reset_tokens (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL
);
```

### 26. personal_access_tokens
Tokens de API para usuarios.

```sql
CREATE TABLE personal_access_tokens (
    id BIGSERIAL PRIMARY KEY,
    tokenable_type VARCHAR(255) NOT NULL,
    tokenable_id BIGINT NOT NULL,
    name VARCHAR(255) NOT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    abilities TEXT NULL,
    last_used_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL
);
```

## Índices

```sql
-- Users
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_uuid ON users(uuid);
CREATE INDEX idx_users_deleted_at ON users(deleted_at);

-- Documents
CREATE INDEX idx_documents_user_id ON documents(user_id);
CREATE INDEX idx_documents_uuid ON documents(uuid);
CREATE INDEX idx_documents_status ON documents(status);
CREATE INDEX idx_documents_created_at ON documents(created_at);
CREATE INDEX idx_documents_expires_at ON documents(expires_at);

-- Document Signers
CREATE INDEX idx_document_signers_document_id ON document_signers(document_id);
CREATE INDEX idx_document_signers_email ON document_signers(email);
CREATE INDEX idx_document_signers_access_token ON document_signers(access_token);
CREATE INDEX idx_document_signers_status ON document_signers(status);

-- Document Events
CREATE INDEX idx_document_events_document_id ON document_events(document_id);
CREATE INDEX idx_document_events_created_at ON document_events(created_at);
CREATE INDEX idx_document_events_event_type ON document_events(event_type);

-- Notifications
CREATE INDEX idx_notifications_notifiable ON notifications(notifiable_type, notifiable_id);
CREATE INDEX idx_notifications_read_at ON notifications(read_at);
```

## Roles Predefinidos

1. **super_admin** - Control total del sistema
2. **admin** - Administrador de organización
3. **business_user** - Usuario empresa (puede enviar documentos)
4. **standard_user** - Usuario estándar (solo firma)
5. **observer** - Solo puede ver documentos

## Permisos por Módulo

### Usuarios
- `users.view`
- `users.create`
- `users.update`
- `users.delete`

### Documentos
- `documents.view`
- `documents.create`
- `documents.update`
- `documents.delete`
- `documents.send`
- `documents.cancel`

### Plantillas
- `templates.view`
- `templates.create`
- `templates.update`
- `templates.delete`

### Equipos
- `teams.view`
- `teams.create`
- `teams.update`
- `teams.delete`
- `teams.invite_users`

### Reportes
- `reports.view`
- `reports.export`

### Configuración
- `settings.view`
- `settings.update`
