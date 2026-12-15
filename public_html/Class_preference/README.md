# Class Preference App

A web application for members to log in and set their preferred class times for Monday, Tuesday, and Thursday.

## Features

- Member login using existing user credentials
- Class time preference selection for:
  - Monday: 19:00 or 19:30
  - Tuesday: 19:00 or 19:30
  - Thursday: 19:00 or 19:30
- Save and update preferences
- Modern UI matching the existing webapp design

## Setup Instructions

### 1. Database Setup

Run the SQL file to create the required table:

```sql
-- Execute the setup_database.sql file
mysql -u your_username -p your_database < Class_preference/setup_database.sql
```

Or manually run the SQL commands from `setup_database.sql` in your database management tool.

### 2. File Structure

The app is located in the `Class_preference/` directory with the following structure:

```
Class_preference/
├── login.php              # Login page
├── preferences.php        # Main preference selection page
├── logout.php             # Logout handler
├── api/
│   ├── login.php          # Login API endpoint
│   └── save_preferences.php # Save preferences API endpoint
├── setup_database.sql     # Database setup script
└── README.md              # This file
```

### 3. Access the App

Navigate to: `http://your-domain/Class_preference/login.php`

## Usage

1. **Login**: Members use their existing email and password to log in
2. **Select Preferences**: Choose preferred class times for Monday, Tuesday, and Thursday
3. **Save**: Click "Save Preferences" to store your choices
4. **Update**: Return anytime to update your preferences

## Database Schema

The `class_preferences` table stores:
- `user_id` (foreign key to users table)
- `monday_time` (19:00, 19:30, or NULL)
- `tuesday_time` (19:00, 19:30, or NULL)
- `thursday_time` (19:00, 19:30, or NULL)
- `created_at` and `updated_at` timestamps

## API Endpoints

### POST `/Class_preference/api/login.php`
Authenticates a user and creates a session.

**Request:**
```json
{
  "email": "user@example.com",
  "password": "password123"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "user@example.com",
    "role": "member"
  }
}
```

### POST `/Class_preference/api/save_preferences.php`
Saves or updates class time preferences for the logged-in user.

**Request:**
```json
{
  "monday_time": "19:00",
  "tuesday_time": "19:30",
  "thursday_time": ""
}
```

**Response:**
```json
{
  "success": true,
  "message": "Preferences saved successfully!"
}
```

## Design

The app uses:
- **Tailwind CSS** for styling (matching the main webapp)
- **Inter font** for typography
- **Purple accent colors** (#purple-600) matching the login page
- **Responsive design** for mobile and desktop
- **Modern card-based UI** with rounded corners and shadows

## Security

- Session-based authentication
- Password verification using PHP's `password_verify()`
- SQL injection protection via prepared statements
- User authentication required for all preference operations

