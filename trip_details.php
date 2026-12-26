<?php
session_start();
require_once 'DBconnect.php';
require_once 'auth.php';

require_student();

$trip_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$trip_id) {
    header('Location: browse_trips.php');
    exit();
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_SESSION['student_id'];
    $action = $_POST['action'] ?? 'join';

    $trip_query = $conn->prepare('SELECT organizer_id, max_members, trip_status FROM trip WHERE trip_id = ?');
    $trip_query->bind_param('i', $trip_id);
    $trip_query->execute();
    $trip_for_join = $trip_query->get_result()->fetch_assoc();
    $trip_query->close();

    if (!$trip_for_join || $trip_for_join['trip_status'] !== 'open') {
        $message = 'This trip is not open for joining.';
    } elseif ($trip_for_join['organizer_id'] === $student_id) {
        $message = 'You are already the organizer of this trip.';
    } else {
        $count_query = $conn->prepare("SELECT COUNT(*) AS members FROM trip_member WHERE trip_id = ? AND status = 'joined'");
        $count_query->bind_param('i', $trip_id);
        $count_query->execute();
        $member_count = (int) $count_query->get_result()->fetch_assoc()['members'];
        $count_query->close();

        if ($member_count >= (int) $trip_for_join['max_members']) {
            $message = 'This trip is already full.';
        } else {
            $join_query = $conn->prepare(
                "INSERT INTO trip_member (trip_id, student_id, status) VALUES (?, ?, 'joined')"
            );
            $join_query->bind_param('is', $trip_id, $student_id);
            try {
                $joined = $join_query->execute();
                $join_error = $join_query->errno;
            } catch (mysqli_sql_exception $exception) {
                $joined = false;
                $join_error = $exception->getCode();
            }

            if ($joined) {
                $message = 'You joined this trip.';
                $message_type = 'success';
            } elseif ($join_error === 1062) {
                $rejoin_query = $conn->prepare(
                    "UPDATE trip_member SET status = 'joined' WHERE trip_id = ? AND student_id = ? AND status = 'cancelled'"
                );
                $rejoin_query->bind_param('is', $trip_id, $student_id);
                $rejoin_query->execute();

                if ($rejoin_query->affected_rows === 1) {
                    $message = 'You joined this trip again.';
                    $message_type = 'success';
                } else {
                    $message = 'You have already joined this trip.';
                }

                $rejoin_query->close();
            } else {
                $message = 'Unable to join the trip. Please try again.';
            }
            $join_query->close();
        }
    }

        if ($message_type !== 'success') {
            $message_type = 'error';
        }
}

$query = $conn->prepare(
    "SELECT t.*, s.name AS organizer_name,
        tr.transporation_id AS transportation_id, tr.company_name, tr.departure_time, tr.arrival_time,
        tr.transportation_type AS configured_transportation_type, tr.total_seat,
        (SELECT COUNT(*) FROM trip_member tm WHERE tm.trip_id = t.trip_id AND tm.status = 'joined') AS member_count
     FROM trip t JOIN student s ON s.student_id = t.organizer_id
     LEFT JOIN transportation tr ON tr.trip_id = t.trip_id WHERE t.trip_id = ?"
);
$query->bind_param('i', $trip_id);
$query->execute();
$trip = $query->get_result()->fetch_assoc();
$query->close();

$membership_query = $conn->prepare(
    "SELECT status FROM trip_member WHERE trip_id = ? AND student_id = ? AND member_role = 'member'"
);
$membership_query->bind_param('is', $trip_id, $_SESSION['student_id']);
$membership_query->execute();
$membership = $membership_query->get_result()->fetch_assoc();
$membership_query->close();
$has_joined = $membership && $membership['status'] === 'joined';

$active_member_query = $conn->prepare(
    "SELECT trip_member_id FROM trip_member WHERE trip_id = ? AND student_id = ? AND status = 'joined'"
);
$active_member_query->bind_param('is', $trip_id, $_SESSION['student_id']);
$active_member_query->execute();
$is_active_member = $active_member_query->get_result()->num_rows === 1;
$active_member_query->close();

$itinerary_query = $conn->prepare('SELECT day_number, start_time, end_time, location, activity FROM itenary WHERE trip_id = ? ORDER BY day_number ASC, start_time ASC, itenary_id ASC');
$itinerary_query->bind_param('i', $trip_id);
$itinerary_query->execute();
$itinerary_items = $itinerary_query->get_result();
$itinerary_query->close();

if (!$trip) {
    header('Location: browse_trips.php');
    exit();
}

$active_page = 'browse';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($trip['title']) ?> | TripMate</title>
    <link rel="stylesheet" href="css/style.css?v=9">
</head>
<body class="trip-page">
    <?php require 'nav.php'; ?>
    <main class="trip-main">
        <article class="trip-card trip-detail-card">
            <p class="eyebrow">TRIP #<?= (int) $trip['trip_id'] ?></p>
            <h1><?= htmlspecialchars($trip['title']) ?></h1>
            <p class="detail-organizer">Organized by <?= htmlspecialchars($trip['organizer_name']) ?></p>

            <?php if ($message): ?>
                <div class="message <?= $message_type ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <div class="details-grid">
                <p><strong>Destination</strong><?= htmlspecialchars($trip['destination']) ?></p>
                <p><strong>Dates</strong><?= htmlspecialchars($trip['start_date']) ?> to <?= htmlspecialchars($trip['end_date']) ?></p>
                <p><strong>Budget</strong>BDT <?= number_format((float) $trip['budget'], 2) ?></p>
                <p><strong>Transportation</strong><?= htmlspecialchars($trip['transportation_type']) ?></p>
                <p><strong>Members</strong><?= (int) $trip['member_count'] ?> / <?= (int) $trip['max_members'] ?></p>
                <p><strong>Status</strong><?= htmlspecialchars(ucfirst($trip['trip_status'])) ?></p>
            </div>

            <section class="trip-full-description">
                <h2>About this trip</h2>
                <p><?= $trip['description'] ? nl2br(htmlspecialchars($trip['description'])) : 'The organizer has not added a description yet.' ?></p>
            </section>

            <section class="transportation-details">
                <h2>Transportation</h2>
                <?php if ($trip['transportation_id']): ?>
                    <div class="details-grid"><p><strong>Company</strong><?= htmlspecialchars($trip['company_name']) ?></p><p><strong>Type</strong><?= htmlspecialchars($trip['configured_transportation_type']) ?></p><p><strong>Departure</strong><?= htmlspecialchars($trip['departure_time']) ?></p><p><strong>Arrival</strong><?= htmlspecialchars($trip['arrival_time']) ?></p><p><strong>Total seats</strong><?= (int) $trip['total_seat'] ?></p></div>
                    <?php if ($is_active_member): ?><a class="create-trip-button seat-link" href="seat_selection.php?id=<?= (int) $trip_id ?>">Select Seat</a><?php endif; ?>
                <?php else: ?>
                    <p>Transportation has not been set up yet.</p>
                <?php endif; ?>
                <?php if ($trip['organizer_id'] === $_SESSION['student_id']): ?><a class="secondary-button setup-transport-link" href="transportation_setup.php?id=<?= (int) $trip_id ?>"><?= $trip['transportation_id'] ? 'Update transportation' : 'Set up transportation' ?></a><?php endif; ?>
            </section>

            <section class="itinerary-details">
                <h2>Trip itinerary</h2>
                <?php if ($itinerary_items->num_rows === 0): ?>
                    <p>Itinerary has not been created yet.</p>
                <?php else: ?>
                    <?php $current_day = null; while ($item = $itinerary_items->fetch_assoc()): ?>
                        <?php if ($current_day !== (int) $item['day_number']): $current_day = (int) $item['day_number']; ?><h3 class="itinerary-day-heading">Day <?= $current_day ?></h3><?php endif; ?>
                        <article class="itinerary-item"><p class="itinerary-time"><?= date('h:i A', strtotime($item['start_time'])) ?> – <?= date('h:i A', strtotime($item['end_time'])) ?></p><h4><?= htmlspecialchars($item['activity']) ?></h4><p>Location: <?= htmlspecialchars($item['location']) ?></p></article>
                    <?php endwhile; ?>
                <?php endif; ?>
                <?php if ($trip['organizer_id'] === $_SESSION['student_id']): ?><a class="secondary-button setup-transport-link" href="itinerary_management.php?id=<?= (int) $trip_id ?>">Manage itinerary</a><?php endif; ?>
            </section>

            <?php if ($is_active_member): ?>
                <section class="member-tools">
                    <h2>Member space</h2>
                    <p>Plan together with the people joining this trip.</p>
                    <div class="tool-links">
                        <a href="group_chat.php?id=<?= (int) $trip_id ?>">Group chat</a>
                        <a href="expenses.php?id=<?= (int) $trip_id ?>">Shared expenses</a>
                        <a href="voting.php?id=<?= (int) $trip_id ?>">Group voting</a>
                        <a href="ratings.php?id=<?= (int) $trip_id ?>">Rate members</a>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($has_joined): ?>
                <button class="joined-badge" type="button" disabled>JOINED</button>
            <?php elseif ($trip['organizer_id'] !== $_SESSION['student_id'] && $trip['trip_status'] === 'open'): ?>
                <form method="post">
                    <input type="hidden" name="action" value="join">
                    <button class="create-trip-button" type="submit">Join this trip</button>
                </form>
            <?php endif; ?>
        </article>
    </main>
</body>
</html>
