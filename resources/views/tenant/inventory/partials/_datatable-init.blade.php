<script>
window.initInventoryDataTable = function (tableSelector, options = {}) {
    const tableEl = document.querySelector(tableSelector);
    if (!tableEl || typeof window.DataTable === 'undefined') {
        return null;
    }

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const titleEl = document.createElement('h5');
    titleEl.classList.add('card-title', 'mb-0', 'text-md-start', 'text-center', 'pb-md-0', 'pb-2');
    titleEl.innerHTML = escapeHtml(options.title || '') + (options.count !== undefined
        ? ' <span class="badge bg-label-primary rounded-pill ms-1">' + Number(options.count) + '</span>'
        : '');

    return new window.DataTable(tableEl, {
        ordering: options.ordering !== undefined ? options.ordering : true,
        order: options.order || [],
        pageLength: options.pageLength || 15,
        lengthMenu: [10, 15, 25, 50, 100],
        columnDefs: [
            { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
            ...(options.columnDefs || []),
        ],
        layout: {
            top2Start: {
                rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3',
                features: [titleEl]
            },
            topStart: {
                rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
                features: [{ pageLength: { menu: [10, 15, 25, 50, 100], text: '_MENU_' } }]
            },
            topEnd: { search: { placeholder: options.searchPlaceholder || @json(__('inventory.labels.search_placeholder')) } },
            bottomStart: { rowClass: 'row mx-3 justify-content-between', features: ['info'] },
            bottomEnd: 'paging'
        },
        language: {
            paginate: {
                next: '<i class="icon-base ti tabler-chevron-right scaleX-n1-rtl icon-18px"></i>',
                previous: '<i class="icon-base ti tabler-chevron-left scaleX-n1-rtl icon-18px"></i>',
                first: '<i class="icon-base ti tabler-chevrons-left scaleX-n1-rtl icon-18px"></i>',
                last: '<i class="icon-base ti tabler-chevrons-right scaleX-n1-rtl icon-18px"></i>'
            }
        },
        responsive: {
            details: {
                type: 'column',
                target: 0,
                renderer: function (_api, _rowIdx, columns) {
                    const hiddenCols = columns.filter((col) => col.hidden && col.title !== '');
                    if (!hiddenCols.length) return false;
                    const rowsHtml = hiddenCols.map((col) => `
                        <tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                            <td class="fw-semibold text-muted">${escapeHtml(col.title)}:</td>
                            <td>${col.data}</td>
                        </tr>`).join('');
                    const div = document.createElement('div');
                    div.classList.add('table-responsive');
                    div.innerHTML = `<table class="table table-sm datatables-basic mb-0"><tbody>${rowsHtml}</tbody></table>`;
                    return div;
                }
            }
        }
    });
};
</script>
