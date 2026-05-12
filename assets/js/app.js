// ============================================================
// ChoreBoard — app.js
// ============================================================

// Flash auto-dismiss
document.querySelectorAll('.flash').forEach(el => {
    setTimeout(() => el.remove(), 4000);
});

// Modal helpers
function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
}
function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
}
// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => {
        if (e.target === overlay) overlay.classList.remove('open');
    });
});

// Color picker
document.querySelectorAll('.color-dot').forEach(dot => {
    dot.addEventListener('click', () => {
        const group = dot.closest('.color-picker');
        group.querySelectorAll('.color-dot').forEach(d => d.classList.remove('selected'));
        dot.classList.add('selected');
        const input = group.nextElementSibling;
        if (input && input.type === 'hidden') input.value = dot.dataset.color;
    });
});

// Confirm delete
document.querySelectorAll('[data-confirm]').forEach(btn => {
    btn.addEventListener('click', e => {
        if (!confirm(btn.dataset.confirm)) e.preventDefault();
    });
});

// Date navigator arrows
const dateInput = document.getElementById('dateInput');
if (dateInput) {
    document.getElementById('prevDay')?.addEventListener('click', () => shiftDate(-1));
    document.getElementById('nextDay')?.addEventListener('click', () => shiftDate(1));
    dateInput.addEventListener('change', () => {
        const url = new URL(window.location);
        url.searchParams.set('date', dateInput.value);
        window.location = url;
    });
}

function shiftDate(delta) {
    const d = new Date(dateInput.value + 'T00:00:00');
    d.setDate(d.getDate() + delta);
    const shifted = d.toISOString().split('T')[0];
    const url = new URL(window.location);
    url.searchParams.set('date', shifted);
    window.location = url;
}

// Quick status update via fetch
document.querySelectorAll('.status-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        const { id, status } = btn.dataset;
        const res = await fetch('/chore-board/api/update_status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: parseInt(id), status })
        });
        const data = await res.json();
        if (data.success) {
            location.reload();
        } else {
            alert('Failed to update status.');
        }
    });
});
