# BloodSave - Blood Donation Platform

## Hospital portal

After importing blood_donation.sql, select the application database and import portal.sql (MariaDB/XAMPP) before serving the new pages. Existing local installations only need portal.sql once. Keep config.php specific to each environment.

Open portal.php to register a hospital. Admins open Dashboard Pro from admin.php, approve hospitals and assign stock batches. Use separate browser sessions to test both roles. Donation history is entered from the donor row and is separate from inventory. Only new registrations with map consent appear on map.php. GPS requires localhost or HTTPS. SMS reminders open a draft, PDF uses the print dialog and Excel imports the CSV export.

A comprehensive blood donation management system built with PHP, MySQL, and modern web technologies. This platform connects blood donors with those in need, featuring emergency request capabilities and robust admin management.

## 🌟 Features

### Core Functionality
- **Donor Registration**: Comprehensive registration form with validation
- **Blood Type Management**: Support for all 8 blood types (A+, A-, B+, B-, AB+, AB-, O+, O-)
- **Search & Filter**: Find donors by blood type, location, and status
- **Emergency Requests**: Real-time emergency blood request system
- **Admin Panel**: Complete donor management with CRUD operations
- **Mobile Responsive**: Optimized for all devices

### Security Features
- **CSRF Protection**: All forms protected against CSRF attacks
- **Input Validation**: Comprehensive server-side validation
- **SQL Injection Prevention**: Prepared statements throughout
- **Session Management**: Secure admin authentication
- **Password Hashing**: Bcrypt password hashing for admin accounts

### Database Features
- **Enhanced Schema**: Additional fields for better data management
- **Indexing**: Optimized database queries
- **Views**: Pre-built views for common queries
- **Foreign Keys**: Proper referential integrity
- **Timestamps**: Automatic creation and update tracking

## 🚀 Recent Improvements (v3.0.0)

### Security Enhancements
- ✅ **Centralized Configuration**: All settings in `config.php`
- ✅ **Improved Authentication**: Database-based admin users with password hashing
- ✅ **CSRF Protection**: All forms now include CSRF tokens
- ✅ **Input Sanitization**: Comprehensive input cleaning and validation
- ✅ **Session Timeout**: Automatic session expiration

### Database Improvements
- ✅ **Enhanced Schema**: Added age, gender, emergency contacts, status fields
- ✅ **Emergency Requests Table**: New table for emergency blood requests
- ✅ **Donation History**: Track donation history and dates
- ✅ **System Settings**: Configurable application settings
- ✅ **Database Views**: Optimized queries with pre-built views

### New Features
- ✅ **Emergency Request System**: Real-time emergency blood requests
- ✅ **Blood Availability Dashboard**: Live blood type availability
- ✅ **Enhanced Admin Panel**: Better donor management with status tracking
- ✅ **Improved Registration Form**: Additional fields and better UX
- ✅ **Notification System**: Placeholder for future SMS/email integration

### Code Quality
- ✅ **Modular Functions**: Centralized functions in `includes/functions.php`
- ✅ **Better Error Handling**: Comprehensive error management
- ✅ **Code Organization**: Improved file structure and separation of concerns
- ✅ **Validation Functions**: Reusable validation logic
- ✅ **Utility Functions**: Helper functions for common operations

## 📁 Project Structure

```
bloodbank/
├── config.php                 # Application configuration
├── db.php                     # Database connection
├── includes/
│   └── functions.php          # Helper functions
├── index.php                  # Home page
├── register.php               # Donor registration
├── blood.php                  # Blood donor directory
├── emergency.php              # Emergency request system
├── admin.php                  # Admin panel
├── save_donor.php            # Registration handler
├── about.php                  # About page
├── contact.php                # Contact page
├── blood_donation.sql         # Database schema
└── README.md                  # This file
```

## 🛠️ Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)

### Setup Instructions

1. **Clone/Download** the project files to your web server directory

2. **Database Setup**:
   ```sql
   -- Import the database schema
   mysql -u username -p database_name < blood_donation.sql
   ```

3. **Configuration**:
   - Update `config.php` with your database credentials
   - Modify application settings as needed

4. **File Permissions**:
   - Ensure web server has read/write access to the directory

5. **Admin Access**:
   - Default admin credentials: `admin` / `admin123`
   - **Important**: Change default password after first login

## 🔧 Configuration

### Database Settings (`config.php`)
```php
define('DB_HOST', 'your_host');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'your_database');
```

### Security Settings
```php
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD_HASH', 'hashed_password');
define('SESSION_TIMEOUT', 3600); // 1 hour
```

## 📊 Database Schema

### Main Tables
- **donors**: Blood donor information
- **emergency_requests**: Emergency blood requests
- **donation_history**: Donation tracking
- **admin_users**: Admin user management
- **system_settings**: Application configuration

### Key Features
- **Timestamps**: Automatic creation/update tracking
- **Indexing**: Optimized for fast queries
- **Foreign Keys**: Data integrity
- **Views**: Pre-built queries for common operations

## 🔐 Security Features

### Authentication
- Password hashing with bcrypt
- Session timeout management
- CSRF token protection
- Input validation and sanitization

### Data Protection
- Prepared statements for all database queries
- Input sanitization and validation
- XSS protection with htmlspecialchars
- SQL injection prevention

## 📱 User Interface

### Design Features
- **Responsive Design**: Works on all devices
- **Modern UI**: Tailwind CSS framework
- **Interactive Elements**: Hover effects and animations
- **Accessibility**: Screen reader friendly
- **Multilingual**: Somali language support

### Color Scheme
- **Primary**: Orange (#FB8500) - Medical/life-saving theme
- **Blood Types**: Color-coded badges for easy identification
- **Status Indicators**: Green (Active), Red (Inactive), Yellow (Temporary)

## 🚨 Emergency System

### Features
- **Real-time Requests**: Immediate emergency blood requests
- **Availability Dashboard**: Live blood type availability
- **Urgency Levels**: Critical, High, Medium, Low
- **Contact Integration**: Direct phone number display
- **Hospital Information**: Track hospital requirements

### Process
1. User submits emergency request
2. System validates blood type availability
3. Admin receives notification
4. Contact donor(s) immediately
5. Update request status

## 👨‍💼 Admin Features

### Donor Management
- **CRUD Operations**: Create, Read, Update, Delete donors
- **Search & Filter**: Find donors by various criteria
- **Status Management**: Active, Inactive, Temporarily Unavailable
- **Bulk Operations**: Export and manage multiple donors

### Emergency Management
- **Request Tracking**: Monitor emergency requests
- **Status Updates**: Update request progress
- **Donor Matching**: Find suitable donors quickly
- **Communication**: Contact donors and requesters

## 🔄 Future Enhancements

### Planned Features
- **SMS Integration**: Automated SMS notifications
- **Email System**: Email notifications for requests
- **Mobile App**: Native mobile application
- **API Endpoints**: RESTful API for external integrations
- **Analytics Dashboard**: Detailed statistics and reports
- **Geolocation**: Location-based donor matching

### Technical Improvements
- **Caching System**: Redis/Memcached integration
- **CDN Integration**: Faster asset delivery
- **API Rate Limiting**: Prevent abuse
- **Advanced Search**: Elasticsearch integration
- **Real-time Updates**: WebSocket notifications

## 🤝 Contributing

### Development Guidelines
1. Follow PSR-12 coding standards
2. Add proper error handling
3. Include input validation
4. Write meaningful commit messages
5. Test thoroughly before submitting

### Security Guidelines
1. Never commit sensitive data
2. Always validate user input
3. Use prepared statements
4. Implement proper authentication
5. Regular security audits

## 📞 Support

### Contact Information
- **Email**: abokor.gg97@gmail.com
- **Phone**: +252 633009299
- **Website**: http://sommarket.shop/bloodbank

### Emergency Contact
For critical emergencies, call: **+252 633009299**

## 📄 License

This project is developed for educational and community service purposes. All rights reserved.

## 🙏 Acknowledgments

- **Tailwind CSS**: For the beautiful UI framework
- **Font Awesome**: For the comprehensive icon library
- **PHP Community**: For the robust web development language
- **MySQL**: For the reliable database system

---

**BloodSave v3.0.0** - Connecting donors with those in need since 2025 
