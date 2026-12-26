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

$trip_query = $conn->prepare('SELECT trip_id, title, transportation_type FROM trip WHERE trip_id = ? AND organizer_id = ?');
$trip_query->bind_param('is', $trip_id, $_SESSION['student_id']);
$trip_query->execute();
$trip = $trip_query->get_result()->fetch_assoc();
$trip_query->close();

if (!$trip) {
    header('Location: my_trips.php');
    exit();
}

$transport_query = $conn->prepare('SELECT transporation_id, company_name, departure_time, arrival_time, transportation_type, total_seat FROM transportation WHERE trip_id = ?');
$transport_query->bind_param('i', $trip_id);
$transport_query->execute();
$transportation = $transport_query->get_result()->fetch_assoc();
$transport_query->close();

$company_name = $transportation['company_name'] ?? '';
$departure_time = $transportation['departure_time'] ?? '';
$arrival_time = $transportation['arrival_time'] ?? '';
$transportation_type = $transportation['transportation_type'] ?? $trip['transportation_type'];
$total_seat = $transportation['total_seat'] ?? '';
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name = trim($_POST['company_name'] ?? '');
    $departure_time = trim($_POST['departure_time'] ?? '');
    $arrival_time = trim($_POST['arrival_time'] ?? '');
    $transportation_type = trim($_POST['transportation_type'] ?? '');
    $total_seat = trim($_POST['total_seat'] ?? '');

    if ($company_name === '' || $departure_time === '' || $arrival_time === '' || $transportation_type === '' || $total_seat === '') {
        $message = 'Please fill in all transportation fields.';
    } elseif (strlen($company_name) > 150) {
        $message = 'Company name must be 150 characters or fewer.';
    } elseif (!in_array($transportation_type, ['Bus', 'Train', 'Private Car', 'Microbus', 'Airplane', 'Other'], true)) {
        $message = 'Please select a valid transportation type.';
    } elseif (filter_var($total_seat, FILTER_VALIDATE_INT) === false || (int) $total_seat < 1) {
        $message = 'Total seats must be at least 1.';
    } else {
        $seat_count = (int) $total_seat;

        if ($transportation) {
            $assigned_seat_query = $conn->prepare('SELECT seat_number FROM seat_assignment WHERE transporation_id = ?');
            $transportation_id = (int) $transportation['transporation_id'];
            $assigned_seat_query->bind_param('i', $transportation_id);
            $assigned_seat_query->execute();
            $assigned_seats = $assigned_seat_query->get_result();
            $assigned_seat_query->close();

            while ($assigned_seat = $assigned_seats->fetch_assoc()) {
                if ((int) $assigned_seat['seat_number'] > $seat_count) {
                    $message = 'Total seats cannot be lower than an already assigned seat.';
                    break;
                }
            }
        }

        if ($message === '') {
            $conn->begin_transaction();

            try {
                if ($transportation) {
                    $update = $conn->prepare('UPDATE transportation SET company_name = ?, departure_time = ?, arrival_time = ?, transportation_type = ?, total_seat = ? WHERE transporation_id = ? AND trip_id = ?');
                    $transportation_id = (int) $transportation['transporation_id'];
                    $update->bind_param('ssssiii', $company_name, $departure_time, $arrival_time, $transportation_type, $seat_count, $transportation_id, $trip_id);
                    $update->execute();
                    $update->close();
                } else {
                    $insert = $conn->prepare('INSERT INTO transportation (itenary_id, company_name, departure_time, arrival_time, transportation_type, total_seat, trip_id) VALUES (NULL, ?, ?, ?, ?, ?, ?)');
                    $insert->bind_param('ssssii', $company_name, $departure_time, $arrival_time, $transportation_type, $seat_count, $trip_id);
                    $insert->execute();
                    $insert->close();
                }

                $trip_update = $conn->prepare('UPDATE trip SET transportation_type = ? WHERE trip_id = ?');
                $trip_update->bind_param('si', $transportation_type, $trip_id);
                $trip_update->execute();
                $trip_update->close();
                $conn->commit();

                $message = 'Transportation details saved successfully.';
                $message_type = 'success';

                $transport_query = $conn->prepare('SELECT transporation_id, company_name, departure_time, arrival_time, transportation_type, total_seat FROM transportation WHERE trip_id = ?');
                $transport_query->bind_param('i', $trip_id);
                $transport_query->execute();
                $transportation = $transport_query->get_result()->fetch_assoc();
                $transport_query->close();
            } catch (Throwable $exception) {
                $conn->rollback();
                $message = 'Unable to save transportation details. Please try again.';
            }
        }
    }

    if ($message_type !== 'success') {
        $message_type = 'error';
    }
}

$active_page = 'mine';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transportation Setup | TripMate</title>
    <link rel="stylesheet" href="css/style.css?v=10">
</head>
<body class="trip-page">
    <?php require 'nav.php'; ?>
    <main class="trip-main">
        <section class="trip-card">
            <header class="trip-header"><p class="eyebrow">TRIP #<?= (int) $trip_id ?></p><h1>Transportation setup</h1><p><?= htmlspecialchars($trip['title']) ?></p></header>
            <?php if ($message): ?><div class="message <?= $message_type ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>
            <form method="post">
                <div class="trip-form-group"><label for="company_name">Company name *</label><input id="company_name" name="company_name" type="text" maxlength="150" required value="<?= htmlspecialchars($company_name) ?>" placeholder="Example: Green Line"></div>
                <div class="trip-form-row"><div class="trip-form-group"><label for="departure_time">Departure time *</label><input id="departure_time" name="departure_time" type="time" required value="<?= htmlspecialchars($departure_time) ?>"></div><div class="trip-form-group"><label for="arrival_time">Arrival time *</label><input id="arrival_time" name="arrival_time" type="time" required value="<?= htmlspecialchars($arrival_time) ?>"></div></div>
                <div class="trip-form-row"><div class="trip-form-group"><label for="transportation_type">Transportation *</label><select id="transportation_type" name="transportation_type" required><?php foreach (['Bus', 'Train', 'Private Car', 'Microbus', 'Airplane', 'Other'] as $option): ?><option value="<?= $option ?>" <?= $transportation_type === $option ? 'selected' : '' ?>><?= $option ?></option><?php endforeach; ?></select></div><div class="trip-form-group"><label for="total_seat">Total seats *</label><input id="total_seat" name="total_seat" type="number" min="1" required value="<?= htmlspecialchars((string) $total_seat) ?>"></div></div>
                <button class="create-trip-button" type="submit"><?= $transportation ? 'Update transportation' : 'Save transportation' ?></button>
            </form>
        </section>
    </main>
</body>
</html>
