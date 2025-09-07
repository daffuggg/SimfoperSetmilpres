# API Documentation - Sistem Personel TNI-POLRI

## Base URL
```
http://localhost/sistem-personel-tni-polri/api/
```

## Authentication
Most endpoints require session-based authentication. Users must login first through the web interface or login API.

## Response Format
All API responses follow this format:
```json
{
    "success": true|false,
    "data": {}, // Present when success is true
    "message": "Response message"
}
```

## Error Codes
- `200` - Success
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `405` - Method Not Allowed
- `500` - Internal Server Error

---

## Authentication Endpoints

### POST /api/auth/login.php
Login user with username and password.

**Request:**
```json
{
    "username": "admin",
    "password": "admin123",
    "csrf_token": "csrf_token_value"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Login berhasil",
    "redirect": "../pages/user/dashboard.php",
    "user": {
        "id": 1,
        "username": "admin",
        "full_name": "Administrator",
        "role": "admin"
    }
}
```

### POST /api/auth/logout.php
Logout current user.

**Response:**
```json
{
    "success": true,
    "message": "Logout berhasil"
}
```

---

## User Endpoints

### GET /api/user/get-user-info.php
Get current user information.

**Response:**
```json
{
    "success": true,
    "user": {
        "id": 1,
        "username": "admin",
        "full_name": "Administrator",
        "role": "admin",
        "login_time": 1693564800
    }
}
```

### GET /api/user/get-user-profile.php
Get complete user profile including personnel data.

**Response:**
```json
{
    "success": true,
    "data": {
        "profile": {
            "id": 1,
            "nrp": "TNI001",
            "nama": "Serda Budi Santoso",
            "pangkat": "Serda",
            "matra": "TNI AD",
            // ... other personnel fields
        },
        "has_data": true,
        "pending_changes": [],
        "documents": [],
        "calculated_fields": {
            "umur": 31,
            "lama_jabat_tni": "8 tahun 7 bulan",
            "lama_jabat_setneg": "3 tahun 2 bulan",
            "masa_kerja": "8 tahun 7 bulan"
        }
    }
}
```

### POST /api/user/update-profile.php
Update user profile data.

**Request:**
```json
{
    "nama": "Serda Budi Santoso",
    "pangkat": "Serda",
    "tanggal_lahir": "1992-05-20",
    // ... other personnel fields
}
```

**Response:**
```json
{
    "success": true,
    "message": "Profile updated successfully",
    "data": {
        "personnel_id": 1,
        "pending_changes": 5
    }
}
```

### GET /api/user/get-statistics.php
Get dashboard statistics.

**Response:**
```json
{
    "success": true,
    "data": {
        "stats": {
            "total_personnel": 150,
            "total_tni": 120,
            "total_tni_ad": 80,
            "total_tni_au": 25,
            "total_tni_al": 15,
            "total_polri": 30,
            "total_active": 145,
            "total_inactive": 5
        },
        "recent_activities": [
            {
                "action": "LOGIN",
                "description": "User logged in successfully",
                "created_at": "2025-08-11 04:13:16",
                "user_name": "Administrator"
            }
        ],
        "upcoming_birthdays": [
            {
                "id": 1,
                "nama": "Serda Budi Santoso",
                "pangkat": "Serda",
                "matra": "TNI AD",
                "tanggal_lahir": "1992-05-20",
                "days_until_birthday": 3
            }
        ]
    }
}
```

### GET /api/user/get-recent-activities.php
Get user's recent activities.

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "action": "LOGIN",
            "description": "User logged in successfully",
            "ip_address": "127.0.0.1",
            "created_at": "2025-08-11 04:13:16",
            "personnel_name": null,
            "personnel_nrp": null,
            "formatted_date": "11 Aug 2025 04:13",
            "time_ago": "2 jam yang lalu"
        }
    ]
}
```

### GET /api/user/get-update-history.php
Get user's update history.

**Response:**
```json
{
    "success": true,
    "data": {
        "history": [
            {
                "id": 1,
                "field_name": "pangkat",
                "old_value": "Kopda",
                "new_value": "Serda",
                "status": "approved",
                "admin_comment": "Approved",
                "created_at": "2025-08-10 10:00:00",
                "processed_at": "2025-08-10 15:30:00",
                "processed_by_name": "Administrator"
            }
        ],
        "pending_count": 2,
        "approved_count": 15,
        "rejected_count": 1
    }
}
```

### POST /api/user/upload-document.php
Upload document file.

**Request:** (multipart/form-data)
```
document: [file]
document_type: "ktp" | "sim" | "ijazah" | "sertifikat" | "lainnya"
description: "Document description"
```

**Response:**
```json
{
    "success": true,
    "message": "Document uploaded successfully",
    "data": {
        "document_id": 1,
        "file_name": "ktp_20250811_041316.pdf",
        "file_path": "assets/uploads/documents/ktp_20250811_041316.pdf",
        "file_size": 524288,
        "document_type": "ktp"
    }
}
```

### POST /api/user/upload-photo.php
Upload profile photo.

**Request:** (multipart/form-data)
```
photo: [image file]
```

**Response:**
```json
{
    "success": true,
    "message": "Photo uploaded successfully",
    "data": {
        "file_name": "photo_20250811_041316.jpg",
        "file_path": "assets/uploads/photos/photo_20250811_041316.jpg",
        "file_size": 1048576
    }
}
```

---

## Admin Endpoints

### GET /api/admin/get-all-personnel.php
Get all personnel data with pagination and filtering.

**Query Parameters:**
- `page` (int): Page number (default: 1)
- `limit` (int): Records per page (default: 20)
- `search` (string): Search in nama, nrp, pangkat
- `matra` (string): Filter by matra
- `status` (string): Filter by status_data

**Response:**
```json
{
    "success": true,
    "data": {
        "personnel": [
            {
                "id": 1,
                "nrp": "TNI001",
                "nama": "Serda Budi Santoso",
                "pangkat": "Serda",
                "matra": "TNI AD",
                "status_data": "approved",
                "user_full_name": "Budi Santoso",
                "username": "budisantoso",
                "approved_by_name": "Administrator"
                // ... other fields
            }
        ],
        "pagination": {
            "current_page": 1,
            "total_pages": 8,
            "total_records": 150,
            "limit": 20
        }
    }
}
```

### POST /api/admin/approve-personnel.php
Approve or reject personnel data.

**Request:**
```json
{
    "personnel_id": 1,
    "action": "approve" | "reject",
    "comment": "Optional admin comment"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Personnel successfully approved",
    "data": {
        "personnel_id": 1,
        "action": "approve",
        "status": "approved"
    }
}
```

### GET /api/admin/get-dashboard-stats.php
Get comprehensive dashboard statistics for admin.

**Response:**
```json
{
    "success": true,
    "data": {
        "personnel": {
            "total_personnel": 150,
            "total_tni_ad": 80,
            "total_tni_au": 25,
            "total_tni_al": 15,
            "total_polri": 30,
            "total_tni": 120,
            "total_active": 145,
            "total_inactive": 5,
            "total_approved": 140,
            "total_pending": 8,
            "total_rejected": 2
        },
        "users": {
            "total_users": 25,
            "total_admins": 3,
            "total_regular_users": 22,
            "total_active_users": 24,
            "active_last_30_days": 18
        },
        "activities": {
            "total_activities": 1250,
            "unique_active_users": 18,
            "total_logins": 450,
            "total_uploads": 120,
            "total_updates": 85
        },
        "pending": {
            "personnel": 8,
            "updates": 12,
            "total": 20
        },
        "recent_activities": [
            // Recent activities array
        ],
        "upcoming_birthdays": [
            // Upcoming birthdays array
        ],
        "monthly_trend": [
            {
                "month": "2025-01",
                "count": 15
            }
        ]
    }
}
```

---

## File Upload Guidelines

### Supported File Types

**Documents:**
- PDF (.pdf)
- Microsoft Word (.doc, .docx)
- Microsoft Excel (.xls, .xlsx)

**Photos:**
- JPEG (.jpg, .jpeg)
- PNG (.png)
- GIF (.gif)

### File Size Limits
- Documents: Maximum 10MB
- Photos: Maximum 5MB

### File Naming Convention
Files are automatically renamed using the pattern:
```
{type}_{timestamp}.{extension}
```

Example: `ktp_20250811_041316.pdf`

---

## Error Handling

### Common Error Responses

**Authentication Required:**
```json
{
    "success": false,
    "message": "Not authenticated"
}
```

**Insufficient Permissions:**
```json
{
    "success": false,
    "message": "Unauthorized access"
}
```

**Validation Error:**
```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "nama": "Nama harus diisi",
        "nrp": "NRP tidak valid"
    }
}
```

**File Upload Error:**
```json
{
    "success": false,
    "message": "File upload failed: File too large"
}
```

---

## Rate Limiting

Currently, no rate limiting is implemented. Consider implementing rate limiting for production use.

## Security

- All endpoints use CSRF protection for POST requests
- File uploads are validated for type and size
- SQL injection protection through prepared statements
- XSS protection through output encoding
- Session-based authentication

## Testing

Use the provided `test-upload.php` file for testing upload functionality:
```
GET /test-upload.php - Test endpoint status
POST /test-upload.php - Test file upload
```
