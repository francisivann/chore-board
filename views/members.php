<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/MemberModel.php';

$pageTitle  = 'Members';
$activePage = 'members';

$memberModel = new MemberModel();

$colors = ['#6C63FF','#FF6584','#43C6AC','#F9A826','#E74C3C','#27AE60','#2980B9','#8E44AD','#E67E22','#16A085'];

// ---- Handle POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name  = trim($_POST['name'] ?? '');
        $color = trim($_POST['avatar_color'] ?? '#6C63FF');
        if ($name) {
            $memberModel->create($name, $color);
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Member \"$name\" added!"];
        } else {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Name is required.'];
        }
        header('Location: members.php'); exit;
    }

    if ($action === 'edit') {
        $id    = (int)($_POST['id'] ?? 0);
        $name  = trim($_POST['name'] ?? '');
        $color = trim($_POST['avatar_color'] ?? '#6C63FF');
        if ($id && $name) {
            $memberModel->update($id, $name, $color);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Member updated!'];
        }
        header('Location: members.php'); exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $memberModel->delete($id);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Member removed.'];
        }
        header('Location: members.php'); exit;
    }
}

$members = $memberModel->getStats();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>👥 Members</h1>
        <p>Manage household members and view their chore stats.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('createMemberModal')">+ Add Member</button>
</div>

<!-- Member Stat Cards -->
<?php if (empty($members)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">👥</div>
            <p>No members yet. Add your first household member!</p>
        </div>
    </div>
<?php else: ?>
<div class="member-stats-grid">
    <?php foreach ($members as $m):
        $initials = strtoupper(substr($m['name'], 0, 2));
        $pct      = (int)($m['pct'] ?? 0);
    ?>
    <div class="member-stat-card">
        <div class="member-stat-top">
            <div class="avatar" style="background:<?= htmlspecialchars($m['avatar_color']) ?>;width:48px;height:48px;font-size:16px;"><?= $initials ?></div>
            <div>
                <div class="member-stat-name"><?= htmlspecialchars($m['name']) ?></div>
                <div class="text-muted"><?= (int)$m['total'] ?> total assignments</div>
            </div>
        </div>

        <div style="margin-bottom:10px;">
            <div class="flex-between" style="margin-bottom:5px;">
                <span class="text-muted">Completion Rate</span>
                <span style="font-weight:700;color:var(--purple)"><?= $pct ?>%</span>
            </div>
            <div class="progress-bar-wrap">
                <div class="progress-bar <?= $pct>=80?'green':'' ?>" style="width:<?= $pct ?>%"></div>
            </div>
        </div>

        <div class="member-stat-nums">
            <span style="color:var(--green)">✔ <?= (int)$m['done'] ?> done</span>
            <span style="color:#b07a00">⏳ <?= (int)$m['pending'] ?> pending</span>
            <span style="color:var(--red)">✕ <?= (int)$m['skipped'] ?> skipped</span>
        </div>

        <div class="flex-gap" style="margin-top:14px;">
            <button class="btn btn-outline btn-sm"
                onclick="openMemberEdit(<?= $m['id'] ?>, '<?= htmlspecialchars(addslashes($m['name'])) ?>', '<?= htmlspecialchars($m['avatar_color']) ?>')">
                ✏️ Edit
            </button>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this member and all their assignments?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">🗑 Remove</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Leaderboard Table -->
<div class="card" style="margin-top:24px;">
    <div class="card-header"><h2>🏆 Leaderboard</h2></div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Rank</th><th>Member</th><th>Done</th><th>Pending</th><th>Skipped</th><th>Total</th><th>Rate</th></tr>
            </thead>
            <tbody>
                <?php foreach ($members as $i => $m): ?>
                <tr>
                    <td>
                        <?php if ($i === 0) echo '🥇';
                              elseif ($i === 1) echo '🥈';
                              elseif ($i === 2) echo '🥉';
                              else echo '#' . ($i+1); ?>
                    </td>
                    <td>
                        <div class="member-cell">
                            <div class="avatar avatar-sm" style="background:<?= htmlspecialchars($m['avatar_color']) ?>"><?= strtoupper(substr($m['name'],0,1)) ?></div>
                            <span style="font-weight:600;"><?= htmlspecialchars($m['name']) ?></span>
                        </div>
                    </td>
                    <td style="color:var(--green);font-weight:600"><?= (int)$m['done'] ?></td>
                    <td style="color:#b07a00;font-weight:600"><?= (int)$m['pending'] ?></td>
                    <td style="color:var(--red);font-weight:600"><?= (int)$m['skipped'] ?></td>
                    <td><?= (int)$m['total'] ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="progress-bar-wrap" style="width:80px;">
                                <div class="progress-bar <?= (int)$m['pct']>=80?'green':'' ?>" style="width:<?= (int)$m['pct'] ?>%"></div>
                            </div>
                            <span style="font-weight:700;color:var(--purple);font-size:13px;"><?= (int)$m['pct'] ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- CREATE MODAL -->
<div class="modal-overlay" id="createMemberModal">
    <div class="modal">
        <h3>➕ Add Member</h3>
        <form method="POST">
            <input type="hidden" name="action" value="create">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="name" placeholder="e.g. Alex" required>
            </div>
            <div class="form-group">
                <label>Avatar Color</label>
                <div class="color-picker" id="createColorPicker">
                    <?php foreach ($colors as $i => $c): ?>
                        <div class="color-dot <?= $i===0?'selected':'' ?>" style="background:<?= $c ?>" data-color="<?= $c ?>"></div>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="avatar_color" value="<?= $colors[0] ?>">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Add Member</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('createMemberModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editMemberModal">
    <div class="modal">
        <h3>✏️ Edit Member</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editMemberId">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="name" id="editMemberName" required>
            </div>
            <div class="form-group">
                <label>Avatar Color</label>
                <div class="color-picker" id="editColorPicker">
                    <?php foreach ($colors as $c): ?>
                        <div class="color-dot" style="background:<?= $c ?>" data-color="<?= $c ?>"></div>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="avatar_color" id="editMemberColor" value="">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('editMemberModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openMemberEdit(id, name, color) {
    document.getElementById('editMemberId').value    = id;
    document.getElementById('editMemberName').value  = name;
    document.getElementById('editMemberColor').value = color;

    // Sync color dot selection
    document.querySelectorAll('#editColorPicker .color-dot').forEach(dot => {
        dot.classList.toggle('selected', dot.dataset.color === color);
    });

    openModal('editMemberModal');
}

// Re-init color picker for edit modal (since app.js targets hidden input after .color-picker)
document.querySelectorAll('#editColorPicker .color-dot').forEach(dot => {
    dot.addEventListener('click', () => {
        document.querySelectorAll('#editColorPicker .color-dot').forEach(d => d.classList.remove('selected'));
        dot.classList.add('selected');
        document.getElementById('editMemberColor').value = dot.dataset.color;
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
