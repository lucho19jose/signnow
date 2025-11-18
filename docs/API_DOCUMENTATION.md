# SignNow API Documentation

## Base URL

```
Development: http://localhost:8000/api
Production: https://api.signnow.com
```

## Authentication

All protected endpoints require a JWT bearer token.

### Headers

```http
Authorization: Bearer {your_jwt_token}
Content-Type: application/json
Accept: application/json
```

## Response Format

### Success Response

```json
{
  "success": true,
  "data": {},
  "message": "Operation successful",
  "meta": {
    "timestamp": "2024-11-18T10:00:00Z"
  }
}
```

### Error Response

```json
{
  "success": false,
  "error": {
    "code": "ERROR_CODE",
    "message": "Error description",
    "details": {}
  }
}
```

## API Endpoints

### Authentication

#### Register User

```http
POST /auth/register
```

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "SecurePass123!",
  "password_confirmation": "SecurePass123!"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "uuid": "550e8400-e29b-41d4-a716-446655440000",
      "name": "John Doe",
      "email": "john@example.com"
    },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
  }
}
```

#### Login

```http
POST /auth/login
```

**Request Body:**
```json
{
  "email": "john@example.com",
  "password": "SecurePass123!"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    }
  }
}
```

#### Refresh Token

```http
POST /auth/refresh
```

**Response:**
```json
{
  "success": true,
  "data": {
    "access_token": "new_token_here",
    "token_type": "bearer",
    "expires_in": 3600
  }
}
```

#### Logout

```http
POST /auth/logout
```

### Users

#### Get Current User

```http
GET /user
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "uuid": "550e8400-e29b-41d4-a716-446655440000",
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "+1234567890",
    "company": "Acme Corp",
    "job_title": "CEO",
    "photo_url": "https://...",
    "two_factor_enabled": false,
    "created_at": "2024-01-01T00:00:00Z"
  }
}
```

#### Update Profile

```http
PUT /user
```

**Request Body:**
```json
{
  "name": "John Updated",
  "phone": "+1234567890",
  "company": "New Company",
  "job_title": "CTO"
}
```

### Documents

#### List Documents

```http
GET /documents
```

**Query Parameters:**
- `page` - Page number (default: 1)
- `per_page` - Items per page (default: 15, max: 100)
- `status` - Filter by status (draft, sent, completed, etc.)
- `search` - Search by title
- `sort` - Sort field (created_at, title, status)
- `order` - Sort order (asc, desc)

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "uuid": "doc-uuid",
      "title": "Service Agreement 2024",
      "status": "sent",
      "page_count": 5,
      "created_at": "2024-11-15T10:00:00Z",
      "expires_at": "2024-12-15T10:00:00Z",
      "signers_count": 2,
      "signed_count": 1
    }
  ],
  "meta": {
    "current_page": 1,
    "total": 50,
    "per_page": 15,
    "last_page": 4
  }
}
```

#### Create Document

```http
POST /documents
```

**Request (multipart/form-data):**
```
file: [PDF file]
title: "Contract Agreement"
description: "Annual service contract"
reference: "REF-2024-001"
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "uuid": "doc-uuid",
    "title": "Contract Agreement",
    "status": "draft",
    "file_path": "documents/...",
    "page_count": 3,
    "file_size": 524288
  }
}
```

#### Get Document

```http
GET /documents/{uuid}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "uuid": "doc-uuid",
    "title": "Contract Agreement",
    "description": "Annual service contract",
    "status": "sent",
    "file_path": "documents/...",
    "page_count": 3,
    "signers": [
      {
        "id": 1,
        "name": "Jane Smith",
        "email": "jane@example.com",
        "status": "signed",
        "signed_at": "2024-11-16T10:00:00Z"
      }
    ],
    "fields": [],
    "created_at": "2024-11-15T10:00:00Z"
  }
}
```

#### Update Document

```http
PUT /documents/{uuid}
```

**Request Body:**
```json
{
  "title": "Updated Title",
  "description": "Updated description"
}
```

#### Delete Document

```http
DELETE /documents/{uuid}
```

#### Send Document

```http
POST /documents/{uuid}/send
```

**Request Body:**
```json
{
  "signers": [
    {
      "name": "Jane Smith",
      "email": "jane@example.com",
      "role": "signer",
      "order_index": 1,
      "personal_message": "Please review and sign"
    }
  ],
  "message": "Please sign this document",
  "expires_at": "2024-12-31T23:59:59Z"
}
```

#### Cancel Document

```http
POST /documents/{uuid}/cancel
```

**Request Body:**
```json
{
  "reason": "No longer needed"
}
```

### Document Fields

#### Add Field to Document

```http
POST /documents/{uuid}/fields
```

**Request Body:**
```json
{
  "type": "signature",
  "label": "Client Signature",
  "page_number": 1,
  "x_position": 100.50,
  "y_position": 200.75,
  "width": 150,
  "height": 50,
  "is_required": true,
  "signer_id": 1
}
```

#### Update Field

```http
PUT /fields/{field_uuid}
```

#### Delete Field

```http
DELETE /fields/{field_uuid}
```

### Signers

#### Get Document Signers

```http
GET /documents/{uuid}/signers
```

#### Add Signer

```http
POST /documents/{uuid}/signers
```

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "phone": "+1234567890",
  "role": "signer",
  "order_index": 1,
  "signing_order": "sequential",
  "personal_message": "Please sign",
  "require_authentication": true
}
```

#### Remove Signer

```http
DELETE /signers/{signer_uuid}
```

### Signatures

#### List User Signatures

```http
GET /signatures
```

#### Create Signature

```http
POST /signatures
```

**Request Body:**
```json
{
  "type": "drawn",
  "signature_data": "data:image/png;base64,...",
  "initials_data": "data:image/png;base64,...",
  "is_default": true
}
```

#### Set Default Signature

```http
PUT /signatures/{uuid}/default
```

#### Delete Signature

```http
DELETE /signatures/{uuid}
```

### Templates

#### List Templates

```http
GET /templates
```

#### Create Template

```http
POST /templates
```

#### Get Template

```http
GET /templates/{uuid}
```

#### Delete Template

```http
DELETE /templates/{uuid}
```

### Notifications

#### List Notifications

```http
GET /notifications
```

**Query Parameters:**
- `unread_only` - Filter unread notifications (boolean)

#### Mark as Read

```http
PUT /notifications/{id}/read
```

#### Mark All as Read

```http
PUT /notifications/read-all
```

### Teams

#### List User Teams

```http
GET /teams
```

#### Create Team

```http
POST /teams
```

#### Get Team

```http
GET /teams/{uuid}
```

#### Invite User to Team

```http
POST /teams/{uuid}/invite
```

**Request Body:**
```json
{
  "email": "user@example.com",
  "role": "member"
}
```

### Statistics

#### Get Dashboard Statistics

```http
GET /statistics/dashboard
```

**Response:**
```json
{
  "success": true,
  "data": {
    "total_documents": 150,
    "pending_signatures": 12,
    "completed_documents": 120,
    "waiting_for_others": 8,
    "expiring_soon": 3,
    "completion_rate": 85.5,
    "average_completion_time": "2.5 days"
  }
}
```

#### Get Reports

```http
GET /statistics/reports
```

**Query Parameters:**
- `start_date` - Start date (YYYY-MM-DD)
- `end_date` - End date (YYYY-MM-DD)
- `group_by` - Group by (day, week, month)

## Public Endpoints

### Sign Document (Public)

```http
GET /sign/{access_token}
```

Returns document info for signing.

```http
POST /sign/{access_token}
```

**Request Body:**
```json
{
  "fields": [
    {
      "field_id": 1,
      "value": "data:image/png;base64,..."
    }
  ],
  "verification_code": "123456"
}
```

## Error Codes

| Code | Description |
|------|-------------|
| `UNAUTHORIZED` | Invalid or missing authentication token |
| `FORBIDDEN` | Insufficient permissions |
| `NOT_FOUND` | Resource not found |
| `VALIDATION_ERROR` | Invalid input data |
| `DOCUMENT_EXPIRED` | Document has expired |
| `ALREADY_SIGNED` | Document already signed |
| `INVALID_TOKEN` | Invalid access token |
| `RATE_LIMIT_EXCEEDED` | Too many requests |

## Rate Limiting

- **Authenticated requests**: 1000 requests per hour
- **Unauthenticated requests**: 100 requests per hour
- **Document signing**: 50 requests per hour

Rate limit headers:
```http
X-RateLimit-Limit: 1000
X-RateLimit-Remaining: 999
X-RateLimit-Reset: 1699999999
```

## Webhooks

Configure webhooks to receive real-time notifications.

### Events

- `document.created`
- `document.sent`
- `document.viewed`
- `document.signed`
- `document.completed`
- `document.rejected`
- `document.expired`
- `signer.signed`

### Webhook Payload

```json
{
  "event": "document.signed",
  "timestamp": "2024-11-18T10:00:00Z",
  "data": {
    "document_id": 1,
    "document_uuid": "doc-uuid",
    "signer_id": 1,
    "signer_email": "jane@example.com"
  }
}
```

## API Versioning

Current version: `v1`

Base URL includes version: `/api/v1/...`

## SDK & Libraries

- JavaScript/TypeScript: `npm install @signnow/sdk`
- PHP: `composer require signnow/sdk-php`
- Python: `pip install signnow-sdk`

## Support

- API Status: https://status.signnow.com
- Documentation: https://docs.signnow.com
- Support: api-support@signnow.com
