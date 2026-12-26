<?php
session_start();
if (!isset($_SESSION['student_id'])) { header('Location: login.php'); exit(); }
$active_page = 'home';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>TripMate | Home</title><link rel="stylesheet" href="css/style.css?v=8"></head>
<body class="trip-page"><?php require 'nav.php'; ?>
<main class="home-main"><section class="home-hero"><p class="eyebrow">PLAN • CONNECT • EXPLORE</p><h1>Your next journey starts with a plan.</h1><p class="hero-copy">Create a trip for your friends or discover the adventures other TripMate members are planning.</p><div class="hero-actions"><a class="primary-button" href="create_trip.php">Create a trip</a><a class="secondary-button" href="browse_trips.php">Browse all trips</a></div></section>
<section class="feature-links" aria-label="Trip options"><a href="create_trip.php"><span>✦</span><strong>Create a trip</strong><small>Plan a new adventure.</small></a><a href="my_trips.php"><span>🧭</span><strong>My trips</strong><small>See trips you organized.</small></a><a href="browse_trips.php"><span>🌍</span><strong>Browse trips</strong><small>Explore every open trip.</small></a></section></main></body></html>
