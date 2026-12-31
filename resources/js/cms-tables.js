import DataTable from 'datatables.net-dt';
import { showSkeleton, tableSkeleton } from './loading-skeleton';

const indonesian = document.documentElement.lang === 'id';
const labels = indonesian ? {
    search: 'Cari di tabel',
    lengthMenu: '_MENU_ baris per halaman',
    info: '_START_–_END_ dari _TOTAL_ baris',
    infoEmpty: '0 baris',
    infoFiltered: '(dari _MAX_ baris)',
    emptyTable: 'Belum ada data',
    zeroRecords: 'Tidak ada hasil yang cocok',
    processing: 'Memuat data…',
    aria: { orderable: ': urutkan kolom', orderableReverse: ': balik urutan kolom', orderableRemove: ': hapus urutan kolom' },
    paginate: { previous: 'Sebelumnya', next: 'Berikutnya', first: 'Pertama', last: 'Terakhir' },
} : { search: 'Search table', paginate: { previous: 'Previous', next: 'Next', first: 'First', last: 'Last' } };

function sourceRows(table) {
    return Array.from(table.tBodies[0].rows).filter(row => !row.querySelector('td[colspan]'));
}

function readPage(table, draw) {
    return {
        draw,
        recordsTotal: Number(table.dataset.tableUnfiltered),
        recordsFiltered: Number(table.dataset.tableTotal),
        data: sourceRows(table).map(row => {
            const cells = Array.from(row.cells);
            return Object.assign(cells.map(cell => cell.innerHTML), {
                DT_RowClass: row.className,
                cellClasses: cells.map(cell => cell.className),
            });
        }),
    };
}

function requestPage(table, failure, clearLegacySearch, lifetime) {
    let request;
    lifetime.addEventListener('abort', () => request?.abort(), { once: true });
    return async ({ draw, start, length, order, search }, callback) => {
        request?.abort();
        request = new AbortController();
        const { signal } = request;
        const url = new URL(location.href);
        url.searchParams.set('page', String(Math.floor(start / length) + 1));
        url.searchParams.set('table_size', String(length));
        url.searchParams.delete('table_column');
        url.searchParams.delete('table_order');
        url.searchParams.delete('table_search');
        if (clearLegacySearch) url.searchParams.delete('search');
        if (search.value.trim()) url.searchParams.set('table_search', search.value.trim());
        if (order.length) {
            url.searchParams.set('table_column', String(order[0].column));
            url.searchParams.set('table_order', order[0].dir);
        }

        failure.hidden = true;
        table.setAttribute('aria-busy', 'true');
        const finishLoading = showSkeleton(table.parentElement, () => tableSkeleton(table, length), {
            signal, cover: table.tBodies[0],
        });
        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Warbun-Table': '1' },
                signal,
            });
            if (!response.ok) throw new Error();
            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updated = fragment.querySelector('table[data-table-total]');
            if (!updated) throw new Error();
            if (signal.aborted) return;

            history.replaceState(history.state, '', url);
            document.dispatchEvent(new Event('warbun:table-url'));
            callback(readPage(updated, draw));
        } catch {
            if (signal.aborted) return;
            failure.hidden = false;
            callback({ draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
        } finally {
            finishLoading();
            if (signal === request.signal) table.removeAttribute('aria-busy');
        }
    };
}

function mobileSort(api, headers, signal) {
    const label = document.createElement('label');
    label.className = 'cms-table-sort';
    label.textContent = indonesian ? 'Urutkan' : 'Sort';
    const select = document.createElement('select');
    select.add(new Option(indonesian ? 'Urutan awal' : 'Default order', ''));
    headers.forEach(({ title, orderable }, index) => {
        if (!orderable) return;
        select.add(new Option(`${title} ↑`, `${index}:asc`));
        select.add(new Option(`${title} ↓`, `${index}:desc`));
    });
    label.append(select);
    const sync = () => { select.value = api.order()[0]?.join(':') ?? ''; };
    select.addEventListener('change', () => {
        const [index, direction] = select.value.split(':');
        api.order(direction ? [[Number(index), direction]] : []).draw();
    });
    api.on('order', sync);
    sync();
    api.table().container().querySelector('.dt-layout-table').before(label);

    const table = api.table().node();
    if (table.classList.contains('responsive-records')) {
        const viewport = matchMedia('(max-width: 599px)');
        const headers = table.tHead.querySelectorAll('[tabindex="0"]');
        const updateTabStops = () => headers.forEach(header => { header.tabIndex = viewport.matches ? -1 : 0; });
        viewport.addEventListener('change', updateTabStops, { signal });
        updateTabStops();
    }
}

function enhance(table, root, signal) {
    const url = new URL(location.href);
    const paginated = table.hasAttribute('data-table-total');
    const editable = table.hasAttribute('data-table-editable');
    const headers = Array.from(table.tHead.rows[0].cells, heading => ({
        title: heading.textContent.trim(),
        orderable: heading.dataset.dtOrder !== 'disable',
    }));
    const empty = table.querySelector('tbody td[colspan]');
    const fallback = table.nextElementSibling;
    const preceding = table.previousElementSibling;
    const filters = preceding?.matches('[data-cms-table-filters]') ? preceding : null;
    const candidateSearch = root.querySelectorAll('form[method="get" i] input[name="search"]');
    const externalSearch = paginated && candidateSearch.length === 1 ? candidateSearch[0] : null;
    const compactLayout = table.classList.contains('record-table');
    const useLegacySearch = Boolean(externalSearch) || compactLayout;
    const legacySearch = useLegacySearch ? url.searchParams.get('search') : null;
    const searchValue = url.searchParams.get('table_search') ?? externalSearch?.value ?? legacySearch ?? '';
    const pageLength = paginated ? Number(table.dataset.tableLength) : 10;
    const columns = headers.map(({ orderable }) => ({ orderable, searchable: orderable }));
    const lengthMenu = paginated ? [10, 15, 20, 25, 30, 50, 100] : [10, 25, 50, 100];
    const failure = document.createElement('div');
    failure.className = 'cms-table-error ui-state ui-state-error';
    failure.hidden = true;
    const notice = document.createElement('p');
    notice.setAttribute('role', 'alert');
    notice.textContent = indonesian ? 'Tabel gagal dimuat.' : 'Could not load the table.';
    const retry = document.createElement('button');
    retry.className = 'button-secondary';
    retry.type = 'button';
    retry.textContent = indonesian ? 'Coba lagi' : 'Try again';
    failure.append(notice, retry);
    if (paginated) table.before(failure);
    empty?.parentElement.remove();

    const column = Number(url.searchParams.get('table_column'));
    const direction = url.searchParams.get('table_order');
    const order = paginated && columns[column]?.orderable && ['asc', 'desc'].includes(direction)
        ? [[column, direction]] : [];

    const api = new DataTable(table, {
        autoWidth: false,
        order,
        orderMulti: !paginated,
        columns,
        pageLength,
        lengthMenu,
        searching: !editable,
        paging: !editable,
        info: !editable,
        language: { ...labels, emptyTable: empty?.textContent.trim() || labels.emptyTable || 'No records' },
        layout: editable ? { topStart: null, topEnd: null, bottomStart: null, bottomEnd: null } : {
            topStart: filters,
            topEnd: externalSearch ? null : 'search',
            bottomStart: ['info', 'pageLength'],
            bottomEnd: { paging: { type: 'simple_numbers' } },
        },
        ...(paginated && {
            serverSide: true,
            processing: true,
            deferLoading: [Number(table.dataset.tableTotal), Number(table.dataset.tableUnfiltered)],
            displayStart: (Number(table.dataset.tablePage) - 1) * pageLength,
            search: { search: searchValue },
            searchDelay: 350,
            ajax: requestPage(table, failure, useLegacySearch, signal),
        }),
        createdRow(row, data, _index, cells) {
            cells.forEach((cell, index) => {
                if (data.cellClasses?.[index]) cell.className = data.cellClasses[index];
                if (table.classList.contains('responsive-records')) cell.dataset.columnLabel = headers[index].title;
            });
        },
    });

    if (fallback?.hasAttribute('data-table-fallback')) fallback.hidden = true;
    retry.addEventListener('click', () => api.ajax.reload(null, false));
    const search = externalSearch ?? api.table().container().querySelector('.dt-search input');
    if (search) search.maxLength = 150;
    const filterSearch = paginated ? root.querySelector('[data-preserve-table-search]') : null;
    if (filterSearch && search) {
        filterSearch.form.addEventListener('submit', () => {
            filterSearch.value = search.value.trim();
            filterSearch.disabled = filterSearch.value === '';
        });
    }
    if (externalSearch) {
        let timer;
        externalSearch.value = searchValue;
        externalSearch.setAttribute('aria-controls', table.id);
        externalSearch.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => api.search(externalSearch.value).draw(), 350);
        });
    }
    const count = root.querySelector('[data-cms-table-count]');
    if (count && paginated) {
        const format = new Intl.NumberFormat(document.documentElement.lang);
        api.on('draw', () => {
            if (failure.hidden) {
                count.textContent = count.dataset.cmsTableCount.replace('__COUNT__', format.format(api.page.info().recordsDisplay));
            }
        });
    }
    mobileSort(api, headers, signal);
    signal.addEventListener('abort', () => api.destroy(), { once: true });
}

export function mountCmsTables(root, signal) {
    root.querySelectorAll('[data-cms-table]').forEach(table => enhance(table, root, signal));
}
