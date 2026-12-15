# React Apps Integration with Database

This directory contains React applications that connect to your PHP/MySQL database.

## Apps Included

1. **dojo-member-directory** - Displays a directory of all members with search and filtering
2. **jiu-jitsu-member-profile** - Shows detailed member profile with attendance and payment history

## Setup Instructions

### 1. API Endpoints

The apps connect to PHP API endpoints located in the `../api/` directory:

- `/api/members.php` - Returns list of all members for the directory
- `/api/member-profile.php?id={member_id}` - Returns detailed member profile data

### 2. Configure API Base URL

The React apps use an environment variable for the API base URL. You can configure this in two ways:

#### Option A: Environment Variable (Recommended for Production)

Create a `.env.local` file in each app directory:

**For dojo-member-directory:**
```
VITE_API_BASE_URL=http://localhost/api
```

**For jiu-jitsu-member-profile:**
```
VITE_API_BASE_URL=http://localhost/api
```

Replace `http://localhost` with your actual domain in production.

#### Option B: Default Configuration

If no environment variable is set, the apps will default to `/api`, which works if:
- The React apps are served from the same domain as your PHP backend
- Your server handles `/api/*` routes correctly

### 3. Install Dependencies

For each app, navigate to its directory and install dependencies:

```bash
cd app/dojo-member-directory
npm install

cd ../jiu-jitsu-member-profile
npm install
```

### 4. Development

Run each app in development mode:

```bash
# Terminal 1 - Member Directory
cd app/dojo-member-directory
npm run dev

# Terminal 2 - Member Profile
cd app/jiu-jitsu-member-profile
npm run dev
```

### 5. Building for Production

Build each app for production:

```bash
cd app/dojo-member-directory
npm run build

cd ../jiu-jitsu-member-profile
npm run build
```

The built files will be in the `dist` directory of each app. You can serve these files from your web server or integrate them into your PHP application.

## API Endpoints Details

### GET /api/members.php

Returns a JSON array of all members with the following structure:

```json
{
  "success": true,
  "data": [
    {
      "id": "1",
      "name": "John Doe",
      "imageUrl": "http://example.com/uploads/profile.jpg",
      "belt": "Blue",
      "age": 28,
      "status": "active",
      "isOnline": false,
      "lastActive": "2024-01-15"
    }
  ]
}
```

### GET /api/member-profile.php?id={member_id}

Returns detailed member profile information:

```json
{
  "success": true,
  "member": {
    "id": "m-123",
    "firstName": "John",
    "lastName": "Doe",
    "belt": "Blue Belt",
    "avatarUrl": "http://example.com/uploads/profile.jpg",
    "email": "john@example.com",
    "phone": "123-456-7890",
    "birthDate": "Jan 01, 1990",
    ...
  },
  "membership": {
    "name": "Monthly Unlimited",
    "frequency": "Recurring Monthly",
    "price": 150.00,
    "nextBillingDate": "February 01, 2024",
    "attendanceCount": 12,
    "attendanceTarget": "classes / mo"
  },
  "transactions": [...],
  "attendance": [...]
}
```

## Database Schema Requirements

The API endpoints expect the following tables:

- `users` - User/member information
- `active_memberships` - Active membership records
- `bookings` - Class attendance records
- `classes` - Class information
- `payment_history` - Payment transaction records

## Troubleshooting

### CORS Issues

If you encounter CORS errors, ensure your PHP API endpoints include proper CORS headers (they already do by default).

### API Not Found

If the API endpoints return 404:
1. Verify the `/api/` directory exists in your project root
2. Check your web server configuration allows PHP files in that directory
3. Ensure `db_config.php` is accessible from the API directory

### No Data Returned

If the APIs return empty data:
1. Check your database connection in `db_config.php`
2. Verify the database tables exist and contain data
3. Check server error logs for PHP errors

### React Apps Can't Connect

If the React apps can't connect to the API:
1. Check the API base URL configuration
2. Verify the API endpoints are accessible via browser
3. Check browser console for error messages
4. Ensure you're using the correct port/domain

## Notes

- The apps fall back to mock data if the API fails, so they will still function but without real data
- Profile pictures should be stored in a location accessible via HTTP
- The member profile app requires a member ID in the URL query parameter: `?id=123`

