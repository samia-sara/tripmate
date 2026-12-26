<?php
session_start();
require_once 'DBconnect.php';
require_once 'auth.php';
require_student();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$trip_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$trip_id) {
    header('Location: my_trips.php');
    exit();
}

$trip_query = $conn->prepare('SELECT trip_id, title FROM trip WHERE trip_id = ? AND organizer_id = ?');
$trip_query->bind_param('is', $trip_id, $_SESSION['student_id']);
$trip_query->execute();
$trip = $trip_query->get_result()->fetch_assoc();
$trip_query->close();
if (!$trip) {
    header('Location: my_trips.php');
    exit();
}

function is_valid_time_value(string $time): bool
{
    $date_time = DateTime::createFromFormat('H:i', $time);
    $errors = DateTime::getLastErrors();
    return $date_time !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
}

$message = '';
$message_type = '';
$editing_item = null;
$form_day_number = '';
$form_start_time = '';
$form_end_time = '';
$form_location = '';
$form_activity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $item_id = filter_input(INPUT_POST, 'itenary_id', FILTER_VALIDATE_INT);

    if ($action === 'edit_form') {
        $item_query = $conn->prepare('SELECT itenary_id, day_number, start_time, end_time, location, activity FROM itenary WHERE itenary_id = ? AND trip_id = ?');
        $item_query->bind_param('ii', $item_id, $trip_id);
        $item_query->execute();
        $editing_item = $item_query->get_result()->fetch_assoc();
        $item_query->close();
        if (!$editing_item) {
            $message = 'Itinerary item was not found.';
            $message_type = 'error';
        } else {
            $form_day_number = $editing_item['day_number'];
            $form_start_time = substr($editing_item['start_time'], 0, 5);
            $form_end_time = substr($editing_item['end_time'], 0, 5);
            $form_location = $editing_item['location'];
            $form_activity = $editing_item['activity'];
        }
    } elseif ($action === 'delete') {
        $delete = $conn->prepare('DELETE FROM itenary WHERE itenary_id = ? AND trip_id = ?');
        $delete->bind_param('ii', $item_id, $trip_id);
        $delete->execute();
        $deleted = $delete->affected_rows === 1;
        $delete->close();
        $message = $deleted ? 'Itinerary item deleted.' : 'Itinerary item was not found.';
        $message_type = $deleted ? 'success' : 'error';
    } elseif ($action === 'add' || $action === 'update') {
        $form_day_number = trim($_POST['day_number'] ?? '');
        $form_start_time = trim($_POST['start_time'] ?? '');
        $form_end_time = trim($_POST['end_time'] ?? '');
        $form_location = trim($_POST['location'] ?? '');
        $form_activity = trim($_POST['activity'] ?? '');

        if ($form_day_number === '' || $form_start_time === '' || $form_end_time === '' || $form_location === '' || $form_activity === '') {
            $message = 'Please fill in all itinerary fields.';
        } elseif (filter_var($form_day_number, FILTER_VALIDATE_INT) === false || (int) $form_day_number < 1) {
            $message = 'Day number must be at least 1.';
        } elseif (!is_valid_time_value($form_start_time) || !is_valid_time_value($form_end_time)) {
            $message = 'Please enter valid start and end times.';
        } elseif ($form_end_time < $form_start_time) {
            $message = 'End time cannot be earlier than start time.';
        } elseif (strlen($form_location) > 150 || strlen($form_activity) > 255) {
            $message = 'Location or activity is too long.';
        } else {
            $day_number = (int) $form_day_number;
            if ($action === 'add') {
                $insert = $conn->prepare('INSERT INTO itenary (day_number, start_time, end_time, location, activity, trip_id) VALUES (?, ?, ?, ?, ?, ?)');
                $insert->bind_param('issssi', $day_number, $form_start_time, $form_end_time, $form_location, $form_activity, $trip_id);
                $insert->execute();
                $insert->close();
                $message = 'Itinerary item added.';
                $message_type = 'success';
                $form_day_number = $form_start_time = $form_end_time = $form_location = $form_activity = '';
            } else {
                $update = $conn->prepare('UPDATE itenary SET day_number = ?, start_time = ?, end_time = ?, location = ?, activity = ? WHERE itenary_id = ? AND trip_id = ?');
                $update->bind_param('issssii', $day_number, $form_start_time, $form_end_time, $form_location, $form_activity, $item_id, $trip_id);
                $update->execute();
                $updated = $update->affected_rows === 1;
                $update->close();
                $message = $updated ? 'Itinerary item updated.' : 'Itinerary item was not found or was unchanged.';
                $message_type = $updated ? 'success' : 'error';
                $editing_item = $updated ? null : ['itenary_id' => $item_id];
            }
        }

        if ($message_type !== 'success' && $action === 'update' && $editing_item === null) {
            $editing_item = ['itenary_id' => $item_id];
        }
        if ($message_type === '') {
            $message_type = 'error';
        }
    }
}

$items_query = $conn->prepare('SELECT itenary_id, day_number, start_time, end_time, location, activity FROM itenary WHERE trip_id = ? ORDER BY day_number ASC, start_time ASC, itenary_id ASC');
$items_query->bind_param('i', $trip_id);
$items_query->execute();
$items = $items_query->get_result();
$items_query->close();
$active_page = 'mine';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Itinerary Management | TripMate</title>
    <link rel="stylesheet" href="css/style.css?v=11">
</head>
<body class="trip-page">
    <?php require 'nav.php'; ?>
    <main class="trip-main itinerary-management-main">
        <section class="trip-card">
            <header class="trip-header"><p class="eyebrow">TRIP #<?= (int) $trip_id ?></p><h1>Manage itinerary</h1><p><?= htmlspecialchars($trip['title']) ?></p></header>
            <?php if ($message): ?><div class="message <?= $message_type ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>
            <form method="post" class="itinerary-form">
                <input type="hidden" name="action" value="<?= $editing_item ? 'update' : 'add' ?>">
                <?php if ($editing_item): ?><input type="hidden" name="itenary_id" value="<?= (int) $editing_item['itenary_id'] ?>"><?php endif; ?>
                <h2><?= $editing_item ? 'Edit itinerary item' : 'Add itinerary item' ?></h2>
                <div class="trip-form-row"><div class="trip-form-group"><label for="day_number">Day number *</label><input id="day_number" name="day_number" type="number" min="1" required value="<?= htmlspecialchars((string) $form_day_number) ?>"></div><div class="trip-form-group"><label for="location">Location *</label><input id="location" name="location" maxlength="150" required value="<?= htmlspecialchars($form_location) ?>" placeholder="Example: BRAC University"></div></div>
                <div class="trip-form-row"><div class="trip-form-group"><label for="start_time">Start time *</label><input id="start_time" name="start_time" type="time" required value="<?= htmlspecialchars($form_start_time) ?>"></div><div class="trip-form-group"><label for="end_time">End time *</label><input id="end_time" name="end_time" type="time" required value="<?= htmlspecialchars($form_end_time) ?>"></div></div>
                <div class="trip-form-group"><label for="activity">Activity *</label><textarea id="activity" name="activity" maxlength="255" rows="4" required placeholder="Example: Departure and check-in"><?= htmlspecialchars($form_activity) ?></textarea></div>
                <button class="create-trip-button" type="submit"><?= $editing_item ? 'Update item' : 'Add item' ?></button>
                <?php if ($editing_item): ?><a class="secondary-button itinerary-cancel" href="itinerary_management.php?id=<?= (int) $trip_id ?>">Cancel edit</a><?php endif; ?>
            </form>
        </section>

        <section class="trip-card itinerary-list-card">
            <h2>Current itinerary</h2>
            <?php if ($items->num_rows === 0): ?><p>Itinerary has not been created yet.</p><?php else: ?>
                <?php $current_day = null; while ($item = $items->fetch_assoc()): ?>
                    <?php if ($current_day !== (int) $item['day_number']): $current_day = (int) $item['day_number']; ?><h3 class="itinerary-day-heading">Day <?= $current_day ?></h3><?php endif; ?>
                    <article class="itinerary-item"><div><p class="itinerary-time"><?= date('h:i A', strtotime($item['start_time'])) ?> – <?= date('h:i A', strtotime($item['end_time'])) ?></p><h4><?= htmlspecialchars($item['activity']) ?></h4><p>Location: <?= htmlspecialchars($item['location']) ?></p></div><div class="itinerary-actions"><form method="post"><input type="hidden" name="action" value="edit_form"><input type="hidden" name="itenary_id" value="<?= (int) $item['itenary_id'] ?>"><button type="submit" class="itinerary-edit-button">Edit</button></form><form method="post" onsubmit="return confirm('Delete this itinerary item?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="itenary_id" value="<?= (int) $item['itenary_id'] ?>"><button type="submit" class="itinerary-delete-button">Delete</button></form></div></article>
                <?php endwhile; ?>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
