# FertilizerPro - Fertilizer Management & Tracking System

## Overview
A web-based management system for a fertilizer company using CSV files as a database. Supports three user roles (Admin/MD, Employee, Dispatcher) with live employee GPS tracking, order management, dealer inquiry, and an animated public landing page. Uses only Bags as the quantity unit (no Metric Tons).

## Project Architecture

### Stack
- **Backend**: PHP 8.2 (built-in server)
- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Database**: CSV files (no SQL database)
- **Maps**: Leaflet.js with OpenStreetMap (free, no API key needed)

### Folder Structure
```
/
├── index.php              # Public landing page (animated, with dealer inquiry form)
├── login.php              # Login page
├── logout.php             # Logout handler
├── admin/                 # Admin/MD pages
│   ├── dashboard.php      # Admin dashboard with stats
│   ├── orders.php         # Order management & approval (multi-item)
│   ├── tracking.php       # Live employee tracking map + travel history
│   ├── inquiries.php      # Dealer inquiry management
│   ├── inventory.php      # Inventory management (Bags only, price per bag)
│   ├── bags.php           # Bags (packing material) inward/stock management (admin + dispatcher)
│   ├── manufacturing.php  # Manufacturing/Production module (admin + dispatcher)
│   ├── settings.php       # UltraMsg API + WhatsApp Group settings
│   ├── users.php          # User management (add/block/unblock/delete)
│   ├── reports.php        # Advanced reports with filters & analytics
│   ├── dealers.php        # Dealer management (add/edit/delete)
│   └── dealer_requests.php # Approve/reject employee dealer requests
├── employee/              # Employee pages
│   ├── dashboard.php      # Employee dashboard with duty toggle
│   ├── new_order.php      # Multi-item order form + dealer request modal
│   ├── my_orders.php      # View my orders with items & freight cost
│   └── dealer_request.php # View my dealer request history
├── dispatcher/            # Dispatcher pages
│   ├── dashboard.php      # Dispatcher dashboard
│   └── orders.php         # Dispatch with bhada, WhatsApp to driver, print receipt
├── api/                   # API endpoints
│   ├── orders.php         # Order approve/reject API
│   ├── locations.php      # Location tracking API + history logging
│   └── inquiries.php      # Inquiry status update API
├── includes/              # Shared PHP includes
│   ├── config.php         # Configuration & session management
│   ├── csv_handler.php    # CSV read/write/update/delete utilities
│   ├── notifications.php  # WhatsApp notifications (individual + group)
│   ├── header.php         # HTML header with navigation (sidebar)
│   └── footer.php         # HTML footer with scripts
├── assets/
│   ├── css/style.css      # Custom styles
│   └── js/location.js     # Geolocation tracking script
├── data/                  # CSV data files (the "database")
│   ├── users.csv
│   ├── orders.csv         # Order header (no fertilizer details)
│   ├── order_items.csv    # Order line items (fertilizer + qty bags)
│   ├── locations.csv      # Current employee locations
│   ├── location_history.csv # Historical location log
│   ├── inquiries.csv
│   ├── inventory.csv      # Bags + price per bag (no MT)
│   ├── dealers.csv
│   ├── dealer_requests.csv # Employee dealer requests
│   ├── bags_stock.csv     # Bags packing material current stock & threshold
│   ├── bags_inward.csv    # Bags inward history entries
│   ├── settings.csv       # App settings (WhatsApp API + groups)
│   └── .htaccess          # Prevents direct web access to data
└── replit.md
```

### CSV Schemas
- **users.csv**: user_id, username, password_hash, role, name, mobile, status
- **orders.csv**: order_id, employee_id, employee_name, dealer_id, dealer_name, dealer_location, status, created_at, approved_at, dispatched_at, driver_name, driver_mobile, vehicle_no, route, freight_cost, notes
- **order_items.csv**: item_id, order_id, fertilizer_id, fertilizer_name, quantity_bags
- **locations.csv**: employee_id, employee_name, latitude, longitude, timestamp, duty_status
- **location_history.csv**: id, employee_id, employee_name, latitude, longitude, timestamp
- **inquiries.csv**: inquiry_id, company_name, contact_person, mobile, email, address, city, state, timestamp, status
- **inventory.csv**: fertilizer_id, fertilizer_name, stock_bags, price_per_bag, last_updated
- **dealers.csv**: dealer_id, dealer_name, location, city, state, contact_person, mobile, added_by, status
- **dealer_requests.csv**: request_id, employee_id, employee_name, dealer_name, location, city, state, contact_person, mobile, status, created_at, approved_at
- **bags_stock.csv**: id, current_stock, low_stock_threshold, last_updated
- **bags_inward.csv**: entry_id, quantity, supplier, date, notes, added_by, created_at
- **production.csv**: production_id, fertilizer_id, fertilizer_name, quantity_bags, production_date, batch_no, notes, added_by, created_at
- **settings.csv**: setting_key, setting_value (UltraMsg config + WhatsApp group IDs)

### Login Credentials
- **Admin/MD**: username=admin, password=admin123
- **Employees**: username=emp1 through emp10, password=emp123
- **Dispatcher**: username=dispatch1, password=disp123

### Key Features
1. **Role-based access**: Admin, Employee, Dispatcher with session-based auth
2. **Multi-item orders**: Each order can contain multiple fertilizers with quantities (in Bags)
3. **Order workflow**: Pending → Approved (by MD) → Dispatched (by Dispatcher)
4. **Dealer request workflow**: Employee requests → Admin approves → Dealer added to list
5. **Dispatcher features**: Freight cost (bhada), WhatsApp to driver, print receipt
6. **Live tracking**: Browser Geolocation + location history with distance calculation
7. **Map view**: Leaflet.js/OpenStreetMap for employee location markers
8. **WhatsApp groups**: Separate group notifications for Orders, Inquiries, Dispatched
9. **Advanced reports**: Date filters, employee-wise sales, dealer-wise purchases, fertilizer-wise, monthly trends
10. **Inventory management**: Bags only, price per bag
11. **Animated landing page**: Floating circles, waves, glowing effects, counter animation, fade-in scroll
12. **Dealer inquiry**: Public form saves leads to CSV with group notification
13. **Bags (Packing) Management**: Inward tracking with date/supplier, auto-deduction on dispatch, low stock WhatsApp alert to Admin/MD
14. **Manufacturing/Production Module**: Add production entries that auto-update inventory stock, accessible by Admin and Dispatcher
15. **Employee stock restriction**: Employees cannot see available stock; out-of-stock items hidden from order form

## Recent Changes
- 2026-02-15: Added Bags (Packing Material) management with inward tracking, auto-deduction on dispatch, low stock WhatsApp alerts
- 2026-02-15: Major feature update - multi-item orders, dealer requests, bhada, WhatsApp groups, advanced reports, tracking history, animated landing page
- 2026-02-15: Removed all Metric Tons references - system uses only Bags
- 2026-02-15: Initial project creation with all MVP features

## User Preferences
- Simple PHP backend (no frameworks)
- CSV files for data storage (no SQL database)
- Bootstrap for responsive UI
- Mobile and desktop compatible
- Only Bags as quantity unit (no Metric Tons)
