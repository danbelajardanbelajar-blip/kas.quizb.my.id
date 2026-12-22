<?php
require __DIR__ . '/includes/app.php';
if (dikirim()) {
    $_SESSION = [];
    session_destroy();
    if (isset($_POST['daftar'])) {
        ke('login.php?daftar=1');
    }
}
ke('index.php');
