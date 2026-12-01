SMART TRACK PHP BACKEND - SETUP

REQUIREMENTS
- XAMPP (Apache + MySQL)
- PHP 8.1 or newer
- MySQL / MariaDB
- PDO MySQL extension enabled

1. COPY FILES
Copy the backend folder into your Smart Track project folder.
Keep the database folder beside backend:
SmartTrack/
  backend/
  database/
  assets/
  cashflow.html, credit.html, dashboard.html, etc.

2. CREATE DATABASE
- Start Apache and MySQL in XAMPP.
- Open http://localhost/phpmyadmin
- Choose Import.
- Import database/smart_track.sql.

3. CHECK DATABASE SETTINGS
Open backend/config.php.
Default XAMPP settings are:
DB_HOST = localhost
DB_NAME = smart_track
DB_USER = root
DB_PASS = ''
Change DB_PASS if your MySQL root account has a password.

4. CREATE THE FIRST STORE ACCOUNT
Open this URL in your browser:
http://localhost/SmartTrack/backend/index.php?action=register

The registration endpoint expects a POST JSON request, so use the browser console or an API client:
fetch('/SmartTrack/backend/index.php?action=register', {
  method: 'POST',
  headers: {'Content-Type':'application/json'},
  body: JSON.stringify({
    full_name: 'Store Assistant',
    username: 'admin',
    password: 'ChangeMe123!',
    store_name: 'Santos Mini Mart',
    location: 'Quezon City'
  })
}).then(r => r.json()).then(console.log);

5. API ENDPOINTS
Authentication:
POST backend/index.php?action=register
POST backend/index.php?action=login
GET  backend/index.php?action=me
POST backend/index.php?action=logout

Cashflow:
GET  backend/cashflow.php?action=list
GET  backend/cashflow.php?action=summary
POST backend/cashflow.php?action=create
JSON: {"type":"income","amount":540,"category":"Retail sale","payment_method":"Cash","description":"Sample sale"}
(type must be income or expense)

Credit:
GET  backend/credit.php?action=list
POST backend/credit.php?action=create
JSON: {"customer_name":"Juan Dela Cruz","contact_number":"09171234567","amount_due":500,"due_date":"2026-12-15"}
POST backend/credit.php?action=pay
JSON: {"credit_id":1,"amount":100,"payment_method":"Cash"}

Dashboard:
GET backend/dashboard.php

Inventory:
GET  backend/inventory.php?action=list
POST backend/inventory.php?action=create
JSON: {"name":"Rice 1kg","category":"Grocery","sku":"GRC-RICE-001","cost_price":45,"selling_price":52,"stock_quantity":20,"reorder_level":5}
POST backend/inventory.php?action=update
JSON: {"id":1,"name":"Rice 1kg","category":"Grocery","sku":"GRC-RICE-001","cost_price":45,"selling_price":52,"stock_quantity":20,"reorder_level":5}
POST backend/inventory.php?action=delete
JSON: {"id":1}

Reports:
GET backend/report.php?from=2026-12-01&to=2026-12-31

Settings:
GET  backend/settings.php?action=get
POST backend/settings.php?action=update
JSON: {"name":"Santos Mini Mart","location":"Quezon City","currency":"PHP","receipt_header":"Thank you!"}

IMPORTANT
- Open the project through http://localhost/SmartTrack/ rather than opening HTML files directly.
- The PHP endpoints return JSON. Your existing HTML demo forms do not yet submit to these endpoints.
  Their JavaScript must be connected with fetch() and the forms need named fields / data attributes.
- This starter backend follows the HLD's stores, products, cash_accounts, transactions, and store_credits
  concepts, and the LLD's store assistant, inventory, and debt/payment workflows. It is not yet a full
  sales checkout module: sale creation and automatic stock deduction need a dedicated sales endpoint.
- For a public deployment, add CSRF protection, role-based authorization, HTTPS, rate limiting,
  backups, and stricter validation before launch.
