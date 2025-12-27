# Rental Management System

A comprehensive web-based rental management system with user authentication, POS-style transactions, automated receipts, and centralized monitoring.

## Features

- 🔐 **User Authentication** - Secure login/signup with role-based access (Admin, Staff, Customer)
- 💳 **POS Transaction Module** - Intuitive point-of-sale interface with shopping cart
- 🧾 **Automated Receipts** - Professional receipt generation with print functionality
- 📊 **Centralized Monitoring** - Real-time dashboard with statistics and analytics
- 🎨 **Modern UI** - Dark mode with glassmorphism effects and smooth animations

## Tech Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **API**: RESTful API architecture

## Installation

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx) or PHP built-in server

### Setup Instructions

1. **Clone or download the project**
   ```bash
   cd Documents/Rental_Management_System
   ```

2. **Create the database**
   - Open phpMyAdmin or MySQL command line
   - Import the database schema:
   ```bash
   mysql -u root -p < database/schema.sql
   ```

3. **Configure database connection**
   - Edit `api/config.php` if needed
   - Default settings:
     - Host: localhost
     - Database: rental_management_system
     - User: root
     - Password: (empty)

4. **Start the development server**
   ```bash
   php -S localhost:8000 -t public
   ```

5. **Access the application**
   - Open browser and navigate to: `http://localhost:8000`

## Default Accounts

The system comes with pre-configured test accounts:

| Role     | Username  | Email                | Password   |
|----------|-----------|----------------------|------------|
| Admin    | admin     | admin@rental.com     | admin123   |
| Staff    | staff1    | staff@rental.com     | admin123   |
| Customer | customer1 | customer@rental.com  | admin123   |

## Project Structure

Rental_Management_System/
├── database/
│   └── schema.sql          # Database schema
├── public/
│   ├── api/                # API Endpoints (Moved)
│   │   ├── config.php      # Database configuration
│   │   ├── auth.php        # Authentication API
│   │   ├── items.php       # Rental items API
│   │   ├── transactions.php # Transactions API
│   │   ├── receipts.php    # Receipts API
│   │   └── dashboard.php   # Dashboard API
│   ├── css/
│   │   └── styles.css      # Main stylesheet
│   ├── js/
│   │   ├── app.js          # Core utilities
│   │   ├── dashboard.js    # Dashboard logic
│   │   └── pos.js          # POS logic
│   ├── index.php           # Entry point
│   ├── login.php           # Login page
│   ├── signup.php          # Signup page
│   ├── dashboard.html      # Dashboard
│   ├── pos.html            # POS interface
│   └── receipt.html        # Receipt display
└── README.md
```

## Usage

### For Customers
1. Sign up for an account
2. Browse available rental items
3. View transaction history

### For Staff/Admin
1. Login with staff/admin credentials
2. Access POS module to create transactions
3. Select items, customer, and rental period
4. Process payment and generate receipt
5. Monitor business performance via dashboard

## API Endpoints

### Authentication
- `POST /api/auth.php?action=signup` - Register new user
- `POST /api/auth.php?action=login` - User login
- `POST /api/auth.php?action=logout` - User logout
- `GET /api/auth.php?action=verify` - Verify session

### Items
- `GET /api/items.php` - Get all items
- `GET /api/items.php?id={id}` - Get specific item
- `POST /api/items.php` - Create item (admin only)
- `PUT /api/items.php` - Update item (admin only)

### Transactions
- `GET /api/transactions.php` - Get all transactions
- `GET /api/transactions.php?id={id}` - Get specific transaction
- `POST /api/transactions.php` - Create transaction
- `PUT /api/transactions.php` - Update transaction

### Receipts
- `POST /api/receipts.php` - Generate receipt
- `GET /api/receipts.php?id={id}` - Get receipt
- `GET /api/receipts.php?transaction={id}` - Get receipt by transaction

### Dashboard
- `GET /api/dashboard.php?action=stats` - Get statistics
- `GET /api/dashboard.php?action=recent` - Get recent transactions
- `GET /api/dashboard.php?action=revenue` - Get revenue data

## Security Features

- Password hashing using PHP's `password_hash()`
- Prepared statements to prevent SQL injection
- Session-based authentication
- Role-based access control
- CORS headers for API security

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)

## License

This project is created for educational purposes.

## Support

For issues or questions, please contact the development team.
