# Organization Management Tool

A comprehensive PHP-based organization management system with Admin and Employee panels for managing profiles, assignments, leads, and matches.

## Features

### Admin Panel
- **Employee Management**: Add, edit, activate/deactivate employees
- **Profile Management**: Create and manage customer profiles with detailed information
- **Profile Assignment**: Assign profiles to employees with date tracking
- **Reminders System**: Track upcoming assignment end dates
- **Filter System**: Filter profiles by phone, caste, name, employee ID
- **Caste Management**: Manage castes and sub-castes with hierarchical dropdowns

### Employee Panel
- **Dashboard**: View assigned profiles, leads, and statistics
- **Profile Management**: Create and view assigned profiles
- **Leads Management**: Add and manage leads for assigned profiles
- **Matches Management**: Arrange and track matches for profiles

## Technical Features

- **Authentication**: Secure login system for admin and employees
- **Database**: MySQL with comprehensive relational schema
- **Validation**: Phone number validation, duplicate checking
- **File Upload**: Photo upload for profiles
- **Responsive Design**: Modern Bootstrap-based UI
- **Dynamic Dropdowns**: Caste/Sub-caste dependent dropdowns
- **Date Tracking**: Assignment periods with reminder system

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP (for local development)

### Setup Instructions

1. **Database Setup**
   - Import the `database.sql` file into your MySQL database
   - Update database credentials in `config/database.php` if needed

2. **File Structure**
   - Place all files in your web server's document root
   - Ensure the `uploads/photos/` directory is writable

3. **Default Login**
   - Admin Username: `admin`
   - Admin Password: `admin123`

## Directory Structure

```
main/
├── config/
│   └── database.php          # Database configuration and helper functions
├── admin/
│   ├── dashboard.php         # Admin dashboard
│   ├── employees.php         # Employee management
│   ├── profiles.php          # Profile management
│   ├── assignments.php       # Profile assignments
│   ├── reminders.php         # Assignment reminders
│   ├── castes.php            # Caste management
│   └── get_sub_castes.php    # AJAX sub-caste loader
├── employee/
│   ├── dashboard.php         # Employee dashboard
│   ├── profiles.php          # Profile management
│   ├── leads.php             # Leads management
│   └── matches.php           # Matches management
├── uploads/
│   └── photos/               # Profile photo uploads
├── index.php                 # Login page
├── logout.php                # Logout handler
├── database.sql              # Database schema
└── README.md                 # This file
```

## Database Schema

### Main Tables
- `admins` - Administrator accounts
- `employees` - Employee accounts
- `castes` - Caste categories
- `sub_castes` - Sub-caste categories
- `profiles` - Customer profiles
- `profile_assignments` - Profile to employee assignments
- `leads` - Lead management
- `matches` - Match arrangements

## Usage

### Admin Workflow
1. Login as admin
2. Add employees with credentials
3. Create customer profiles
4. Assign profiles to employees with start/end dates
5. Monitor assignments and reminders
6. Manage castes and sub-castes

### Employee Workflow
1. Login with assigned credentials
2. View assigned profiles
3. Add leads for assigned profiles
4. Arrange matches for profiles
5. Track progress on dashboard

## Security Features
- Password hashing using PHP's password_hash()
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- Session-based authentication
- File upload validation

## Browser Compatibility
- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## Support

For issues and support, please check the code comments and ensure all prerequisites are met before deployment.

## License

This project is provided as-is for educational and organizational use.
