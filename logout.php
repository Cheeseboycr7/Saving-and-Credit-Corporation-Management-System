<?php
// logout.php - Logout script
require_once 'config.php';

// Destroy all session variables
session_destroy();

// Redirect to login page
redirect('index.php');
