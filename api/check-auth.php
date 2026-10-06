<?php

require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    sendResponse(true, [
        'authenticated' => true,
        'user' => [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email']
        ]
    ]);
} else {
    sendResponse(true, ['authenticated' => false]);
}
