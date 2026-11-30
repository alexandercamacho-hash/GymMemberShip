document.addEventListener('DOMContentLoaded', () => {
    const seed = JSON.parse(document.getElementById('monitorSeed').textContent);
    const hours = [];
    const now = new Date();
    for (let i = 23; i >= 0; i--) {
        const d = new Date(now.getTime() - i * 3600000);
        hours.push(String(d.getHours()).padStart(2, '0') + ':00');
    }
    const counts = hours.map((h) => seed.chart[h] || 0);
    const canvas = document.getElementById('failChart');
    let chart = null;

    if (canvas && window.Chart) {
        chart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: hours,
                datasets: [{
                    label: 'Failed log-ins',
                    data: counts,
                    backgroundColor: 'rgba(43,127,255,.75)',
                    borderColor: '#2b7fff',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: { ticks: { color: '#8fa2bd', maxTicksLimit: 12 }, grid: { color: '#1d2b40' } },
                    y: { beginAtZero: true, ticks: { color: '#8fa2bd', precision: 0 }, grid: { color: '#1d2b40' } }
                },
                plugins: { legend: { labels: { color: '#e8eef7' } } }
            }
        });
    }

    const cell = (text) => {
        const td = document.createElement('td');
        td.textContent = text === null || text === undefined || text === '' ? '—' : String(text);
        return td;
    };
    const row = (values) => {
        const tr = document.createElement('tr');
        values.forEach((value) => tr.appendChild(cell(value)));
        return tr;
    };
    const fill = (id, rows) => {
        const tbody = document.getElementById(id);
        if (!tbody) return;
        tbody.replaceChildren();
        if (!rows.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = id === 'eventRows' ? 7 : (id === 'flagRows' ? 5 : 4);
            td.className = 'text-center text-secondary';
            td.textContent = 'No records.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }
        rows.forEach((r) => tbody.appendChild(row(r)));
    };

    const refresh = () => {
        const params = new URLSearchParams(window.location.search);
        params.set('ajax', '1');
        fetch('monitor_data.php?' + params.toString(), { credentials: 'same-origin', cache: 'no-store' })
            .then((response) => response.status === 200 ? response.json() : null)
            .then((data) => {
                if (!data || data.error) return;

                Object.entries(data.summary).forEach(([key, value]) => {
                    const el = document.querySelector('[data-summary="' + key + '"]');
                    if (el) el.textContent = value;
                });
                if (chart) {
                    chart.data.datasets[0].data = hours.map((h) => data.chart[h] || 0);
                    chart.update();
                }
                fill('ipRows', data.ips.map((r) => [r.ip_address, r.failures, r.usernames, r.blocked ? 'Yes' : 'No']));
                fill('flagRows', data.flags.map((r) => [r.severity, r.pattern, r.target, r.details, r.flag_date]));
                fill('eventRows', data.events.map((r) => [
                    r.created_at, r.event_type, r.username_typed, r.user_id, r.ip_address, r.user_agent, r.details
                ]));
                const note = document.getElementById('refreshNote');
                if (note) note.textContent = 'Auto-refreshed at ' + new Date().toLocaleTimeString();
            })
            .catch(() => {});
    };

    setInterval(refresh, 60000);
});
