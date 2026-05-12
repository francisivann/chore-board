<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/AssignmentModel.php';
require_once __DIR__ . '/../models/MemberModel.php';
require_once __DIR__ . '/../models/ChoreModel.php';

$pageTitle  = 'Assignments';
$activePage = 'assignments';

$assignModel = new AssignmentModel();
$memberModel = new MemberModel();
$choreModel  = new ChoreModel();

$selectedDate = $_GET['date'] ?? date('Y-m-d');

// ---- Handle POST actions ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $choreId  = (int)($_POST['chore_id']  ?? 0);
        $memberId = (int)($_POST['member_id'] ?? 0);
        $date     = trim($_POST['assigned_date'] ?? '');
        $notes    = trim($_POST['notes'] ?? '');

        if ($choreId && $memberId && $date) {
            $assignModel->create($choreId, $memberId, $date, $notes);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Assignment created successfully!'];
        } else {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Please fill in all required fields.'];
        }
        header("Location: assignments.php?date=$date");
        exit;
    }

    if ($action === 'edit') {
        $id       = (int)($_POST['id'] ?? 0);
        $choreId  = (int)($_POST['chore_id']  ?? 0);
        $memberId = (int)($_POST['member_id'] ?? 0);
        $date     = trim($_POST['assigned_date'] ?? '');
        $notes    = trim($_POST['notes'] ?? '');

        if ($id && $choreId && $memberId && $date) {
            $assignModel->update($id, $choreId, $memberId, $date, $notes);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Assignment updated!'];
        }
        header("Location: assignments.php?date=$date");
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $assignModel->delete($id);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Assignment deleted.'];
        }
        header("Location: assignments.php?date=$selectedDate");
        exit;
    }
}

$assignments = $assignModel->getByDate($selectedDate);
$summary     = $assignModel->getSummaryByDate($selectedDate);
$members     = $memberModel->getAll();
$chores      = $choreModel->getAll();

// Group by member
$byMember = [];
foreach ($assignments as $a) {
    $byMember[$a['member_name']][] = $a;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>📅 Assignments</h1>
        <p>Manage who does what and when.</p>
    </div>
    <div class="flex-gap">
        <!-- Date Navigator -->
        <div class="date-nav">
            <button class="date-nav-btn" id="prevDay" title="Previous day">‹</button>
            <input type="date" id="dateInput" value="<?= htmlspecialchars($selectedDate) ?>">
            <button class="date-nav-btn" id="nextDay" title="Next day">›</button>
        </div>
        <button class="btn btn-primary" onclick="openModal('createModal')">+ Assign Chore</button>
    </div>
</div>

<!-- Day Summary -->
<div class="stat-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px;">
    <div class="stat-card purple"><div class="stat-label">Total</div><div class="stat-value"><?= (int)($summary['total']??0) ?></div></div>
    <div class="stat-card green"><div class="stat-label">Done</div><div class="stat-value"><?= (int)($summary['done']??0) ?></div></div>
    <div class="stat-card amber"><div class="stat-label">Pending</div><div class="stat-value"><?= (int)($summary['pending']??0) ?></div></div>
    <div class="stat-card red"><div class="stat-label">Skipped</div><div class="stat-value"><?= (int)($summary['skipped']??0) ?></div></div>
</div>

<!-- Board View -->
<?php if (empty($assignments)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <p>No assignments for <strong><?= date('F j, Y', strtotime($selectedDate)) ?></strong>.</p>
            <button class="btn btn-primary mt-2" onclick="openModal('createModal')" style="margin-top:16px;">+ Create First Assignment</button>
        </div>
    </div>
<?php else: ?>
    <?php foreach ($byMember as $memberName => $tasks): 
        $first = $tasks[0];
    ?>
    <div style="margin-bottom:24px;">
        <div class="flex-gap" style="margin-bottom:12px;">
            <div class="avatar" style="background:<?= htmlspecialchars($first['avatar_color']) ?>"><?= strtoupper(substr($memberName,0,1)) ?></div>
            <span class="section-title" style="margin:0;"><?= htmlspecialchars($memberName) ?></span>
            <span class="badge badge-purple"><?= count($tasks) ?> chore<?= count($tasks)>1?'s':'' ?></span>
        </div>
        <div class="board-grid">
            <?php foreach ($tasks as $a): ?>
            <div class="chore-card <?= $a['status'] ?>">
                <div class="chore-card-top">
                    <span class="chore-category"><?= htmlspecialchars($a['category_icon'] ?? '🧹') ?> <?= htmlspecialchars($a['category_name'] ?? 'General') ?></span>
                    <span class="badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span>
                </div>
                <div class="chore-title"><?= htmlspecialchars($a['chore_title']) ?></div>
                <?php if ($a['chore_desc']): ?>
                    <div class="chore-desc"><?= htmlspecialchars($a['chore_desc']) ?></div>
                <?php endif; ?>
                <?php if ($a['notes']): ?>
                    <div class="text-muted" style="font-size:12px;margin-bottom:10px;">📝 <?= htmlspecialchars($a['notes']) ?></div>
                <?php endif; ?>
                <div class="chore-footer">
                    <div class="status-actions">
                        <?php if ($a['status'] !== 'done'): ?>
                            <button class="btn btn-success btn-sm status-btn" data-id="<?= $a['id'] ?>" data-status="done">✔ Done</button>
                        <?php endif; ?>
                        <?php if ($a['status'] !== 'skipped'): ?>
                            <button class="btn btn-outline btn-sm status-btn" data-id="<?= $a['id'] ?>" data-status="skipped">✕ Skip</button>
                        <?php endif; ?>
                        <?php if ($a['status'] !== 'pending'): ?>
                            <button class="btn btn-outline btn-sm status-btn" data-id="<?= $a['id'] ?>" data-status="pending">↺ Reset</button>
                        <?php endif; ?>
                    </div>
                    <div class="flex-gap">
                        <button class="btn btn-outline btn-sm"
                            onclick="openEditModal(<?= $a['id'] ?>, <?= $a['chore_id'] ?>, <?= $a['member_id'] ?>, '<?= htmlspecialchars($a['assigned_date']) ?>', '<?= htmlspecialchars(addslashes($a['notes'] ?? '')) ?>')">
                            ✏️
                        </button>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"
                                data-confirm="Delete this assignment?" onclick="return confirm('Delete this assignment?')">🗑</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<!-- ======== CREATE MODAL ======== -->
<div class="modal-overlay" id="createModal">
    <div class="modal">
        <h3>➕ Assign a Chore</h3>
        <form method="POST">
            <input type="hidden" name="action" value="create">
            <div class="form-row">
                <div class="form-group">
                    <label>Chore *</label>
                    <select name="chore_id" required>
                        <option value="">-- Select Chore --</option>
                        <?php foreach ($chores as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['category_icon'] ?? '') ?> <?= htmlspecialchars($c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Member *</label>
                    <select name="member_id" required>
                        <option value="">-- Select Member --</option>
                        <?php foreach ($members as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Date *</label>
                <input type="date" name="assigned_date" value="<?= htmlspecialchars($selectedDate) ?>" required>
            </div>
            <div class="form-group">
                <label>Notes (optional)</label>
                <textarea name="notes" placeholder="Any special instructions..."></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Assign</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('createModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- ======== EDIT MODAL ======== -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <h3>✏️ Edit Assignment</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="form-row">
                <div class="form-group">
                    <label>Chore *</label>
                    <select name="chore_id" id="editChoreId" required>
                        <?php foreach ($chores as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['category_icon'] ?? '') ?> <?= htmlspecialchars($c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Member *</label>
                    <select name="member_id" id="editMemberId" required>
                        <?php foreach ($members as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Date *</label>
                <input type="date" name="assigned_date" id="editDate" required>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" id="editNotes"></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(id, choreId, memberId, date, notes) {
    document.getElementById('editId').value       = id;
    document.getElementById('editChoreId').value  = choreId;
    document.getElementById('editMemberId').value = memberId;
    document.getElementById('editDate').value     = date;
    document.getElementById('editNotes').value    = notes;
    openModal('editModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
