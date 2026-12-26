<?php
session_start();
require_once 'DBconnect.php';
require_once 'auth.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id'] ?? '');
    $decision = $_POST['decision'] ?? '';

    if (in_array($decision, ['approved', 'rejected'], true)) {
        $statement = $conn->prepare('UPDATE verified_organizer SET status = ?, approve_date = NOW() WHERE student_id = ?');
        $statement->bind_param('ss', $decision, $student_id);
        $statement->execute();
        $statement->close();
    }

    header('Location: admin_dashboard.php');
    exit();
}

$requests = $conn->query(
    "SELECT s.student_id, s.name, s.bracu_mail, s.phone, v.status
     FROM verified_organizer v
     JOIN student s ON s.student_id = v.student_id
     WHERE v.status = 'pending'
     ORDER BY s.created_at ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | TripMate</title>
    <link rel="stylesheet" href="css/style.css?v=9">
</head>
<body class="trip-page">
    <nav class="navbar">
        <a class="nav-logo" href="admin_dashboard.php">Trip<span>Mate</span> Admin</a>
        <div class="nav-right"><span class="nav-user">Hi, <?= htmlspecialchars($_SESSION['admin_name']) ?></span><a class="logout-link" href="logout.php">Logout</a></div>
    </nav>
    <main class="my-trips-main">
        <header class="my-trips-header"><div><p class="eyebrow">ADMINISTRATION</p><h1>Organizer requests</h1><p>Approve students before they can create a trip.</p></div></header>
        <?php if ($requests->num_rows === 0): ?>
            <div class="no-trips"><h2>No pending requests</h2><p>New student registrations will appear here.</p></div>
        <?php else: ?>
            <section class="admin-list">
                <?php while ($student = $requests->fetch_assoc()): ?>
                    <article class="admin-request">
                        <div><h2><?= htmlspecialchars($student['name']) ?></h2><p><?= htmlspecialchars($student['student_id']) ?> · <?= htmlspecialchars($student['bracu_mail']) ?></p></div>
                        <form method="post"><input type="hidden" name="student_id" value="<?= htmlspecialchars($student['student_id']) ?>"><button name="decision" value="approved" class="approve-button">Approve</button><button name="decision" value="rejected" class="reject-button">Reject</button></form>
                    </article>
                <?php endwhile; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
