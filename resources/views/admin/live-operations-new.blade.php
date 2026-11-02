@extends('layouts.admin')

@section('title', 'Live Operations - CoolClean')

@section('content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<style>
    .lo-pin { display: flex; flex-direction: column; align-items: center; }
    .lo-pin .dot { width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; font-size: 14px; border: 2px solid #fff; box-shadow: 0 2px 6px rgba(0,0,0,.3); }
    .lo-pin .tag { margin-top: 2px; font-size: 10px; font-weight: 700; background: #fff; color: #1e293b; padding: 1px 6px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,.25); white-space: nowrap; }
    .lo-pin.dim { opacity: .3; }
    .lo-pin.hi .dot { transform: scale(1.2); box-shadow: 0 0 0 4px rgba(37,99,235,.35); }
    .lo-step { flex: 1 0 72px; display: flex; flex-direction: column; align-items: center; text-align: center; position: relative; font-size: 10.5px; color: #94a3b8; }
    .lo-step::before { content: ""; position: absolute; top: 9px; left: -50%; width: 100%; height: 2px; background: #e2e8f0; }
    .lo-step:first-child::before { display: none; }
    .lo-step .b { width: 20px; height: 20px; border-radius: 50%; background: #fff; border: 2px solid #e2e8f0; z-index: 1; display: grid; place-items: center; font-size: 10px; color: #fff; }
    .lo-step.done { color: #64748b; }
    .lo-step.done .b { background: #16a34a; border-color: #16a34a; }
    .lo-step.done::before, .lo-step.now::before { background: #16a34a; }
    .lo-step.now { color: #1e293b; font-weight: 700; }
    .lo-step.now .b { background: #2563eb; border-color: #2563eb; box-shadow: 0 0 0 4px #dbeafe; }
    .lo-step.skip { opacity: .45; text-decoration: line-through; }
    #lo-map { height: 640px; }
    @media (max-width: 1023px) { #lo-map { height: 520px; } }
</style>

<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-3xl font-bold text-slate-800">Live Operations</h1>
        <p class="text-slate-500 mt-1">Where drivers and customers are right now. Select a booking to follow its progress.</p>
    </div>
    <span id="lo-live" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-green-100 text-green-700 text-xs font-semibold">
        <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
        <span id="lo-updated">Loading…</span>
    </span>
</div>

<div class="flex flex-wrap items-center gap-2 mt-5">
    <div id="lo-filters" class="flex flex-wrap gap-2"></div>
    <div class="flex-1"></div>
    <div id="lo-layers" class="flex flex-wrap gap-1.5"></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-[320px_minmax(0,1fr)] gap-4 mt-4">
    <section class="bg-white rounded-xl shadow flex flex-col overflow-hidden max-h-[300px] lg:max-h-[640px]">
        <div class="p-3 border-b border-slate-100">
            <input id="lo-search" type="search" placeholder="Search booking no, customer or driver"
                   class="w-full border border-slate-200 bg-slate-50 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div id="lo-rows" class="overflow-y-auto flex-1"></div>
    </section>

    <section class="relative bg-white rounded-xl shadow overflow-hidden">
        <div id="lo-map" class="z-0"></div>
        <div class="hidden lg:grid absolute left-3 bottom-3 z-[500] bg-white/95 rounded-lg shadow px-3 py-2 text-[11px] text-slate-500 gap-1">
            <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-green-500"></span>Driver, free</div>
            <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>Driver, on a job</div>
            <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>Location over 10 min old</div>
            <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>Customer pickup point</div>
            <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-violet-600"></span>Laundry</div>
        </div>
        {{-- Below the map on phones, floating over the bottom of the map on wide screens. --}}
        <div id="lo-detail" class="hidden border-t border-slate-100 p-4 bg-white lg:border-0 lg:absolute lg:left-3 lg:right-3 lg:bottom-3 lg:z-[600] lg:rounded-xl lg:shadow-2xl lg:max-w-3xl lg:mx-auto lg:max-h-[75%] lg:overflow-y-auto"></div>
    </section>
</div>

<p id="lo-missing" class="text-xs text-slate-400 mt-3"></p>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(() => {
    const DATA_URL = @json(route('admin.live-operations-new.data'));
    const REFRESH_MS = 15000;
    const STALE_MS = 10 * 60 * 1000;
    const CITY_KMH = 25; // rough average speed for the arrival estimate

    const PHASES = {
        wait:  { label: 'Waiting for driver', color: '#d97706', soft: 'bg-amber-100 text-amber-700' },
        pick:  { label: 'Pickup',             color: '#2563eb', soft: 'bg-blue-100 text-blue-700' },
        laund: { label: 'At laundry',         color: '#7c3aed', soft: 'bg-violet-100 text-violet-700' },
        ret:   { label: 'Returning',          color: '#0d9488', soft: 'bg-teal-100 text-teal-700' },
    };
    const STATUS = {
        PAID_WAITING_DRIVER: ['wait', 'No driver yet'],
        ACCEPTED_BY_DRIVER: ['pick', 'Accepted'],
        DRIVER_GOING_TO_CUSTOMER: ['pick', 'Going to customer'],
        CLOTHES_COLLECTED: ['pick', 'Clothes collected'],
        ARRIVED_AT_LAUNDRY: ['laund', 'At laundry'],
        WASHING: ['laund', 'Washing'],
        DRYING: ['laund', 'Drying'],
        READY_FOR_DELIVERY: ['laund', 'Ready for delivery'],
        RETURNING_TO_CUSTOMER: ['ret', 'Returning to customer'],
    };
    const STEPS = [
        ['ACCEPTED_BY_DRIVER', 'Accepted'], ['DRIVER_GOING_TO_CUSTOMER', 'Going to customer'], ['CLOTHES_COLLECTED', 'Collected'],
        ['ARRIVED_AT_LAUNDRY', 'At laundry'], ['WASHING', 'Washing'], ['DRYING', 'Drying'], ['READY_FOR_DELIVERY', 'Ready'],
        ['RETURNING_TO_CUSTOMER', 'Returning'], ['COMPLETED', 'Completed'],
    ];

    const state = { data: null, filter: 'all', selected: null, fetchedAt: null, failed: false, fitted: false,
                    layers: { drivers: true, customers: true, laundries: true } };
    const $ = (id) => document.getElementById(id);
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const map = L.map('lo-map', { zoomControl: true }).setView([4.2, 101.9], 6); // Malaysia until data arrives
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);
    const markerLayer = L.layerGroup().addTo(map);
    let routeLine = null;

    const phaseOf = (b) => (STATUS[b.status] || ['pick'])[0];
    const statusLabel = (b) => (STATUS[b.status] || [null, b.status])[1];
    const hasPoint = (o) => o && o.lat !== null && o.lng !== null;
    const driverOf = (b) => state.data.drivers.find((d) => d.id === b.driverId) || null;
    const isStale = (d) => !d.locationAt || Date.now() - new Date(d.locationAt) > STALE_MS;

    function km(a, b) {
        const r = Math.PI / 180, dLat = (b.lat - a.lat) * r, dLng = (b.lng - a.lng) * r;
        const h = Math.sin(dLat / 2) ** 2 + Math.cos(a.lat * r) * Math.cos(b.lat * r) * Math.sin(dLng / 2) ** 2;
        return 6371 * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
    }
    function ago(iso) {
        if (!iso) return 'never';
        const s = Math.max(0, Math.round((Date.now() - new Date(iso)) / 1000));
        if (s < 60) return s + 's ago';
        if (s < 3600) return Math.round(s / 60) + ' min ago';
        if (s < 86400) return Math.floor(s / 3600) + ' h ' + Math.round((s % 3600) / 60) + ' min ago';
        return Math.round(s / 86400) + ' days ago';
    }
    const clock = (iso) => iso ? new Date(iso).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) : '';
    function nearestLaundry(point) {
        if (!hasPoint(point) || !state.data.laundries.length) return null;
        return state.data.laundries.reduce((best, l) => (!best || km(point, l) < km(point, best) ? l : best), null);
    }
    function laundryFor(b, driver) {
        if (b.laundryId) return state.data.laundries.find((l) => l.id === b.laundryId) || null;
        return nearestLaundry(hasPoint(driver) ? driver : b);
    }

    // Where the driver is heading now, or null when there is no trip to draw.
    function legOf(b) {
        const d = driverOf(b);
        if (!d || !hasPoint(d)) return null;
        if (['ACCEPTED_BY_DRIVER', 'DRIVER_GOING_TO_CUSTOMER', 'RETURNING_TO_CUSTOMER'].includes(b.status) && hasPoint(b)) {
            return { from: d, to: b, label: 'Driver to customer', icon: '🚗 → 🏠' };
        }
        if (b.status === 'CLOTHES_COLLECTED') {
            const l = laundryFor(b, d);
            if (l) return { from: d, to: l, label: 'Driver to ' + l.name, icon: '🚗 → 🧺' };
        }
        return null;
    }

    function visibleBookings() {
        const q = $('lo-search').value.trim().toLowerCase();
        return state.data.bookings.filter((b) => {
            if (state.filter !== 'all' && phaseOf(b) !== state.filter) return false;
            if (!q) return true;
            const d = driverOf(b);
            return [b.no, b.customer, d?.name].join(' ').toLowerCase().includes(q);
        });
    }

    const pill = (b) => `<span class="inline-block self-start px-2 py-0.5 text-[11px] font-semibold rounded-full whitespace-nowrap ${PHASES[phaseOf(b)].soft}">${esc(statusLabel(b))}</span>`;

    function renderFilters() {
        const counts = { all: state.data.bookings.length };
        state.data.bookings.forEach((b) => { counts[phaseOf(b)] = (counts[phaseOf(b)] || 0) + 1; });
        const chips = [['all', 'All in progress', null], ...Object.entries(PHASES).map(([k, p]) => [k, p.label, p.color])];
        $('lo-filters').innerHTML = chips.map(([k, label, color]) => {
            const on = state.filter === k;
            return `<button type="button" data-filter="${k}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-medium border transition ${on ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300'}">`
                + (color ? `<span class="w-2 h-2 rounded-full" style="background:${color}"></span>` : '')
                + `${label} <span class="${on ? 'text-white/70' : 'text-slate-400'}">${counts[k] || 0}</span></button>`;
        }).join('');
        $('lo-layers').innerHTML = [['drivers', '🚗 Drivers'], ['customers', '🏠 Customers'], ['laundries', '🧺 Laundries']].map(([k, label]) =>
            `<button type="button" data-layer="${k}" aria-pressed="${state.layers[k]}" class="px-2.5 py-1.5 rounded-lg text-xs border transition ${state.layers[k] ? 'bg-blue-50 border-blue-300 text-slate-700' : 'bg-white border-slate-200 text-slate-400'}">${label}</button>`
        ).join('');
    }

    function renderRows() {
        const list = visibleBookings();
        $('lo-rows').innerHTML = list.length ? list.map((b) => {
            const d = driverOf(b);
            const where = d ? (isStale(d) ? '⚠ location ' + ago(d.locationAt) : '📍 ' + ago(d.locationAt)) : '';
            return `<button type="button" data-booking="${b.id}" class="w-full text-left grid grid-cols-[4px_1fr_auto] gap-x-3 pr-3 py-3 border-b border-slate-100 transition ${state.selected === b.id ? 'bg-blue-50' : 'hover:bg-slate-50'}">
                <span class="row-span-3 rounded-r" style="background:${PHASES[phaseOf(b)].color}"></span>
                <span class="font-bold text-sm text-slate-800 min-w-0 break-all">${esc(b.no)}</span>${pill(b)}
                <span class="col-start-2 col-span-2 text-xs text-slate-500 mt-0.5">${esc(b.customer || '-')} · ${d ? 'Driver: ' + esc(d.name) : '<em>No driver assigned</em>'}</span>
                <span class="col-start-2 col-span-2 flex justify-between text-[11px] text-slate-400 mt-1"><span>Booked ${ago(b.createdAt)}</span><span>${where}</span></span>
            </button>`;
        }).join('') : '<p class="p-6 text-center text-sm text-slate-400">No bookings in progress match.</p>';
    }

    function icon(emoji, color, tag, cls = '') {
        return L.divIcon({
            className: '', iconSize: [30, 30], iconAnchor: [15, 15],
            html: `<div class="lo-pin ${cls}"><span class="dot" style="background:${color}">${emoji}</span>${tag ? `<span class="tag">${esc(tag)}</span>` : ''}</div>`,
        });
    }

    function renderMap() {
        markerLayer.clearLayers();
        if (routeLine) { map.removeLayer(routeLine); routeLine = null; }
        const sel = state.data.bookings.find((b) => b.id === state.selected) || null;
        const selDriver = sel ? driverOf(sel) : null;
        const selLaundry = sel ? laundryFor(sel, selDriver) : null;
        const bounds = [];
        const add = (point, ic, onClick) => {
            const m = L.marker([point.lat, point.lng], { icon: ic }).addTo(markerLayer);
            if (onClick) m.on('click', onClick);
            bounds.push([point.lat, point.lng]);
        };
        const visible = visibleBookings();

        if (state.layers.laundries) state.data.laundries.forEach((l) => {
            const cls = sel ? (selLaundry && selLaundry.id === l.id ? 'hi' : 'dim') : '';
            add(l, icon('🧺', '#7c3aed', l.name, cls));
        });
        if (state.layers.customers) visible.filter(hasPoint).forEach((b) => {
            const cls = sel ? (sel.id === b.id ? 'hi' : 'dim') : '';
            add(b, icon('🏠', '#d97706', b.no, cls), () => select(b.id));
        });
        if (state.layers.drivers) state.data.drivers.filter(hasPoint).forEach((d) => {
            const job = state.data.bookings.find((b) => b.driverId === d.id);
            const color = isStale(d) ? '#94a3b8' : (d.busy ? '#2563eb' : '#16a34a');
            let cls = '';
            if (sel) cls = (selDriver && selDriver.id === d.id) || (sel.status === 'PAID_WAITING_DRIVER' && !d.busy) ? 'hi' : 'dim';
            add(d, icon('🚗', color, d.name, cls), job ? () => select(job.id) : null);
        });

        const leg = sel ? legOf(sel) : null;
        if (leg) {
            routeLine = L.polyline([[leg.from.lat, leg.from.lng], [leg.to.lat, leg.to.lng]],
                { color: isStale(leg.from) ? '#94a3b8' : '#2563eb', weight: 4, dashArray: '10 8' }).addTo(map);
        }

        if (!state.fitted && bounds.length) {
            map.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });
            state.fitted = true;
        }

        const noPoint = state.data.drivers.filter((d) => !hasPoint(d)).length;
        const noPickup = state.data.bookings.filter((b) => !hasPoint(b)).length;
        $('lo-missing').textContent = [
            noPoint ? `${noPoint} online driver${noPoint > 1 ? 's have' : ' has'} not sent a location yet (needs the latest driver app).` : '',
            noPickup ? `${noPickup} booking${noPickup > 1 ? 's' : ''} without a map point yet; addresses are looked up a few at a time.` : '',
        ].filter(Boolean).join(' ');
    }

    function renderDetail() {
        const box = $('lo-detail');
        const b = state.data.bookings.find((x) => x.id === state.selected);
        if (!b) { box.classList.add('hidden'); return; }
        box.classList.remove('hidden');
        const d = driverOf(b);
        const l = laundryFor(b, d);
        const idx = STEPS.findIndex((s) => s[0] === b.status);
        const steps = STEPS.map(([k, label], i) => {
            const cls = b.skipped.includes(k) ? 'skip' : (idx >= 0 && i < idx ? 'done' : (i === idx ? 'now' : ''));
            const t = b.times[k] ? `<br><span class="font-normal text-[10px] text-slate-400">${clock(b.times[k])}</span>` : '';
            return `<div class="lo-step ${cls}"><span class="b">${cls === 'done' ? '✓' : ''}</span><span class="mt-1 leading-tight">${label}${t}</span></div>`;
        }).join('');

        let leg;
        const trip = legOf(b);
        if (!d) {
            const free = hasPoint(b) ? state.data.drivers.filter((x) => !x.busy && x.online && hasPoint(x))
                .map((x) => ({ x, dist: km(x, b) })).sort((p, q) => p.dist - q.dist).slice(0, 3) : [];
            leg = '⏳ Waiting for a driver to accept.' + (free.length
                ? ' Nearest free drivers: <strong>' + free.map((f) => esc(f.x.name) + ' · ' + f.dist.toFixed(1) + ' km').join(', ') + '</strong>'
                : ' No free driver with a known location.');
        } else if (trip) {
            const dist = km(trip.from, trip.to);
            leg = `<span>${trip.icon} ${esc(trip.label)}</span> <strong>${dist.toFixed(1)} km</strong> <span class="text-slate-500">about ${Math.max(1, Math.round(dist / CITY_KMH * 60))} min (straight line)</span>`;
            if (isStale(d)) leg += ` <span class="inline-block px-2 py-0.5 text-[11px] font-semibold rounded-full bg-amber-100 text-amber-700">Driver location is ${ago(d.locationAt)}. The app may be closed.</span>`;
        } else if (phaseOf(b) === 'laund') {
            leg = `🧺 Clothes are at the laundry${l ? ' (likely <strong>' + esc(l.name) + '</strong>)' : ''}.`;
        } else {
            leg = hasPoint(d) ? 'Driver location shown on the map.' : '📍 Driver has not sent a location yet.';
        }

        box.innerHTML = `
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2"><h2 class="text-lg font-bold text-slate-800">${esc(b.no)}</h2>${pill(b)}<span class="text-xs text-slate-400">Booked ${ago(b.createdAt)}</span></div>
                <div class="flex items-center gap-3">
                    <a href="${esc(b.url)}" class="text-sm font-semibold text-blue-600 hover:underline">View full booking →</a>
                    <button type="button" data-close class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 hover:bg-slate-200 text-lg leading-none" aria-label="Close">&times;</button>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-3 text-sm">
                <div><div class="text-[10px] uppercase tracking-wider font-semibold text-slate-400">Customer</div>
                    <div class="font-semibold text-slate-700">${esc(b.customer || '-')}</div>
                    <div class="text-xs text-slate-500">${esc(b.customerPhone || '')}</div>
                    <div class="text-xs text-slate-500">${esc(b.address)}</div></div>
                <div><div class="text-[10px] uppercase tracking-wider font-semibold text-slate-400">Driver</div>
                    ${d ? `<div class="font-semibold text-slate-700">${esc(d.name)}</div><div class="text-xs text-slate-500">${esc(d.phone || '')} ${d.vehicle ? '· ' + esc(d.vehicle) : ''}</div><div class="text-xs text-slate-500">Location updated ${ago(d.locationAt)}</div>`
                        : '<div class="font-semibold text-slate-400">Not assigned</div>'}</div>
                <div><div class="text-[10px] uppercase tracking-wider font-semibold text-slate-400">Service</div>
                    <div class="text-slate-700">${esc(b.service || '-')}</div>
                    ${b.pickupAt ? `<div class="text-xs text-slate-500">Pickup ${new Date(b.pickupAt).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })}</div>` : ''}</div>
            </div>
            <div class="mt-3 bg-slate-50 rounded-lg px-3 py-2.5 text-sm text-slate-700 flex flex-wrap items-center gap-2">${leg}</div>
            <div class="flex overflow-x-auto mt-3 pb-1">${steps}</div>`;
    }

    function renderStatus() {
        const el = $('lo-updated'), pillEl = $('lo-live');
        if (!state.fetchedAt) return;
        el.textContent = (state.failed ? 'Connection problem · last update ' : 'Live · updated ') + ago(state.fetchedAt.toISOString());
        pillEl.className = 'inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold ' + (state.failed ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700');
    }

    function render() { renderFilters(); renderRows(); renderMap(); renderDetail(); renderStatus(); }

    function select(id, fromList = false) {
        state.selected = state.selected === id ? null : id;
        render();
        const b = state.data.bookings.find((x) => x.id === state.selected);
        if (!b) return;
        const d = driverOf(b);
        const trip = legOf(b);
        const pts = (trip ? [trip.from, trip.to] : [b, d].filter(hasPoint).length ? [b, d] : [laundryFor(b, d)])
            .filter(hasPoint).map((p) => [p.lat, p.lng]);
        // On wide screens the detail card covers the bottom of the map, so keep the pins above it.
        const wide = window.matchMedia('(min-width: 1024px)').matches;
        const cardSpace = wide ? $('lo-detail').offsetHeight + 24 : 40;
        if (pts.length > 1) map.fitBounds(pts, { paddingTopLeft: [60, 60], paddingBottomRight: [60, cardSpace], maxZoom: 15 });
        else if (pts.length) map.setView(pts[0], 15);
        if (!wide && fromList) {
            $('lo-map').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    async function load() {
        try {
            const res = await fetch(DATA_URL, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (res.status === 401) { window.location.href = @json(route('login')); return; }
            if (!res.ok) throw new Error('HTTP ' + res.status);
            state.data = await res.json();
            state.failed = false;
            state.fetchedAt = new Date();
            if (state.selected && !state.data.bookings.some((b) => b.id === state.selected)) state.selected = null;
            render();
        } catch (e) {
            state.failed = true;
            renderStatus();
        }
    }

    document.addEventListener('click', (e) => {
        if (!state.data) return;
        const f = e.target.closest('[data-filter]');
        if (f) { state.filter = f.dataset.filter; render(); return; }
        const l = e.target.closest('[data-layer]');
        if (l) { state.layers[l.dataset.layer] = !state.layers[l.dataset.layer]; render(); return; }
        if (e.target.closest('[data-close]')) { state.selected = null; render(); return; }
        const b = e.target.closest('[data-booking]');
        if (b) select(Number(b.dataset.booking), !!b.closest('#lo-rows'));
    });
    $('lo-search').addEventListener('input', () => state.data && render());
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && state.selected && state.data) { state.selected = null; render(); } });

    load();
    setInterval(load, REFRESH_MS);
    setInterval(renderStatus, 1000);
    // The admin menu can collapse, which changes the map's width.
    new ResizeObserver(() => map.invalidateSize()).observe($('lo-map'));
})();
</script>
@endsection
