(() => {
    'use strict';

    const money = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const rupiah = (value) => `Rp ${money.format(value)}`;

    const menuButton = document.querySelector('[data-menu-open]');
    const overlay = document.querySelector('[data-menu-close]');
    const closeMenu = () => {
        if (!document.body.classList.contains('menu-open')) return;
        document.body.classList.remove('menu-open');
        menuButton?.setAttribute('aria-expanded', 'false');
        if (overlay) overlay.hidden = true;
        if (window.matchMedia('(max-width: 730px)').matches) menuButton?.focus();
    };

    menuButton?.addEventListener('click', () => {
        if (document.body.classList.contains('menu-open')) {
            closeMenu();
            return;
        }
        document.body.classList.add('menu-open');
        menuButton.setAttribute('aria-expanded', 'true');
        if (overlay) overlay.hidden = false;
        document.querySelector('#sidebar nav a.active')?.focus();
    });
    overlay?.addEventListener('click', closeMenu);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeMenu();
    });
    window.matchMedia('(max-width: 730px)').addEventListener('change', (event) => {
        if (!event.matches) closeMenu();
    });

    document.querySelectorAll('[data-auto-submit]').forEach((input) => {
        input.addEventListener('change', () => {
            if (input.value) input.form.requestSubmit();
        });
    });
    document.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.addEventListener('click', () => button.closest('.flash')?.remove());
    });
    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    const reconciliation = document.querySelector('[data-reconciliation]');
    if (reconciliation) {
        const statement = reconciliation.querySelector('[name="statement"]');
        const update = () => {
            const matched = [...reconciliation.querySelectorAll('[data-net]:checked')]
                .reduce((total, line) => total + Number(line.dataset.net), Number(reconciliation.dataset.opening));
            reconciliation.querySelector('[data-cleared-balance]').textContent = rupiah(matched);
            reconciliation.querySelector('[data-cleared-difference]').textContent = statement.value === '' ? '—' : rupiah(Number(statement.value) - matched);
        };
        reconciliation.addEventListener('input', update);
        update();
    }

    const expenseMethod = document.querySelector('select[name="method"]');
    if (expenseMethod) {
        const cash = document.querySelector('[data-expense-cash]');
        const due = document.querySelector('[data-expense-due]');
        const updateExpense = () => {
            const payable = expenseMethod.value === 'payable';
            cash.hidden = payable;
            due.hidden = !payable;
            cash.querySelector('select').required = !payable;
            due.querySelector('input').required = payable;
        };
        expenseMethod.addEventListener('change', updateExpense);
        updateExpense();
    }

    document.querySelectorAll('[data-lines]').forEach((editor) => {
        const list = editor.querySelector('[data-line-list]');
        const template = editor.querySelector('[data-line-template]');
        const addButton = editor.querySelector('[data-add-line]');
        const min = Number(editor.dataset.min || 1);
        const max = Number(editor.dataset.max || 30);
        const value = (line, name) => Number(line.querySelector(`[name="${name}[]"]`)?.value || 0);
        const update = () => {
            const lines = [...list.querySelectorAll('[data-line]')];
            addButton.disabled = lines.length >= max;
            lines.forEach((line) => { line.querySelector('[data-remove-line]').disabled = lines.length <= min; });
            const invoiceTotal = editor.querySelector('[data-invoice-total]');
            if (invoiceTotal) {
                const total = lines.reduce((sum, line) => {
                    const base = value(line, 'price') * value(line, 'quantity');
                    return sum + base + Math.round(base * Math.round(value(line, 'rate') * 100) / 10000);
                }, 0);
                invoiceTotal.textContent = rupiah(total);
            }
            const debitTotal = editor.querySelector('[data-debit-total]');
            if (debitTotal) {
                debitTotal.textContent = rupiah(lines.reduce((sum, line) => sum + value(line, 'debit'), 0));
                editor.querySelector('[data-credit-total]').textContent = rupiah(lines.reduce((sum, line) => sum + value(line, 'credit'), 0));
            }
        };
        addButton.addEventListener('click', () => {
            if (list.childElementCount >= max) return;
            list.append(template.content.cloneNode(true));
            list.lastElementChild.querySelector('input, select')?.focus();
            update();
        });
        list.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-remove-line]');
            if (!remove || list.childElementCount <= min) return;
            const line = remove.closest('[data-line]');
            const neighbor = line.nextElementSibling || line.previousElementSibling;
            line.remove();
            neighbor?.querySelector('input, select')?.focus();
            update();
        });
        list.addEventListener('input', update);
        update();
    });

    // Expose each column heading beside its value when a table becomes a mobile list.
    document.querySelectorAll('th.actions-col').forEach((heading) => {
        if (heading.closest('.recent-panel')) return;
        const table = heading.closest('table');
        const labels = [...table.tHead.rows[0].cells].map((cell) => cell.textContent.trim());
        for (const row of table.tBodies[0].rows) {
            [...row.cells].forEach((cell, index) => { cell.dataset.column = labels[index] || ''; });
        }
        table.parentElement.classList.add('action-table');
    });

    const finder = document.querySelector('.finder');
    if (finder) {
        const field = finder.querySelector('input');
        const menu = finder.querySelector('[data-nav-results]');
        document.querySelectorAll('.sidebar-nav a').forEach((link) => {
            const item = link.cloneNode(true);
            item.removeAttribute('aria-current');
            menu.append(item);
        });
        const links = [...finder.querySelectorAll('a')];
        function filterResults() {
            const query = field.value.trim();
            links.forEach((link) => {
                if (link.hasAttribute('data-lookup')) {
                    link.hidden = !query;
                    const url = new URL(link.href);
                    url.searchParams.set('q', query);
                    link.href = url.href;
                    link.querySelector('strong').textContent = query;
                } else {
                    link.hidden = !link.textContent.toLowerCase().includes(query.toLowerCase());
                }
            });
            finder.querySelector('.finder-results').scrollTop = 0;
        }
        function openFinder() {
            field.value = '';
            filterResults();
            finder.showModal();
            field.focus();
        }
        document.querySelector('[data-find]').addEventListener('click', openFinder);
        document.addEventListener('keydown', (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                if (finder.open) finder.close();
                else openFinder();
            }
        });
        field.addEventListener('input', filterResults);
        finder.addEventListener('keydown', (event) => {
            const visible = links.filter((link) => !link.hidden);
            const position = visible.indexOf(document.activeElement);
            if (event.key === 'Enter' && event.target === field) {
                event.preventDefault();
                (visible.find((link) => !link.hasAttribute('data-lookup')) || visible[0])?.click();
            }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                const index = position + (event.key === 'ArrowDown' ? 1 : -1);
                (visible[index] || field).focus();
            }
        });
    }
    const reportMenu = document.querySelector('.report-menu');
    if (reportMenu) {
        document.addEventListener('click', (event) => {
            if (!reportMenu.contains(event.target)) reportMenu.open = false;
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') reportMenu.open = false;
        });
    }

    const donut = document.querySelector('[data-parts]');
    if (donut) {
        const values = JSON.parse(donut.dataset.parts).filter((value) => value >= 0);
        const total = values.reduce((sum, value) => sum + value, 0);
        const colors = ['#285be0', '#31b7aa', '#f2a452'];
        if (total > 0) {
            const active = values.filter((value) => value > 0).length;
            let start = 0;
            const slices = [];
            values.forEach((value, index) => {
                const sweep = value / total * 360;
                if (!sweep) return;
                const gap = active > 1 ? Math.min(sweep / 4, 2) : 0;
                slices.push(`${colors[index]} ${start + gap / 2}deg ${start + sweep - gap / 2}deg`);
                if (gap > 0) slices.push(`#ffffff ${start + sweep - gap / 2}deg ${start + sweep + gap / 2}deg`);
                start += sweep;
            });
            donut.style.background = `conic-gradient(from 0deg, ${slices.join(', ')})`;
        }
    }

    const canvas = document.getElementById('financeChart');
    if (!canvas) return;
    const series = JSON.parse(canvas.dataset.series);
    const context = canvas.getContext('2d');
    const tooltip = canvas.parentElement.querySelector('.chart-tooltip');
    const compact = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    let pairs, step, ceiling, floor;
    const primary = document.querySelector('[data-primary]');
    const secondary = document.querySelector('[data-secondary]');
    function choosePlot(cash) {
        primary.textContent = cash ? 'Kas masuk' : 'Pendapatan';
        secondary.textContent = cash ? 'Kas keluar' : 'Beban usaha';
        pairs = cash ? [series.cashIn, series.cashOut] : [series.revenue, series.expense];
        const values = pairs.flat();
        const magnitude = Math.max(...values, 0) - Math.min(...values, 0);
        const rawStep = Math.max(magnitude / 5, 1);
        const power = 10 ** Math.floor(Math.log10(rawStep));
        step = ([1, 2, 2.5, 5, 10].find((item) => item >= rawStep / power) || 10) * power;
        ceiling = magnitude ? Math.max(step, Math.ceil(Math.max(...values) / step) * step) : 4;
        floor = Math.min(0, Math.floor(Math.min(...values) / step) * step);
        hovered = -1;
        tooltip.hidden = true;
        renderChart();
    }
    let hovered = -1;
    let chartBounds = { left: 0, column: 0, right: 0 };

    function renderChart() {
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        if (!width || !height || !context) return;
        const ratio = window.devicePixelRatio || 1;
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.font = '11px "Segoe UI", sans-serif';
        const ticks = [];
        for (let tick = floor; tick <= ceiling + step / 10; tick += step) ticks.push(tick);
        const left = Math.ceil(Math.max(...ticks.map((tick) => context.measureText(tick ? `Rp ${compact.format(tick)}` : 'Rp 0').width))) + 9;
        const right = width - 5;
        const top = 10;
        const bottom = height - 22;
        const column = (right - left) / series.labels.length;
        chartBounds = { left, column, right };
        const y = (value) => bottom - (value - floor) / (ceiling - floor) * (bottom - top);
        context.textBaseline = 'middle';
        for (const tick of ticks) {
            const row = Math.round(y(tick)) + .5;
            context.strokeStyle = tick === 0 ? '#e4e3ee' : '#efedf5';
            context.beginPath();
            context.moveTo(left, row);
            context.lineTo(right, row);
            context.stroke();
            context.fillStyle = '#6e7088';
            context.textAlign = 'right';
            context.fillText(tick ? `Rp ${compact.format(tick)}` : 'Rp 0', left - 7, row);
        }

        const barWidth = Math.max(5, Math.min(28, column * .28));
        const barGap = Math.min(5, column * .07);

        series.labels.forEach((label, index) => {
            const x = left + column * (index + .5);
            if (hovered === index) {
                context.fillStyle = '#285be011';
                context.fillRect(x - column / 2 + 2, top, column - 4, bottom - top);
            }
            pairs.forEach((data, part) => {
                if (data[index] === 0) return;
                const tip = y(data[index]);
                const zero = y(0);
                const barHeight = Math.abs(tip - zero);
                const radius = Math.min(4, barHeight / 2, barWidth / 2);
                context.fillStyle = part ? '#a7c5fb' : '#285be0';
                context.beginPath();
                context.roundRect(x + (part ? barGap / 2 : -barWidth - barGap / 2), Math.min(tip, zero), barWidth, barHeight,
                    data[index] >= 0 ? [radius, radius, 0, 0] : [0, 0, radius, radius]);
                context.fill();
            });
            context.textAlign = 'center';
            context.fillStyle = '#666981';
            context.fillText(label, x, height - 9);
        });
    }

    const buttons = document.querySelectorAll('[data-plot]');
    buttons.forEach((button) => button.addEventListener('click', () => {
        buttons.forEach((option) => option.setAttribute('aria-pressed', String(button === option)));
        choosePlot(button.dataset.plot === 'cash');
    }));
    choosePlot(false);
    new ResizeObserver(renderChart).observe(canvas);
    canvas.addEventListener('pointermove', (event) => {
        const { left, right, column } = chartBounds;
        const x = event.clientX - canvas.getBoundingClientRect().left;
        const index = x >= left && x < right ? Math.floor((x - left) / column) : -1;
        if (index === hovered) return;
        hovered = index;
        tooltip.hidden = index < 0;
        if (index >= 0) {
            tooltip.textContent = `${series.labels[index]}\n${primary.textContent} ${rupiah(pairs[0][index])}\n${secondary.textContent} ${rupiah(pairs[1][index])}`;
        }
        renderChart();
    });
    canvas.addEventListener('pointerleave', () => {
        hovered = -1;
        tooltip.hidden = true;
        renderChart();
    });
})();
