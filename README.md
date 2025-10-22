# Smart Attendance Tracker - Student Version

A comprehensive web-based attendance management system for students to track their daily attendance, manage subjects, and monitor attendance percentages.

## 🎯 Project Overview

This is a DBMS mini-project that allows students to:
- Create and manage subjects
- Setup a weekly timetable
- Mark daily attendance
- View subject-wise and overall attendance statistics
- Generate reports (daily, weekly, monthly)
- Get alerts when attendance drops below 75%

## 📋 Tech Stack

- **Frontend**: HTML5, CSS3, JavaScript
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Charts**: Chart.js

## 🗂️ Project Structure

```
attendance-tracker/
├── config.php                 # Database configuration
├── auth.php                   # Authentication system
├── subjects.php               # Subject management API
├── timetable.php              # Timetable management API
├── attendance.php             # Attendance management API
├── styles.css                 # Main stylesheet
├── login.php                  # Login/Signup page
├── dashboard.php              # Main dashboard
├── subjects.html              # Subject management page
├── timetable.html             # Timetable setup page
├── mark-attendance.html       # Daily attendance marking
├── reports.html               # Reports and analytics
├── attendance_tracker.sql     # Database schema
└── README.md                  # This file
```

## 🚀 Installation Instructions

### Prerequisites

- XAMPP/WAMP/LAMP server (with PHP 7.4+ and MySQL 5.7+)
- Web browser (Chrome, Firefox, Safari, Edge)
- Text editor (VS Code, Sublime Text, etc.)

### Step 1: Setup Database

1. Start your MySQL server (via XAMPP/WAMP Control Panel)

2. Open phpMyAdmin (usually at `http://localhost/phpmyadmin`)

3. Create a new database:
   - Click on "New" in the left sidebar
   - Enter database name: `attendance_tracker`
   - Click "Create"

4. Import the database schema:
   - Select the `attendance_tracker` database
   - Click on "Import" tab
   - Click "Choose File" and select `attendance_tracker.sql`
   - Click "Go" at the bottom

### Step 2: Configure Database Connection

1. Open `config.php` in your text editor

2. Update the database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');         // Your MySQL username
define('DB_PASS', '');             // Your MySQL password
define('DB_NAME', 'attendance_tracker');
```

### Step 3: Setup Project Files

1. Copy all project files to your web server directory:
   - **XAMPP**: `C:\xampp\htdocs\attendance-tracker\`
   - **WAMP**: `C:\wamp64\www\attendance-tracker\`
   - **LAMP**: `/var/www/html/attendance-tracker/`

2. Ensure all files have proper read permissions

### Step 4: Access the Application

1. Start Apache and MySQL servers

2. Open your web browser

3. Navigate to: `http://localhost/attendance-tracker/login.php`

4. Create a new account by clicking "Sign Up"

## 👤 Default Test Account

The database comes with a sample account (optional):

- **Email**: john.doe@example.com
- **Password**: student123

This account has pre-populated subjects and timetable for testing.

## 📖 User Guide

### 1. First-Time Setup

**Step 1: Register**
- Open the application
- Click "Sign Up"
- Enter your name, email, and password
- Click "Sign Up"

**Step 2: Add Subjects**
- Go to "Subjects" from the sidebar
- Click "+ Add Subject"
- Enter subject name and code (optional)
- Click "Save Subject"
- Repeat for all your subjects

**Step 3: Setup Timetable**
- Go to "Timetable" from the sidebar
- Click on any empty slot
- Select the subject for that period
- Click "Save"
- Repeat for all periods across all days

### 2. Daily Usage

**Marking Attendance**
1. Go to "Mark Attendance"
2. Select the date (defaults to today)
3. Click "Load Classes"
4. For each class, click "Present" or "Absent"
5. Add notes if needed (optional)
6. Click "Save Attendance"

### 3. Viewing Reports

**Dashboard**
- Shows overall statistics
- Displays subject-wise attendance
- Highlights subjects below 75%

**Reports Page**
- **Overview**: Subject-wise performance chart
- **Daily Report**: Attendance for a specific date
- **Weekly Summary**: Week-long attendance trends
- **Monthly Summary**: Month-wise statistics
- **Custom Range**: Attendance for any date range

## 🔧 Features Explained

### Timetable Management
- Create weekly timetable (Monday-Saturday)
- Assign subjects to specific periods
- Edit or remove any slot
- **Saturday Substitution**: Copy another day's timetable to Saturday
- Clear entire timetable

### Attendance Tracking
- Mark attendance for each class
- Add notes (e.g., "Medical Leave", "Substitution")
- Edit previous attendance records
- View daily, weekly, and monthly summaries

### Reports & Analytics
- Visual charts using Chart.js
- Subject-wise attendance percentage
- Overall attendance calculation
- Threshold alerts (below 75%)
- Export-ready tables

### Calculation Logic

**Subject Attendance Percentage:**
```
Percentage = (Classes Attended / Total Classes) × 100
```

**Overall Attendance Percentage:**
```
Percentage = (Total Attended Classes / Total Classes Held) × 100
```

## 🗄️ Database Schema

### Tables

1. **users** - Student account information
2. **subjects** - Subjects created by each student
3. **timetable** - Weekly class schedule
4. **attendance_records** - Daily attendance records

### Views

1. **subject_attendance_summary** - Subject-wise statistics
2. **overall_attendance_summary** - Overall statistics
3. **daily_attendance_report** - Date-wise reports

### Stored Procedures

1. **GetSubjectAttendance** - Get attendance for a specific subject
2. **GetSubjectsBelowThreshold** - Find subjects below attendance threshold

## 🔐 Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention using prepared statements
- Session-based authentication
- Input sanitization
- CSRF protection ready

## 🐛 Troubleshooting

### Common Issues

**1. Database Connection Error**
```
Solution: Check config.php credentials and ensure MySQL is running
```

**2. Blank Page After Login**
```
Solution: Check PHP error logs, ensure all files are in correct directory
```

**3. Charts Not Loading**
```
Solution: Ensure internet connection (Chart.js loads from CDN)
```

**4. Can't Add Subjects**
```
Solution: Check browser console for errors, verify subjects.php is accessible
```

### Enable Error Reporting

Add to top of PHP files for debugging:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 📊 Database Queries Examples

**Get User's Overall Attendance:**
```sql
SELECT * FROM overall_attendance_summary WHERE user_id = 1;
```

**Find Subjects Below 75%:**
```sql
CALL GetSubjectsBelowThreshold(1, 75.00);
```

**View All Attendance Records:**
```sql
SELECT * FROM daily_attendance_report WHERE user_id = 1 ORDER BY date DESC;
```

## 🎓 Project Demo Points

For project presentation, highlight:

1. **Database Design**: Normalized schema with proper relationships
2. **CRUD Operations**: Complete Create, Read, Update, Delete functionality
3. **Complex Queries**: Views and stored procedures
4. **User Interface**: Responsive, modern design
5. **Business Logic**: Attendance percentage calculations
6. **Reports**: Multiple report types with visualizations
7. **Security**: Password hashing and SQL injection prevention

## 📝 Future Enhancements

- Email notifications for low attendance
- Mobile app version
- Export reports to PDF
- Attendance prediction using historical data
- Teacher portal for class-wide attendance
- Integration with college ERP systems

## 👨‍💻 Developer Notes

### File Descriptions

- **config.php**: Database connection and helper functions
- **auth.php**: Login/signup/logout handling
- **subjects.php**: CRUD operations for subjects
- **timetable.php**: Timetable management including Saturday substitution
- **attendance.php**: Attendance marking and retrieval
- **styles.css**: Responsive CSS with modern design
- **HTML files**: Frontend pages with JavaScript for API calls

### API Endpoints

All API files accept POST/GET requests with an `action` parameter:

**subjects.php**
- `add` - Add new subject
- `update` - Update subject
- `delete` - Delete subject
- `get_all` - Get all subjects

**timetable.php**
- `set_slot` - Set/update timetable slot
- `delete_slot` - Remove slot
- `clear` - Clear entire timetable
- `copy_day` - Copy day's timetable to another day
- `get_all` - Get complete timetable

**attendance.php**
- `mark` - Mark attendance
- `get_by_date` - Get attendance for specific date
- `subject_summary` - Subject-wise summary
- `overall_summary` - Overall summary
- `weekly` - Weekly summary