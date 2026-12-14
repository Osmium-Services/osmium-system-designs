// System Designs: start and end live planner sessions. Rows come from the page as data attributes; the links are built here from the site's own address.
(function () {
    const config = window.OsmiumSystemDesigns;
    const box = document.getElementById('liveSessions');
    const start = document.getElementById('liveStart');
    if (!config || !box || !start) return;

    const body = box.querySelector('tbody');
    const link = (param, token) => location.origin + '/system-builder/?' + param + '=' + token;

    async function call(fields) {
        const form = new FormData();
        form.append('csrf_token', window.csrfToken);
        for (const [key, value] of Object.entries(fields)) form.append(key, value);
        const response = await fetch(config.actionUrl, { method: 'POST', body: form });
        return response.json();
    }

    function field(label, url) {
        const group = document.createElement('div');
        group.className = 'input-group input-group-sm mb-1';
        const text = document.createElement('span');
        text.className = 'input-group-text';
        text.style.minWidth = '5.5rem';
        text.textContent = label;
        const input = document.createElement('input');
        input.className = 'form-control';
        input.readOnly = true;
        input.value = url;
        input.addEventListener('focus', () => input.select());
        const copy = document.createElement('button');
        copy.type = 'button';
        copy.className = 'btn btn-outline-secondary';
        copy.textContent = 'Copy';
        copy.addEventListener('click', async () => {
            try { await navigator.clipboard.writeText(url); } catch (e) { input.select(); document.execCommand('copy'); }
            copy.textContent = 'Copied';
            setTimeout(() => { copy.textContent = 'Copy'; }, 1500);
        });
        group.append(text, input, copy);
        return group;
    }

    function fill(row) {
        const cell = document.createElement('td');
        const title = document.createElement('div');
        title.className = 'mb-2';
        const name = document.createElement('strong');
        name.textContent = row.dataset.label || 'No name';
        const started = document.createElement('small');
        started.className = 'text-muted ms-2';
        started.textContent = 'Started ' + row.dataset.started;
        title.append(name, started);
        cell.append(title, field('Customer', link('watch', row.dataset.viewer)), field('Staff', link('live', row.dataset.editor)));
        const actions = document.createElement('td');
        actions.className = 'text-end text-nowrap';
        const open = document.createElement('a');
        open.className = 'btn btn-sm btn-primary me-1';
        open.target = '_blank';
        open.rel = 'noopener';
        open.href = link('live', row.dataset.editor);
        open.textContent = 'Open planner';
        const end = document.createElement('button');
        end.type = 'button';
        end.className = 'btn btn-sm btn-outline-danger';
        end.textContent = 'End session';
        end.addEventListener('click', async () => {
            end.disabled = true;
            const result = await call({ action: 'end', id: row.dataset.session });
            if (!result.success) { end.disabled = false; return; }
            row.remove();
            if (!body.children.length) box.hidden = true;
        });
        actions.append(open, end);
        row.replaceChildren(cell, actions);
    }

    body.querySelectorAll('tr').forEach(fill);

    start.addEventListener('click', async () => {
        start.disabled = true;
        try {
            const result = await call({ action: 'start', label: document.getElementById('liveLabel').value });
            if (!result.success) throw new Error(result.error || 'Failed');
            window.location.reload(); // the saved row carries the id that ends it
        } catch (error) {
            start.disabled = false;
            start.textContent = 'Could not start, try again';
        }
    });
})();
