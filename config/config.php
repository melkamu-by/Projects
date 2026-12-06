<?php
/**
 * Module  : Configuration
 * Role    : System
 * Purpose : Database settings, base URL, upload limits, time zone
 * Input   : none
 * Output  : constants
 * Uses    : none
 */
define('APP_NAME', 'Online Dormitory Management System');
define('APP_SUB',  'Debre Markos University, Burie Campus');

// Database (XAMPP defaults)
/*define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_NAME', 'odms_db');
define('DB_USER', 'root');
define('DB_PASS', '');
*/

define('DB_HOST', 'sql310.infinityfree.com');
define('DB_PORT', '3306');
define('DB_NAME', 'if0_43606310_odms');
define('DB_USER', 'if0_43606310');
define('DB_PASS', 'csmkb214325w');

// URL path of the project folder (http://localhost/odms  ->  '/odms')


define('BASE_URL', '/odms');
//define('BASE_URL', 'https://odms-portal.wuaze.com');

// File uploads (supporting documents)
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);   // 2 MB

date_default_timezone_set('Africa/Addis_Ababa');
