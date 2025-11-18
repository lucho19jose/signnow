# Changelog

All notable changes to SignNow will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.2.0] - 2025-11-18

### Added - Backend API Implementation

#### Complete Laravel 11 Application
- Full Laravel 11 application structure
- Application entry points (artisan, public/index.php)
- Bootstrap configuration with middleware setup
- API routing with authentication guards
- Console routing with scheduled tasks

#### Configuration Files
- app.php - Application configuration
- auth.php - Authentication with JWT guard
- database.php - PostgreSQL configuration
- cors.php - CORS for frontend integration
- filesystems.php - S3/MinIO storage
- mail.php - Email configuration
- queue.php - Redis queue system
- cache.php - Redis caching
- jwt.php - JWT authentication settings
- services.php - Third-party services

#### Models (11 Eloquent Models)
- User model with JWT authentication
- Document model with soft deletes
- DocumentSigner model
- DocumentField model
- DocumentFieldValue model
- DocumentEvent model
- Signature model
- Template model with soft deletes
- Notification model
- Team model with soft deletes
- Folder model with hierarchy
- Tag model

#### Controllers
- **AuthController** - Registration, login, logout, refresh, profile
- **PasswordResetController** - Password reset flow
- **EmailVerificationController** - Email verification
- **UserController** - Profile management, password update
- **DocumentController** - CRUD, send, cancel, download, statistics
- **SignerController** - Signer management
- **SignatureController** - Public signing interface

#### Middleware
- AuthenticateJWT - JWT token validation
- EnsureEmailIsVerified - Email verification requirement

#### Notifications (Queued)
- DocumentSentNotification - Notify signers
- DocumentSignedNotification - Notify document owner
- DocumentCompletedNotification - All signatures collected
- SignatureReminderNotification - Reminder emails

#### Service Providers
- AppServiceProvider - Application bindings
- AuthServiceProvider - Authorization policies
- Exception Handler - Comprehensive API error handling

#### Database
- Database seeders with roles and permissions
- RoleAndPermissionSeeder - 5 roles, 25 permissions
- UserSeeder - Demo users (admin, user)
- Published Spatie Permission migrations
- Published Spatie Activity Log migrations

#### Features
- JWT authentication with refresh tokens
- Role-based access control (Spatie Permission)
- Activity logging (Spatie Activity Log)
- File upload with S3/MinIO
- PDF processing capabilities
- Email notifications with queues
- Comprehensive validation
- API error handling
- Event tracking for audit trail
- Document workflow management

### Security
- JWT token authentication
- Password hashing with bcrypt
- Email verification required
- Configurable password requirements
- IP address logging
- User agent tracking
- Access token for public signing
- File validation and size limits

### Dependencies Installed
- 145 Composer packages installed
- Laravel 11 framework
- JWT Auth (tymon/jwt-auth)
- Spatie packages (Permission, ActivityLog, QueryBuilder)
- PDF libraries (TCPDF, FPDI, FPDF)
- AWS SDK for S3
- Image processing (Intervention Image)
- Excel support (Maatwebsite Excel)
- Testing frameworks (PHPUnit)

### Configuration
- Application key generated
- JWT secret generated
- Environment file configured
- Storage permissions set

### Project Files
- README.md with setup instructions
- docs/DATABASE_SCHEMA.md - Complete database documentation
- docs/IMPLEMENTATION_GUIDE.md - Development guide
- docs/API_DOCUMENTATION.md - API reference
- docs/ROADMAP.md - Development roadmap
- docker-compose.yml for local development
- Setup script for easy initialization

### Infrastructure
- PostgreSQL 15 database
- Redis 7 for caching and queues
- MinIO for S3-compatible storage
- MailHog for email testing
- Docker containerization

### Frontend Structure
- Vue 3 with Composition API
- Quasar Framework integration
- Vue Router with authentication guards
- Pinia state management setup
- Layout components (Main, Auth)
- Basic pages (Dashboard, Login, Documents)
- Responsive design foundation

### Backend Structure
- Laravel 11 API structure
- Database migrations for core tables
- JWT authentication setup
- S3 storage configuration
- Email notification setup
- Queue system configuration

## [0.1.0] - 2024-11-18

### Added
- Initial commit
- Project foundation

---

## Release Notes

### Version 0.1.0 - Foundation Release

This is the initial foundation release of SignNow. It includes the complete project architecture, development environment setup, and scaffolding for both frontend and backend.

**What's Included:**
- Complete project structure
- Database schema design
- Docker development environment
- Frontend scaffolding with Vue 3 + Quasar
- Backend scaffolding with Laravel 11
- Comprehensive documentation

**What's Next:**
- Phase 1 (MVP) implementation
- Authentication system
- Document upload functionality
- Signature features
- Email notifications

**For Developers:**
- Review docs/IMPLEMENTATION_GUIDE.md for development workflow
- Review docs/ROADMAP.md for feature timeline
- Run ./setup.sh to initialize the development environment

---

## Version History

- **0.1.0** (2024-11-18) - Initial foundation release
