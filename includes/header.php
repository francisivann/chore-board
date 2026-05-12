<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Chore Board') ?> — ChoreBoard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav class="sidebar">
    <div class="sidebar-brand">
        <span class="brand-icon">📋</span>
        <span class="brand-name">ChoreBoard</span>
    </div>
    <ul class="nav-links">
        <li><a href="../index.php" class="<?= ($activePage??'')==='dashboard' ? 'active':'' ?>">
            <span class="nav-icon">🏠</span> Dashboard
        </a></li>
        <li><a href="../views/assignments.php" class="<?= ($activePage??'')==='assignments' ? 'active':'' ?>">
            <span class="nav-icon">📅</span> Assignments
        </a></li>
        <li><a href="../views/chores.php" class="<?= ($activePage??'')==='chores' ? 'active':'' ?>">
            <span class="nav-icon">🧹</span> Chores
        </a></li>
        <li><a href="../views/members.php" class="<?= ($activePage??'')==='members' ? 'active':'' ?>">
            <span class="nav-icon">👥</span> Members
        </a></li>
    </ul>
    <div class="sidebar-footer">
        <span>Today: <?= date('D, M j') ?></span>
    </div>
</nav>

<main class="main-content">
    <?php if (!empty($_SESSION['flash'])): ?>
        <div class="flash flash--<?= $_SESSION['flash']['type'] ?>">
            <?= htmlspecialchars($_SESSION['flash']['message']) ?>
            <button class="flash-close" onclick="this.parentElement.remove()">×</button>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
