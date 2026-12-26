<?php
session_start();
require_once 'DBconnect.php';
require_once 'auth.php';
require_student();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$student_id = $_SESSION['student_id'];
$message = '';
$message_type = '';

$profile_query = $conn->prepare(
    "SELECT s.student_id, s.bracu_mail, s.name, s.gender, s.phone, s.bio, s.trust_score, s.average_rating, s.password,
            CASE WHEN v.status = 'approved' THEN 1 ELSE 0 END AS is_verified_organizer
     FROM student s
     LEFT JOIN verified_organizer v ON v.student_id = s.student_id
     WHERE s.student_id = ?"
);
$profile_query->bind_param('s', $student_id);
$profile_query->execute();
$profile = $profile_query->get_result()->fetch_assoc();
$profile_query->close();

if (!$profile) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        if ($name === '' || $gender === '' || $phone === '') {
            $message = 'Name, gender, and phone are required.';
        } elseif (strlen($name) > 100 || strlen($phone) > 20 || strlen($bio) > 2000) {
            $message = 'One or more profile fields are too long.';
        } elseif (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
            $message = 'Please select a valid gender.';
        } else {
            $update = $conn->prepare('UPDATE student SET name = ?, gender = ?, phone = ?, bio = ? WHERE student_id = ?');
            $update->bind_param('sssss', $name, $gender, $phone, $bio, $student_id);
            $update->execute();
            $update->close();
            $_SESSION['name'] = $name;
            $message = 'Profile updated successfully.';
            $message_type = 'success';
        }
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($current_password === '' || $new_password === '' || $confirm_password === '') {
            $message = 'Please fill in all password fields.';
        } elseif (!password_verify($current_password, $profile['password'])) {
            $message = 'Your current password is incorrect.';
        } elseif (strlen($new_password) < 6) {
            $message = 'New password must be at least 6 characters.';
        } elseif ($new_password !== $confirm_password) {
            $message = 'New passwords do not match.';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_password = $conn->prepare('UPDATE student SET password = ? WHERE student_id = ?');
            $update_password->bind_param('ss', $hashed_password, $student_id);
            $update_password->execute();
            $update_password->close();
            $message = 'Password changed successfully.';
            $message_type = 'success';
        }
    }

    if ($message_type !== 'success') {
        $message_type = 'error';
    }

    $profile_query = $conn->prepare(
        "SELECT s.student_id, s.bracu_mail, s.name, s.gender, s.phone, s.bio, s.trust_score, s.average_rating, s.password,
                CASE WHEN v.status = 'approved' THEN 1 ELSE 0 END AS is_verified_organizer
         FROM student s LEFT JOIN verified_organizer v ON v.student_id = s.student_id WHERE s.student_id = ?"
    );
    $profile_query->bind_param('s', $student_id);
    $profile_query->execute();
    $profile = $profile_query->get_result()->fetch_assoc();
    $profile_query->close();
}

$active_page = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | TripMate</title>
    <link rel="stylesheet" href="css/style.css?v=12">
</head>
<body class="trip-page">
    <?php require 'nav.php'; ?>
    <main class="trip-main profile-main">
        <section class="trip-card profile-card">
            <header class="trip-header"><p class="eyebrow">STUDENT PROFILE</p><h1><?= htmlspecialchars($profile['name']) ?></h1><p>Manage your TripMate details and account security.</p></header>
            <?php if ($message): ?><div class="message <?= $message_type ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>

            <section class="profile-summary">
                <div class="profile-readonly"><strong>Student ID</strong><span><?= htmlspecialchars($profile['student_id']) ?></span></div>
                <div class="profile-readonly"><strong>BRACU email</strong><span><?= htmlspecialchars($profile['bracu_mail']) ?></span></div>
                <div class="profile-readonly"><strong>Trust score</strong><span><?= number_format((float) $profile['trust_score'], 2) ?></span></div>
                <div class="profile-readonly"><strong>Average rating</strong><span><?= number_format((float) $profile['average_rating'], 2) ?></span></div>
                <div class="profile-readonly"><strong>Organizer status</strong><span><?= $profile['is_verified_organizer'] ? 'Verified organizer' : 'Not verified' ?></span></div>
            </section>

            <form method="post" class="profile-form">
                <input type="hidden" name="action" value="update_profile">
                <h2>Edit profile</h2>
                <div class="trip-form-row"><div class="trip-form-group"><label for="name">Name *</label><input id="name" name="name" maxlength="100" required value="<?= htmlspecialchars($profile['name']) ?>"></div><div class="trip-form-group"><label for="gender">Gender *</label><select id="gender" name="gender" required><?php foreach (['Male', 'Female', 'Other'] as $option): ?><option value="<?= $option ?>" <?= $profile['gender'] === $option ? 'selected' : '' ?>><?= $option ?></option><?php endforeach; ?></select></div></div>
                <div class="trip-form-group"><label for="phone">Phone *</label><input id="phone" name="phone" maxlength="20" required value="<?= htmlspecialchars($profile['phone']) ?>"></div>
                <div class="trip-form-group"><label for="bio">Bio</label><textarea id="bio" name="bio" maxlength="2000" rows="5" placeholder="Tell other travelers a little about yourself."><?= htmlspecialchars($profile['bio'] ?? '') ?></textarea></div>
                <button class="create-trip-button" type="submit">Save profile</button>
            </form>

            <form method="post" class="profile-password-form">
                <input type="hidden" name="action" value="change_password">
                <h2>Change password</h2>
                <div class="trip-form-group"><label for="current_password">Current password *</label><input id="current_password" name="current_password" type="password" required></div>
                <div class="trip-form-row"><div class="trip-form-group"><label for="new_password">New password *</label><input id="new_password" name="new_password" type="password" minlength="6" required></div><div class="trip-form-group"><label for="confirm_password">Confirm new password *</label><input id="confirm_password" name="confirm_password" type="password" minlength="6" required></div></div>
                <button class="create-trip-button" type="submit">Change password</button>
            </form>
        </section>
    </main>
</body>
</html>
