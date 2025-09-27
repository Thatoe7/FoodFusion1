# FoodFusion Database Setup Guide

## Quick Setup

1. **Open your web browser** and navigate to your FoodFusion project
2. **Visit the setup guide**: `http://your-domain/database_setup_guide.html`
3. **Follow the step-by-step instructions** to set up your database
4. **Run the database setup**: `http://your-domain/setup_database.php`

## Manual Setup Steps

### 1. Check Database Configuration
Edit `includes/db_connect.php` and verify these settings match your MySQL server:
```php
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', 'Thatoe');
define('DB_NAME', 'FoodFusion');
```

### 2. Test Database Connection
Visit: `http://your-domain/test_connection.php`

### 3. Run Database Setup
Visit: `http://your-domain/setup_database.php`

### 4. Verify Setup
Visit: `http://your-domain/db_status.php`

## Troubleshooting

### Common Issues:

**"Database connection failed"**
- Check if MySQL server is running
- Verify database credentials
- Ensure user has proper permissions

**"Database doesn't exist"**
- The setup script will create it automatically
- Make sure your MySQL user has CREATE DATABASE privileges

**"Tables not found"**
- Run the database setup script
- Check if `db/database2.sql` file exists

**"No sample data"**
- Re-run the setup script
- Check database permissions

## Test Credentials

After setup, you can test with:
- **Email**: test@foodfusion.com
- **Password**: password123

## Files Created

- `setup_database.php` - Automated database setup
- `test_connection.php` - Database connection test
- `db_status.php` - Database status checker
- `database_setup_guide.html` - Complete setup guide

## Support

If you encounter issues:
1. Check the database status page
2. Review the setup guide
3. Verify your MySQL server is running
4. Check file permissions

The website will show a setup notification if the database isn't properly configured.