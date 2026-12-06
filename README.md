# Online Dormitory Management System (ODMS)
Debre Markos University, Burie Campus - Software Engineering + Web Programming project
Stack: HTML5, CSS3, JavaScript, PHP 8 (PDO), MySQL / MariaDB.

## Install (XAMPP on Windows)
1. Install XAMPP and start **Apache** and **MySQL** from the XAMPP control panel.
2. Copy the folder `odms` (this folder) into `C:\xampp\htdocs\`  ->  `C:\xampp\htdocs\odms`
3. Open http://localhost/phpmyadmin  ->  **Import**  ->  choose `database/odms.sql`  ->  Go.
   (this creates the database `odms_db` with tables and demo data)
4. If your folder name is not `odms`, or MySQL has a password, edit `config/config.php`.
5. Open http://localhost/odms

## Demo accounts
| Role          | Email                | Password     |
|---------------|----------------------|--------------|
| Administrator | admin@dmu.edu.et     | Admin@123    |
| Proctor       | proctor@dmu.edu.et   | Proctor@123  |
| Student       | student@dmu.edu.et   | Student@123  |

Change these passwords after the first login (Profile page).

## Folder structure
```
odms/
  index.php login.php register.php logout.php notices.php profile.php
  config/config.php           database settings, constants
  includes/                   db.php (PDO) auth.php (session, CSRF, roles) functions.php header.php footer.php
  student/                    dashboard, apply, allocation, maintenance, damages
  proctor/                    dashboard, applications (approve/reject), allocations (check-in/out), maintenance,
                              damages (record damage, verify receipts), document, receipt
  admin/                      dashboard, users, buildings (rooms + beds), notices, reports (+CSV)
  assets/css/style.css        responsive stylesheet
  assets/js/app.js            search, confirmations, password hints, mobile menu
  uploads/                    supporting documents (script execution disabled)
  database/odms.sql           schema + demo data
```

## Main features
* Student: register, apply for dormitory (with optional document), cancel pending application, view allocated room, send maintenance requests, see damage charges and pay them at the bank by uploading the receipt, read notices.
* Proctor: review applications, approve with automatic or manual bed selection (gender-matched), reject with reason, check-in / check-out students, handle maintenance requests, record damage charges, verify bank receipts (check-out and new applications are blocked while any charge is unpaid).
* Administrator: manage users (create proctors/admins, enable/disable, reset passwords), manage buildings, rooms and beds, post notices, occupancy, damage and status reports, CSV export.

## Module headers
Every PHP file starts with a header (Module, Role, Purpose, Input, Output, Uses) that matches the high-level and low-level design in the documentation.

## Security measures
Password hashing (`password_hash`), prepared statements (PDO), CSRF tokens on every POST form, session ID regeneration on login,
role-based access control on every page, output escaping (`htmlspecialchars`), upload type/size validation and a script-free uploads folder.
