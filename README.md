# Campus Kart — Student Marketplace
### College Project | PHP + MySQL + HTML/CSS

---

## 📁 Project Structure

```
campuskart/
├── index.php          ← Homepage / Browse listings
├── listing.php        ← Single product page
├── post.php           ← Post / Edit a listing
├── dashboard.php      ← Seller's personal dashboard
├── register.php       ← Student registration
├── login.php          ← Login page
├── logout.php         ← Logout
├── admin.php          ← Admin panel
├── config.php         ← DB config + helpers (EDIT THIS)
├── database.sql       ← Run this in phpMyAdmin/MySQL
│
├── css/
│   └── style.css      ← All styles (dark theme)
│
├── php/
│   ├── header.php     ← Shared navbar
│   └── footer.php     ← Shared footer
│
└── uploads/           ← Product images (auto-created, needs write permission)
```

---

## ⚙️ Setup Instructions

### 1. Import the Database
- Open **phpMyAdmin** (or MySQL CLI)
- Create a new database called `campus_kart`
- Import `database.sql`

### 2. Configure the App
Open `config.php` and update:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'campus_kart');
define('DB_USER', 'root');       // your MySQL username
define('DB_PASS', '');           // your MySQL password
define('BASE_URL', 'http://localhost/campuskart/');
```

### 3. Set Up Uploads Folder
Make sure the `uploads/` folder exists and is writable:
```bash
chmod 755 uploads/
```
On Windows (XAMPP) this is usually automatic.

### 4. Run the Project
- Place the `campuskart/` folder in `htdocs/` (XAMPP) or `www/` (WAMP)
- Visit: `http://localhost/campuskart/`

---

## 🔑 Default Admin Login
| Field    | Value                    |
|----------|--------------------------|
| Email    | admin@campuskart.com    |
| Password | password                 |

> ⚠️ Change the admin password after first login via phpMyAdmin.

---

## ✨ Features
- Student registration & login
- Post listings with title, price, description, category, photo
- Seller's phone/email/WhatsApp shown to logged-in buyers
- Search by keyword, filter by category & price range
- Sort by newest / oldest / price
- Seller dashboard — edit, delete, mark as sold
- Guest can browse but not see contact info
- Admin panel — manage users, listings, and reports
- CSRF protection on all forms
- Passwords stored as bcrypt hashes

## ❌ Not Included (by design)
- Online payment — buyers contact sellers directly
- Delivery tracking
- In-app chat / messaging
