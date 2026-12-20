<script>
document.addEventListener('click', function (e) {
    const badge = e.target.closest('.tag-badge');
    if (!badge) return;

    const checkbox = badge.querySelector('input[type="checkbox"]');
    if (!checkbox) return;

    const checkedCount = document.querySelectorAll('.tag-badge input:checked').length;

    // Limit to 5
    if (!checkbox.checked && checkedCount >= 5) {
        return;
    }

    checkbox.checked = !checkbox.checked;
    badge.classList.toggle('active', checkbox.checked);
});
</script>