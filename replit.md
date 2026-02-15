# FertilizerPro - Fertilizer Management & Tracking System

## Overview
A web-based management system for a fertilizer company using CSV files as a database. Supports three user roles (Admin/MD, Employee, Dispatcher) with live employee tracking, order management, and a public dealer inquiry page.

## Project Architecture

### Stack
- **Backend**: PHP 8.2 (built-in server)
- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Database**: CSV files (no SQL database)
- **Maps**: Leaflet.js with OpenStreetMap (free, no API key needed)

### Folder Structure
```
/
├── index.php              # Public landing page
├── login.php              # Login page
├── logout.php             # Logout handler
├── admin/                 # Admin/MD pages
│   ├── dashboard.php      # Admin dashboard with stats
│   ├── orders.php         # Order management & approval
│   ├── tracking.php       # Live employee tracking map
│   ├── inquiries.php      # Dealer inquiry management
│   └── inventory.php      # Inventory management
├── employee/              # Employee pages
│   ├── dashboard.php      # Employee dashboard with duty toggle
│   ├── new_order.php      # Place new order form
│   └── my_orders.php      # View my orders
├── dispatcher/            # Dispatcher pages
│   ├── dashboard.php      # Dispatcher dashboard
│   └── orders.php         # Order dispatch with driver/vehicle details
├── api/                   # API endpoints
│   ├── orders.php         # Order approve/reject API
│   ├── locations.php      # Location tracking API (GET/POST)
│   └── inquiries.php      # Inquiry status update API
├── includes/              # Shared PHP includes
│   ├── config.php         # Configuration & session management
│   ├── csv_handler.php    # CSV read/write/update utilities
│   ├── header.php         # HTML header with navigation
│   └── footer.php         # HTML footer with scripts
├── assets/
│   ├── css/style.css      # Custom styles
│   └── js/location.js     # Geolocation tracking script
├── data/                  # CSV data files (the "database")
│   ├── users.csv
│   ├── orders.csv
│   ├── locations.csv
│   ├── inquiries.csv
│   ├── inventory.csv
│   ├── dealers.csv
│   └── .htaccess          # Prevents direct web access to data
└── replit.md
```

### CSV Schemas
- **users.csv**: user_id, username, password_hash, role, name, mobile, status
- **orders.csv**: order_id, employee_id, employee_name, dealer_name, dealer_location, fertilizer_type, quantity_mt, quantity_bags, unit, status, created_at, approved_at, dispatched_at, driver_name, driver_mobile, vehicle_no, route, notes
- **locations.csv**: employee_id, employee_name, latitude, longitude, timestamp, duty_status
- **inquiries.csv**: inquiry_id, company_name, contact_person, mobile, email, address, city, state, timestamp, status
- **inventory.csv**: fertilizer_id, fertilizer_name, stock_mt, stock_bags, price_per_mt, last_updated
- **dealers.csv**: dealer_id, dealer_name, location, contact_person, mobile, status

### Login Credentials
- **Admin/MD**: username=admin, password=admin123
- **Employees**: username=emp1 through emp10, password=emp123
- **Dispatcher**: username=dispatch1, password=disp123

### Key Features
1. **Role-based access**: Admin, Employee, Dispatcher with session-based auth
2. **Live tracking**: Browser Geolocation API sends coordinates every 2 minutes
3. **Order workflow**: Pending → Approved (by MD) → Dispatched (by Dispatcher)
4. **Map view**: Leaflet.js/OpenStreetMap for employee location markers
5. **Dealer inquiry**: Public form saves leads to CSV
6. **Inventory management**: Track 6 fertilizer types (MT/Bags)

## Recent Changes
- 2026-02-15: Initial project creation with all MVP features

## User Preferences
- Simple PHP backend (no frameworks)
- CSV files for data storage (no SQL database)
- Bootstrap for responsive UI
- Mobile and desktop compatible
