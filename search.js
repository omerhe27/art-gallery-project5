const $ = id => document.getElementById(id);
const form = $('artForm'), modal = $('previewModal');
const boxes = () => [...document.querySelectorAll('input[name="ids[]"]')];

$('toggleAdd').addEventListener('click', () => {
    if (form.elements.action.value === 'update') location.href = 'search.php';
    else form.hidden = !form.hidden;
});

document.querySelector('tbody').addEventListener('click', e => {
    if (!e.target.classList.contains('view-btn')) return;
    const d = e.target.closest('tr').dataset;
    $('modalTitle').textContent = d.title;
    $('modalImage').src = d.image;
    $('modalImage').alt = d.title;
    $('modalInfo').textContent = `Artist: ${d.artist} | Year: ${d.year} | Subject: ${d.subject} | Genre: ${d.genre}`;
    modal.hidden = false;
});
$('closeModal').addEventListener('click', () => modal.hidden = true);
modal.addEventListener('click', e => { if (e.target === modal) modal.hidden = true; });

$('selectAll').addEventListener('change', e => boxes().forEach(b => b.checked = e.target.checked));

$('bulkForm').addEventListener('submit', e => {
    if (e.submitter && e.submitter.name === 'delete_id') {
        if (!confirm('Delete this artwork?')) e.preventDefault();
        return;
    }
    if ($('bulkAction').value !== 'delete' || !boxes().some(b => b.checked)) {
        e.preventDefault();
        alert('Choose "Delete Selected" and check at least one painting.');
    } else if (!confirm('Delete the selected artworks?')) {
        e.preventDefault();
    }
});
