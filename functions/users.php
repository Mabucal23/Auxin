<?php
include_once(__DIR__ . '/../config/db.php');

function getUsers($mysqli) {
    $sql = "SELECT id, username, role, created_at FROM users WHERE is_active = 1";
    $result = $mysqli->query($sql);
    return $result->fetch_all(MYSQLI_ASSOC);
}
?>
