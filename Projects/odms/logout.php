<?php
/**
 * Module  : Logout
 * Role    : Any user
 * Purpose : End the session
 * Input   : none
 * Output  : redirect to the login page
 * Uses    : includes/auth.php
 */
require_once __DIR__ . '/includes/auth.php';
logout_user();
session_start();
flash('success', 'You have been logged out.');
redirect('login.php');
