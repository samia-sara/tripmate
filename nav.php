<?php $active_page = $active_page ?? ''; ?>
<nav class="navbar">
    <a class="nav-logo" href="home.php">Trip<span>Mate</span></a>
    <div class="nav-right">
        <a class="<?= $active_page === 'home' ? 'active' : '' ?>" href="home.php">Home</a>
        <a class="<?= $active_page === 'create' ? 'active' : '' ?>" href="create_trip.php">Create Trip</a>
        <a class="<?= $active_page === 'mine' ? 'active' : '' ?>" href="my_trips.php">My Trips</a>
        <a class="<?= $active_page === 'browse' ? 'active' : '' ?>" href="browse_trips.php">Browse Trips</a>
        <a class="<?= $active_page === 'profile' ? 'active' : '' ?>" href="profile.php">Profile</a>
        <span class="nav-user">Hi, <?= htmlspecialchars($_SESSION['name'] ?? 'Traveler') ?></span>
        <?php if (!empty($_SESSION['is_organizer'])): ?>
            <span class="organizer-badge">Organizer</span>
        <?php endif; ?>
        <a class="logout-link" href="logout.php">Logout</a>
    </div>
</nav>
