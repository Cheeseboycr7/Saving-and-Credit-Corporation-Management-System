<?php
// get_member.php - Get single member data via AJAX
require_once 'config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (isset($_GET['id'])) {
    $member_id = sanitize($_GET['id']);
    $sql = "SELECT * FROM members WHERE member_id = '$member_id'";
    $result = mysqli_query($conn, $sql);

    if ($member = mysqli_fetch_assoc($result)) {
        echo json_encode([
            'success' => true,
            'member' => $member
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Member not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
}
