<?php
session_start();
require_once 'DBconnect.php';
require_once 'auth.php';
require_student();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$trip_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$trip_id) {
    header('Location: browse_trips.php');
    exit();
}

$trip_query = $conn->prepare('SELECT trip_id, title FROM trip WHERE trip_id = ?');
$trip_query->bind_param('i', $trip_id);
$trip_query->execute();
$trip = $trip_query->get_result()->fetch_assoc();
$trip_query->close();
if (!$trip) {
    header('Location: browse_trips.php');
    exit();
}

$transport_query = $conn->prepare('SELECT transporation_id, company_name, departure_time, arrival_time, transportation_type, total_seat FROM transportation WHERE trip_id = ?');
$transport_query->bind_param('i', $trip_id);
$transport_query->execute();
$transportation = $transport_query->get_result()->fetch_assoc();
$transport_query->close();
if (!$transportation) {
    header('Location: trip_details.php?id=' . $trip_id);
    exit();
}

$member_query = $conn->prepare("SELECT trip_member_id FROM trip_member WHERE trip_id = ? AND student_id = ? AND status = 'joined'");
$member_query->bind_param('is', $trip_id, $_SESSION['student_id']);
$member_query->execute();
$membership = $member_query->get_result()->fetch_assoc();
$member_query->close();
if (!$membership) {
    header('Location: trip_details.php?id=' . $trip_id);
    exit();
}

$transportation_id = (int) $transportation['transporation_id'];
$trip_member_id = (int) $membership['trip_member_id'];
$total_seat = (int) $transportation['total_seat'];
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $seat_number = trim($_POST['seat_number'] ?? '');

    if (filter_var($seat_number, FILTER_VALIDATE_INT) === false || (int) $seat_number < 1 || (int) $seat_number > $total_seat) {
        $message = 'Please select a valid seat.';
    } else {
        $seat_number = (string) (int) $seat_number;
        $conn->begin_transaction();

        try {
            $active_member_query = $conn->prepare("SELECT trip_member_id FROM trip_member WHERE trip_member_id = ? AND trip_id = ? AND student_id = ? AND status = 'joined' FOR UPDATE");
            $active_member_query->bind_param('iis', $trip_member_id, $trip_id, $_SESSION['student_id']);
            $active_member_query->execute();
            $active_member = $active_member_query->get_result()->fetch_assoc();
            $active_member_query->close();
            if (!$active_member) {
                throw new RuntimeException('Your trip membership is no longer active.');
            }

            $taken_query = $conn->prepare('SELECT seat_assignment_id FROM seat_assignment WHERE transporation_id = ? AND seat_number = ? AND trip_member_id <> ? FOR UPDATE');
            $taken_query->bind_param('isi', $transportation_id, $seat_number, $trip_member_id);
            $taken_query->execute();
            $taken = $taken_query->get_result()->fetch_assoc();
            $taken_query->close();
            if ($taken) {
                throw new RuntimeException('That seat has just been selected by another member.');
            }

            $current_query = $conn->prepare('SELECT seat_assignment_id, seat_number FROM seat_assignment WHERE transporation_id = ? AND trip_member_id = ? FOR UPDATE');
            $current_query->bind_param('ii', $transportation_id, $trip_member_id);
            $current_query->execute();
            $current = $current_query->get_result()->fetch_assoc();
            $current_query->close();

            if ($current) {
                $update = $conn->prepare('UPDATE seat_assignment SET seat_number = ?, selected_at = CURRENT_TIMESTAMP WHERE seat_assignment_id = ?');
                $assignment_id = (int) $current['seat_assignment_id'];
                $update->bind_param('si', $seat_number, $assignment_id);
                $update->execute();
                $update->close();
                $message = $current['seat_number'] === $seat_number ? 'Your seat remains selected.' : 'Your seat has been updated.';
            } else {
                $insert = $conn->prepare('INSERT INTO seat_assignment (transporation_id, trip_member_id, seat_number) VALUES (?, ?, ?)');
                $insert->bind_param('iis', $transportation_id, $trip_member_id, $seat_number);
                $insert->execute();
                $insert->close();
                $message = 'Your seat has been selected.';
            }

            $conn->commit();
            $message_type = 'success';
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            $message = $exception->getCode() === 1062 ? 'That seat has just been selected by another member. Please choose another one.' : 'Unable to save your seat. Please try again.';
        } catch (Throwable $exception) {
            $conn->rollback();
            $message = $exception->getMessage() === 'Your trip membership is no longer active.' ? $exception->getMessage() : $exception->getMessage();
        }
    }

    if ($message_type !== 'success') {
        $message_type = 'error';
    }
}

$assignment_query = $conn->prepare('SELECT seat_number, trip_member_id FROM seat_assignment WHERE transporation_id = ?');
$assignment_query->bind_param('i', $transportation_id);
$assignment_query->execute();
$assignments = $assignment_query->get_result();
$assignment_query->close();
$occupied_seats = [];
$current_seat = null;
while ($assignment = $assignments->fetch_assoc()) {
    $occupied_seats[$assignment['seat_number']] = (int) $assignment['trip_member_id'];
    if ((int) $assignment['trip_member_id'] === $trip_member_id) {
        $current_seat = $assignment['seat_number'];
    }
}

$active_page = 'browse';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seat Selection | TripMate</title>
    <link rel="stylesheet" href="css/style.css?v=10">
</head>
<body class="trip-page">
    <?php require 'nav.php'; ?>
    <main class="trip-main">
        <section class="trip-card seat-selection-card">
            <header class="trip-header"><p class="eyebrow">TRANSPORTATION</p><h1>Select your seat</h1><p><?= htmlspecialchars($trip['title']) ?> · <?= htmlspecialchars($transportation['company_name']) ?> (<?= htmlspecialchars($transportation['transportation_type']) ?>)</p></header>
            <div class="transport-summary"><span>Departure: <?= htmlspecialchars($transportation['departure_time']) ?></span><span>Arrival: <?= htmlspecialchars($transportation['arrival_time']) ?></span><?php if ($current_seat !== null): ?><span>Your seat: <strong><?= htmlspecialchars($current_seat) ?></strong></span><?php endif; ?></div>
            <?php if ($message): ?><div class="message <?= $message_type ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>
            <p class="seat-legend"><span class="seat-key available-key"></span> Available <span class="seat-key occupied-key"></span> Occupied <span class="seat-key selected-key"></span> Your seat</p>
            <form method="post" class="seat-form"><div class="seat-grid" role="group" aria-label="Available seats"><?php for ($seat = 1; $seat <= $total_seat; $seat++): $seat_value = (string) $seat; $owner = $occupied_seats[$seat_value] ?? null; $is_current = $owner === $trip_member_id; $is_occupied = $owner !== null && !$is_current; ?><button type="submit" name="seat_number" value="<?= $seat ?>" class="seat-button <?= $is_current ? 'current-seat' : ($is_occupied ? 'occupied-seat' : 'available-seat') ?>" <?= $is_occupied ? 'disabled' : '' ?> aria-label="Seat <?= $seat ?><?= $is_occupied ? ', occupied' : ($is_current ? ', your selected seat' : ', available') ?>"><?= $seat ?></button><?php endfor; ?></div></form>
            <p class="seat-help">Choose any available seat. Selecting another available seat changes your current assignment.</p>
            <a class="secondary-button" href="trip_details.php?id=<?= (int) $trip_id ?>">Back to trip details</a>
        </section>
    </main>
</body>
</html>
