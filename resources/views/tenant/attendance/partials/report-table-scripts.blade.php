<script>
window.attExportTableCsv = function(tableSelector, filename) {
    const table = document.querySelector(tableSelector);
    if (!table) return;

    const sanitizeCell = (raw) => {
        const cleaned = raw.replace(/\s+/g, ' ').trim();
        const safe = /^[=+\-@\t\r]/.test(cleaned) ? "'" + cleaned : cleaned;
        return '"' + safe.replace(/"/g, '""') + '"';
    };

    const rows = Array.from(table.querySelectorAll('tr')).filter(tr => {
        if (tr.classList.contains('d-none')) return false;
        if (tr.dataset.exportSkip === '1') return false;
        return true;
    });

    const lines = rows.map(tr => {
        const cells = Array.from(tr.querySelectorAll('th, td'))
            .filter(cell => !cell.classList.contains('att-no-export'));
        return cells.map(cell => sanitizeCell(cell.dataset.exportValue ?? cell.innerText)).join(',');
    });

    const blob = new Blob(["\uFEFF" + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
};
</script>
