<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/ChoreModel.php';
require_once __DIR__ . '/../models/CategoryModel.php';

$pageTitle  = 'Chores';
$activePage = 'chores';

$choreModel    = new ChoreModel();
$categoryModel = new CategoryModel();

// ---- Handle POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title      = trim($_POST['title'] ?? '');
        $desc       = trim($_POST['description'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;

        if ($title) {
            $choreModel->create($title, $desc, $categoryId);
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Chore \"$title\" added!"];
        } else {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Chore title is required.'];
        }
        header('Location: chores.php'); exit;
    }

    if ($action === 'edit') {
        $id         = (int)($_POST['id'] ?? 0);
        $title      = trim($_POST['title'] ?? '');
        $desc       = trim($_POST['description'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;

        if ($id && $title) {
            $choreModel->update($id, $title, $desc, $categoryId);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Chore updated!'];
        }
        header('Location: chores.php'); exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $choreModel->delete($id);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Chore deleted (and all its assignments).'];
        }
        header('Location: chores.php'); exit;
    }
}

$chores     = $choreModel->getAll();
$categories = $categoryModel->getAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>🧹 Chores</h1>
        <p>Manage the chore library used for assignments.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('createChoreModal')">+ Add Chore</button>
</div>

<div class="card">
    <div class="card-header">
        <h2>All Chores <span class="badge badge-purple"><?= count($chores) ?></span></h2>
    </div>
    <?php if (empty($chores)): ?>
        <div class="empty-state">
            <div class="empty-icon">🧹</div>
            <p>No chores yet. Add some!</p>
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Chore</th>
                    <th>Description</th>
                    <th>Category</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($chores as $i => $c): ?>
                <tr>
                    <td class="text-muted"><?= $i + 1 ?></td>
                    <td style="font-weight:600;"><?= htmlspecialchars($c['title']) ?></td>
                    <td class="text-muted"><?= htmlspecialchars($c['description'] ?? '—') ?></td>
                    <td>
                        <?php if ($c['category_name']): ?>
                            <span class="badge badge-purple"><?= htmlspecialchars($c['category_icon']) ?> <?= htmlspecialchars($c['category_name']) ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="flex-gap">
                            <button class="btn btn-outline btn-sm"
                                onclick="openChoreEdit(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['title'])) ?>', '<?= htmlspecialchars(addslashes($c['description'] ?? '')) ?>', <?= (int)($c['category_id'] ?? 0) ?>)">
                                ✏️ Edit
                            </button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this chore? All assignments will also be removed.')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">🗑 Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- CREATE MODAL -->
<div class="modal-overlay" id="createChoreModal">
    <div class="modal">
        <h3>➕ Add New Chore</h3>
        <form method="POST">
            <input type="hidden" name="action" value="create">
            <div class="form-group">
                <label>Chore Title *</label>
                <input type="text" name="title" placeholder="e.g. Sweep the living room" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" placeholder="Optional details or instructions..."></textarea>
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category_id">
                    <option value="">-- No Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['icon']) ?> <?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Add Chore</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('createChoreModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editChoreModal">
    <div class="modal">
        <h3>✏️ Edit Chore</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editChoreIdField">
            <div class="form-group">
                <label>Chore Title *</label>
                <input type="text" name="title" id="editChoreTitleField" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="editChoreDescField"></textarea>
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category_id" id="editChoreCatField">
                    <option value="">-- No Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['icon']) ?> <?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('editChoreModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openChoreEdit(id, title, desc, catId) {
    document.getElementById('editChoreIdField').value    = id;
    document.getElementById('editChoreTitleField').value = title;
    document.getElementById('editChoreDescField').value  = desc;
    document.getElementById('editChoreCatField').value   = catId;
    openModal('editChoreModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
