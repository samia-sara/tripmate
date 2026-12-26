<?php
function require_student(): void
{
    if (!isset($_SESSION['student_id'])) {
        header('Location: login.php');
        exit();
    }
}

function require_admin(): void
{
    if (!isset($_SESSION['admin_id'])) {
        header('Location: admin_login.php');
        exit();
    }
}

function is_verified_organizer(mysqli $conn, string $student_id): bool
{
    $statement = $conn->prepare(
        "SELECT verification_id FROM verified_organizer WHERE student_id = ? AND status = 'approved'"
    );
    $statement->bind_param('s', $student_id);
    $statement->execute();
    $verified = $statement->get_result()->num_rows === 1;
    $statement->close();

    return $verified;
}
