# FoodFusion Setup Guide

## 🚀 Quick Setup

### 1. Database Setup
Run the database setup script to create the database and insert sample data:

```bash
cd db/
php setup_database.php
```

This will:
- Create the `FoodFusion` database
- Run the normalized schema from `database2.sql`
- Insert sample data for testing

### 2. Configuration
Make sure your database credentials in `includes/db_connect.php` match your setup:
- Host: localhost
- Username: root  
- Password: Thatoe
- Database: FoodFusion

### 3. Start the Server
```bash
php -S localhost:8000
```

Visit: http://localhost:8000

## 🎨 Theme Features

### Dark/Light Mode Toggle
- Click the sun/moon icon in the navigation
- Theme preference is saved in localStorage
- Automatically detects system theme preference

### Responsive Design
- Mobile-first approach
- Hamburger menu on mobile devices
- Adaptive layouts for all screen sizes

### Jevelin-Inspired Design
- Clean typography with Poppins & Inter fonts
- Modern gradient color schemes
- Smooth animations and transitions
- Professional card layouts
- Elegant spacing system

## 🔐 Test Accounts

### Admin Account
- Email: admin@foodfusion.com
- Password: admin123

### Regular Users
- Email: john@example.com / Password: password123
- Email: maria@example.com / Password: password123
- Email: tony@example.com / Password: password123
- Email: sarah@example.com / Password: password123

## 🗄️ Database Features

### Normalized Schema
- Proper foreign key relationships
- Lookup tables for cuisines and dietary types
- Recipe ratings and favorites system
- User activity tracking
- Event management system

### Sample Data Includes
- 5 test users
- 6 featured recipes with ratings
- 3 upcoming events
- 4 community posts with comments
- Recipe ratings and favorites

## 🎯 Key Features

### Theme System
- Universal header/footer system
- Consistent styling across all pages
- CSS custom properties for theming
- Smooth theme transitions

### Database Integration
- Works seamlessly with database2.sql
- Proper error handling
- Optimized queries using views
- Sample data for testing

### UI/UX Enhancements
- Recipe cards with ratings display
- Enhanced event cards with availability
- Interactive community posts
- Professional navigation system
- Mobile-responsive design

## 📁 File Structure

```
/workspace/
├── assets/
│   ├── css/
│   │   ├── theme.css      # Main theme system
│   │   ├── header.css     # Navigation styles
│   │   └── index.css      # Home page styles
│   └── js/
│       └── theme.js       # Theme management
├── includes/
│   ├── head.php          # Universal head section
│   ├── header.php        # Navigation component
│   ├── footer.php        # Universal footer
│   ├── session.php       # Session management
│   └── db_connect.php    # Database connection
├── db/
│   ├── database2.sql     # Normalized schema
│   ├── setup_database.php # Database setup script
│   └── sample_data.php   # Sample data insertion
└── [page files]          # All PHP pages
```

## 🛠️ Troubleshooting

### Database Connection Issues
1. Check MySQL is running
2. Verify credentials in `includes/db_connect.php`
3. Run `php db/setup_database.php` to recreate database

### Theme Not Loading
1. Clear browser cache
2. Check CSS files are accessible
3. Verify file paths are correct

### JavaScript Errors
1. Check browser console for errors
2. Ensure theme.js is loading properly
3. Verify Font Awesome CDN is accessible

## 🎨 Customization

### Colors
Edit CSS custom properties in `assets/css/theme.css`:
- `--accent-primary`: Main brand color
- `--accent-secondary`: Secondary brand color
- `--gradient-primary`: Main gradient

### Typography
Modify font variables in theme.css:
- `--font-primary`: Body font (Inter)
- `--font-heading`: Heading font (Poppins)

### Spacing
Adjust spacing scale in theme.css:
- `--spacing-xs` through `--spacing-3xl`

Your FoodFusion website is now ready with a beautiful Jevelin-inspired theme and full dark/light mode support! 🎉