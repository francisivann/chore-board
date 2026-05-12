<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/models/AssignmentModel.php';
require_once __DIR__ . '/models/MemberModel.php';
require_once __DIR__ . '/models/ChoreModel.php';

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

$assignModel = new AssignmentModel();
$memberModel = new MemberModel();
$choreModel  = new ChoreModel();

$today   = date('Y-m-d');
$summary = $assignModel->getSummaryByDate($today);
$members = $memberModel->getStats();
$todayAssignments = $assignModel->getByDate($today);

// Week range for mini chart (last 7 days)
$weekStart = date('Y-m-d', strtotime('-6 days'));
$weekData  = $assignModel->getWeekRange($weekStart, $today);

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Good <?= (date('H') < 12 ? 'morning' : (date('H') < 17 ? 'afternoon' : 'evening')) ?> 👋</h1>
        <p>Here's today's chore overview — <?= date('l, F j, Y') ?></p>
    </div>
    <a href="/chore-board/views/assignments.php?date=<?= $today ?>" class="btn btn-primary">
        + New Assignment
    </a>
</div>

<!-- Summary Stats -->
<div class="stat-grid">
    <div class="stat-card purple">
        <div class="stat-label">Total Today</div>
        <div class="stat-value"><?= (int)($summary['total'] ?? 0) ?></div>
    </div>
    <div class="stat-card green">
        <div class="stat-label">Done</div>
        <div class="stat-value"><?= (int)($summary['done'] ?? 0) ?></div>
    </div>
    <div class="stat-card amber">
        <div class="stat-label">Pending</div>
        <div class="stat-value"><?= (int)($summary['pending'] ?? 0) ?></div>
    </div>
    <div class="stat-card red">
        <div class="stat-label">Skipped</div>
        <div class="stat-value"><?= (int)($summary['skipped'] ?? 0) ?></div>
    </div>
</div>

<!-- Progress -->
<?php
$total   = (int)($summary['total'] ?? 0);
$done    = (int)($summary['done']  ?? 0);
$pct     = $total > 0 ? round($done / $total * 100) : 0;
?>
<div class="card mb-2" style="margin-bottom:20px;">
    <div class="card-body">
        <div class="flex-between" style="margin-bottom:8px;">
            <span class="section-title" style="margin:0;">Today's Progress</span>
            <span style="font-family:'Syne',sans-serif;font-weight:700;font-size:20px;color:var(--purple);"><?= $pct ?>%</span>
        </div>
        <div class="progress-bar-wrap">
            <div class="progress-bar <?= $pct >= 80 ? 'green' : '' ?>" style="width:<?= $pct ?>%"></div>
        </div>
        <p class="text-muted mt-1"><?= $done ?> of <?= $total ?> chores completed</p>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">

    <!-- Member Leaderboard -->
    <div class="card">
        <div class="card-header">
            <h2>🏆 Member Leaderboard</h2>
            <a href="/chore-board/views/members.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="card-body">
            <?php if (empty($members)): ?>
                <div class="empty-state"><div class="empty-icon">👥</div><p>No members yet.</p></div>
            <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:12px;">
                <?php foreach ($members as $i => $m): 
                    $initials = strtoupper(substr($m['name'],0,1));
                    $mp = (int)($m['pct'] ?? 0);
                ?>
                    <div>
                        <div class="flex-between" style="margin-bottom:5px;">
                            <div class="member-cell">
                                <div class="avatar avatar-sm" style="background:<?= htmlspecialchars($m['avatar_color']) ?>"><?= $initials ?></div>
                                <span style="font-weight:600;font-size:14px;"><?= htmlspecialchars($m['name']) ?></span>
                            </div>
                            <span style="font-size:13px;font-weight:700;color:var(--purple)"><?= $mp ?>%</span>
                        </div>
                        <div class="progress-bar-wrap">
                            <div class="progress-bar <?= $mp >= 80 ? 'green' : ($mp >= 40 ? '' : 'amber') ?>" style="width:<?= $mp ?>%"></div>
                        </div>
                        <div class="text-muted mt-1"><?= (int)$m['done'] ?> done · <?= (int)$m['pending'] ?> pending · <?= (int)$m['skipped'] ?> skipped</div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Today's Chores Quick View -->
    <div class="card">
        <div class="card-header">
            <h2>📋 Today's Assignments</h2>
            <a href="/chore-board/views/assignments.php" class="btn btn-outline btn-sm">Full View</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($todayAssignments)): ?>
                <div class="empty-state"><div class="empty-icon">📅</div><p>No assignments for today.</p></div>
            <?php else: ?>
                <div style="max-height:320px;overflow-y:auto;">
                <?php foreach ($todayAssignments as $a): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 20px;border-bottom:1px solid var(--gray-200);">
                        <div class="flex-gap">
                            <div class="avatar avatar-sm" style="background:<?= htmlspecialchars($a['avatar_color']) ?>"><?= strtoupper(substr($a['member_name'],0,1)) ?></div>
                            <div>
                                <div style="font-size:13px;font-weight:600;"><?= htmlspecialchars($a['chore_title']) ?></div>
                                <div class="text-muted"><?= htmlspecialchars($a['member_name']) ?></div>
                            </div>
                        </div>
                        <span class="badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- 7-day mini chart -->
<div class="card">
    <div class="card-header"><h2>📈 7-Day Overview</h2></div>
    <div class="card-body">
        <?php
        // Build a full 7-day array
        $dayMap = [];
        foreach ($weekData as $row) $dayMap[$row['assigned_date']] = $row;
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $dt = date('Y-m-d', strtotime("-$i days"));
            $days[] = [
                'label' => date('D', strtotime($dt)),
                'date'  => $dt,
                'done'  => isset($dayMap[$dt]) ? (int)$dayMap[$dt]['done']  : 0,
                'total' => isset($dayMap[$dt]) ? (int)$dayMap[$dt]['total'] : 0,
            ];
        }
        $maxTotal = max(array_column($days, 'total')) ?: 1;
        ?>
        <div style="display:flex;align-items:flex-end;gap:10px;height:100px;">
            <?php foreach ($days as $d):
                $h = $d['total'] > 0 ? round($d['done'] / $d['total'] * 80) : 0;
                $isToday = $d['date'] === $today;
            ?>
            <div style="flex:1;text-align:center;">
                <div style="display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:80px;gap:3px;">
                    <?php if ($d['total'] > 0): ?>
                        <span style="font-size:10px;font-weight:600;color:var(--gray-600)"><?= $d['done'] ?>/<?= $d['total'] ?></span>
                        <div style="width:100%;background:var(--gray-200);border-radius:6px 6px 0 0;height:<?= max($h,6) ?>px;background:<?= $isToday ? 'var(--purple)' : 'var(--purple-light)' ?>;border:2px solid <?= $isToday ? 'var(--purple-dark)' : 'var(--gray-200)' ?>; border-radius:6px 6px 0 0;"></div>
                    <?php else: ?>
                        <div style="width:100%;height:6px;background:var(--gray-200);border-radius:6px 6px 0 0;"></div>
                    <?php endif; ?>
                </div>
                <div style="font-size:11px;font-weight:<?= $isToday ? '700':'500' ?>;color:<?= $isToday ? 'var(--purple)':'var(--gray-600)' ?>;margin-top:4px;"><?= $d['label'] ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
