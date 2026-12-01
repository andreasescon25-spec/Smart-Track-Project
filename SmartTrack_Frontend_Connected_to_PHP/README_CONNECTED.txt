SMART TRACK - FRONTEND CONNECTED TO PHP BACKEND

IMPORTANT:
1. Copy this whole project folder into C:\xampp\htdocs\SmartTrack
2. Start Apache and MySQL from XAMPP.
3. Import database/smart_track.sql through phpMyAdmin.
4. Check backend/config.php for DB_HOST, DB_NAME, DB_USER, DB_PASS.
5. Open http://localhost/SmartTrack/index.html
6. Create an account using "Create a store account", then sign in.

FILES:
- Seven original HTML pages are retained and wired to backend APIs.
- assets/js/backend.js connects forms, lists, summaries, login and reports.
- assets/css/backend.css contains small status/notice styles.
- backend/ contains the PHP API files.
- database/smart_track.sql creates the MySQL schema.

NOTE:
- Keep your existing assets/css/style.css and assets/js/script.js in this folder.
  They are referenced by the original HTML and provide the existing visual design
  and navigation/modal styling.
- This integration connects the current functions supported by the included PHP
  endpoints. The LLD's full sales checkout and sale_items flow is not implemented
  in this backend package yet, so automatic stock deduction on a retail sale is
  not available yet.
- Reports summarize recorded cashflow transactions and outstanding credit; they
  do not yet calculate gross sales/COGS/profit from a sales ledger.
- Cashier management, notifications, and backup tabs remain display-only because
  the current PHP API/database does not include those workflows.
- Use HTTPS, CSRF protection, role permissions, rate limiting, and database backups
  before any public production deployment.
