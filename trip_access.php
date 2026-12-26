<?php
/** Return the trip when the current student is an active member, otherwise redirect. */
function require_active_trip_member(mysqli $conn, int $trip_id, string $student_id): array
{
    $statement = $conn->prepare(
        "SELECT t.trip_id, t.title, t.organizer_id
         FROM trip t JOIN trip_member tm ON tm.trip_id = t.trip_id
         WHERE t.trip_id = ? AND tm.student_id = ? AND tm.status = 'joined'"
    );
    $statement->bind_param('is', $trip_id, $student_id);
    $statement->execute();
    $trip = $statement->get_result()->fetch_assoc();
    $statement->close();

    if (!$trip) {
        header('Location: browse_trips.php');
        exit();
    }
    return $trip;
}
