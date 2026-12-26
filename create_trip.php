<?php
session_start();
require_once 'DBconnect.php';
require_once 'auth.php';
require_student();
$message = $message_type = ''; $title = $description = $destination = $start_date = $end_date = $budget = $max_members = $transportation_type = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title=trim($_POST['title']??''); $description=trim($_POST['description']??''); $destination=trim($_POST['destination']??''); $start_date=trim($_POST['start_date']??''); $end_date=trim($_POST['end_date']??''); $budget=trim($_POST['budget']??''); $max_members=trim($_POST['max_members']??''); $transportation_type=trim($_POST['transportation_type']??'');
    if (!is_verified_organizer($conn, $_SESSION['student_id'])) {
        $message = 'Your organizer verification is still pending. An admin must approve it first.';
    }
    elseif ($title===''||$destination===''||$start_date===''||$end_date===''||$budget===''||$max_members===''||$transportation_type==='') $message='Please fill in all required fields.';
    elseif (strlen($title)>150||strlen($destination)>150) $message='Trip title and destination must be 150 characters or fewer.';
    elseif ($end_date < $start_date) $message='End date cannot be before the start date.';
    elseif (!is_numeric($budget)||(float)$budget<0) $message='Please enter a valid budget.';
    elseif (filter_var($max_members,FILTER_VALIDATE_INT)===false||(int)$max_members<1) $message='Maximum members must be at least 1.';
    else { $stmt=$conn->prepare('INSERT INTO trip (organizer_id,title,description,destination,start_date,end_date,budget,max_members,transportation_type) VALUES (?,?,?,?,?,?,?,?,?)');
        if (!$stmt) $message='Unable to prepare the trip. Please try again.';
        else { $organizer_id=$_SESSION['student_id']; $budget_value=(float)$budget; $members_value=(int)$max_members; $stmt->bind_param('ssssssdis',$organizer_id,$title,$description,$destination,$start_date,$end_date,$budget_value,$members_value,$transportation_type);
            if ($stmt->execute()) {
                $trip_id = $stmt->insert_id;
                $member = $conn->prepare("INSERT INTO trip_member (trip_id, student_id, member_role) VALUES (?, ?, 'organizer')");
                $member->bind_param('is', $trip_id, $organizer_id);
                $member->execute();
                $member->close();
                $message='Your trip was created successfully.'; $message_type='success'; $title=$description=$destination=$start_date=$end_date=$budget=$max_members=$transportation_type='';
            } else $message='Unable to create the trip. Please try again.'; $stmt->close(); }
    }
    if ($message_type!=='success') $message_type='error';
}
$active_page='create';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>TripMate | Create Trip</title><link rel="stylesheet" href="css/style.css?v=8"></head><body class="trip-page"><?php require 'nav.php'; ?>
<main class="trip-main"><section class="trip-card"><header class="trip-header"><p class="eyebrow">NEW ADVENTURE</p><h1>Create a trip</h1><p>Share the essentials and start planning.</p></header><?php if ($message !== ''): ?><div class="message <?= $message_type ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<form method="post" action="create_trip.php"><div class="trip-form-group"><label for="title">Trip title *</label><input type="text" id="title" name="title" maxlength="150" required value="<?= htmlspecialchars($title) ?>" placeholder="Example: Cox's Bazar Beach Trip"></div><div class="trip-form-group"><label for="destination">Destination *</label><input type="text" id="destination" name="destination" maxlength="150" required value="<?= htmlspecialchars($destination) ?>" placeholder="Example: Cox's Bazar"></div><div class="trip-form-group"><label for="description">Description</label><textarea id="description" name="description" rows="5" placeholder="Tell people about your trip..."><?= htmlspecialchars($description) ?></textarea></div><div class="trip-form-row"><div class="trip-form-group"><label for="start_date">Start date *</label><input type="date" id="start_date" name="start_date" required value="<?= htmlspecialchars($start_date) ?>"></div><div class="trip-form-group"><label for="end_date">End date *</label><input type="date" id="end_date" name="end_date" required value="<?= htmlspecialchars($end_date) ?>"></div></div><div class="trip-form-row"><div class="trip-form-group"><label for="budget">Budget (BDT) *</label><input type="number" id="budget" name="budget" min="0" step="0.01" required value="<?= htmlspecialchars($budget) ?>" placeholder="Example: 5000"></div><div class="trip-form-group"><label for="max_members">Maximum members *</label><input type="number" id="max_members" name="max_members" min="1" required value="<?= htmlspecialchars($max_members) ?>" placeholder="Example: 10"></div></div><div class="trip-form-group"><label for="transportation_type">Transportation *</label><select id="transportation_type" name="transportation_type" required><option value="">Select transportation</option><?php foreach (['Bus','Train','Private Car','Microbus','Airplane','Other'] as $option): ?><option value="<?= $option ?>" <?= $transportation_type===$option?'selected':'' ?>><?= $option ?></option><?php endforeach; ?></select></div><button type="submit" class="create-trip-button">Create trip</button></form></section></main></body></html>
