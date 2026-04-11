<x-app-layout>
    <div id="clt-app" class="max-w-7xl mx-auto px-6 py-8">
        <div class="flex items-center justify-center py-20">
            <div class="text-center">
                <div class="w-10 h-10 border-2 border-gray-200 border-t-green-700 rounded-full animate-spin mx-auto mb-4"></div>
                <p class="text-sm text-gray-400">Loading CLT Layup Manager…</p>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="fixed bottom-5 right-5 z-[500] flex flex-col gap-2 pointer-events-none"></div>

    <style>
        @keyframes toastIn { from { transform: translateX(110%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes modalIn { from { transform: scale(0.96); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        @keyframes spin { to { transform: rotate(360deg); } }
        .animate-toast { animation: toastIn 0.2s ease; }
        .animate-modal { animation: modalIn 0.15s ease; }
        .spinner { width: 20px; height: 20px; border: 2px solid #e5e7eb; border-top-color: #15803d; border-radius: 50%; animation: spin 0.7s linear infinite; margin: 0 auto; }
        .layer-bar-long { background: #e8d5b0; }
        .layer-bar-trans { background: #c9a96e; }
        .wood-dark { color: #a0724a; }
        .font-serif-display { font-family: 'DM Serif Display', serif; font-weight: 400; }
        .font-mono-code { font-family: 'JetBrains Mono', monospace; }
        .vis-axis-line {
            position: absolute;
            left: 20px;
            top: 20px;
            bottom: 20px;
            width: 1px;
            border-left: 1px dashed #cbd5e1;
            z-index: 1;
        }
        .layer-block {
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            color: #785a28;
            font-size: 0.75rem;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 600;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1), inset 0 1px 0 rgba(255,255,255,0.3);
            margin: 0 auto;
            width: 240px;
            transition: all 0.2s ease;
        }
        .layer-block.longitudinal { background: #e8d5b0; }
        .layer-block.transverse { background: #d0aa6e; width: 220px; }
        .diff-mismatch { background-color: #fef2f2; color: #dc2626; font-weight: 600; }
        .diff-match { color: #374151; }
        .conflict-sidebar-item { border-left-width: 4px; transition: all 0.2s; }
        .conflict-sidebar-item.active { background-color: #f0fdf4; border-left-color: #15803d; }
        .conflict-sidebar-item.resolved { border-left-color: #22c55e; }
        .conflict-sidebar-item.pending { border-left-color: transparent; }
    </style>

    <script>
    // ===================== STATE =====================
    const BASE = '/api/v1';
    let currentView = 'suppliers';
    let currentSupplier = null;
    let currentLayup = null;
    let suppliersData = { items: [], meta: { total:0, per_page:15, current_page:1 } };
    let layupsData    = { items: [], meta: { total:0, per_page:15, current_page:1 } };
    let globalLayupsData = { items: [], meta: { total:0, per_page:15, current_page:1 } };
    let globalLayersData = { items: [], meta: { total:0, per_page:15, current_page:1 } };
    let layersData    = [];
    let searchTimeout = null;
    let importFileData = null;
    let importConflicts = [];
    let importResolutionMap = {};
    let conflictIndex = 0;
    let editingSupplier = null;
    let editingLayup = null;
    let originalNavHtml = '';
    let layupHasUnsavedChanges = false;

    // ===================== API =====================
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    async function api(method, path, body = null, isFile = false) {
        const opts = { method, headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' } };
        if (body && !isFile) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
        else if (body && isFile) { opts.body = body; }
        const res = await fetch(BASE + path, opts);
        if (!res.ok) {
            const err = await res.json().catch(() => ({ message: 'Network error' }));
            throw { status: res.status, ...err };
        }
        if (res.status === 204) return null;
        return res.json();
    }
    const apiGet = p      => api('GET', p);
    const apiPost = (p,b) => api('POST', p, b);
    const apiPut = (p,b)  => api('PUT', p, b);
    const apiDel = p      => api('DELETE', p);

    // ===================== TOAST =====================
    function toast(msg, type = 'success') {
        const c = document.getElementById('toastContainer');
        const t = document.createElement('div');
        const bg = type === 'success' ? 'bg-green-700' : 'bg-red-600';
        t.className = `animate-toast pointer-events-auto flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm font-medium text-white shadow-lg ${bg}`;
        t.innerHTML = `<span>${type==='success'?'✓':'✕'}</span>${escHtml(msg)}`;
        c.appendChild(t);
        setTimeout(() => t.remove(), 3500);
    }

    // ===================== AVATAR =====================
    const AVT_COLORS = [
        ['#e0e7ff','#3730a3'],['#dcfce7','#166534'],['#fef3c7','#92400e'],
        ['#ffedd5','#9a3412'],['#f3e8ff','#6b21a8'],['#e1effe','#1e40af'],
    ];
    function avatarStyle(name) {
        let h = 0;
        for (let i = 0; i < name?.length; i++) h = name.charCodeAt(i) + ((h << 5) - h);
        return AVT_COLORS[Math.abs(h) % AVT_COLORS.length];
    }
    function initials(name) {
        if (!name) return '?';
        return name.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase();
    }

    // ===================== DYNAMIC NAVIGATION =====================
    function updateTopNav(view) {
        const nav = document.getElementById('top-nav-links');
        const titleEl = document.getElementById('header-title');
        const subtitleEl = document.getElementById('header-subtitle');
        if (!nav) return;

       if (view === 'supplier-detail') {
            if(titleEl) titleEl.textContent = 'Layup Manager';
            if(subtitleEl) subtitleEl.textContent = 'ENGINEERING ADMIN';

            let linksHtml = '';
            if (view === 'supplier-detail') {
                linksHtml = `
                    <a href="#" onclick="navigate('suppliers'); return false;" class="flex items-center gap-1.5 px-3 py-1.5 mx-1 rounded-md text-sm font-medium transition-colors text-gray-500 hover:text-gray-800 hover:bg-gray-100">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1" stroke-width="2"/><rect x="14" y="3" width="7" height="7" rx="1" stroke-width="2"/><rect x="3" y="14" width="7" height="7" rx="1" stroke-width="2"/><rect x="14" y="14" width="7" height="7" rx="1" stroke-width="2"/></svg>
                        Dashboard
                    </a>
                    <a href="#" onclick="navigate('suppliers'); return false;" class="flex items-center gap-1.5 px-3 py-1.5 mx-1 rounded-md text-sm font-medium transition-colors text-green-700 bg-green-50 shadow-sm border border-green-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        Suppliers
                    </a>
                    <a href="#" class="flex items-center gap-1.5 px-3 py-1.5 mx-1 rounded-md text-sm font-medium transition-colors text-gray-500 hover:text-gray-800 hover:bg-gray-100">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M3 7l9-4 9 4-9 4-9-4zm0 2l9 4 9-4v8l-9 4-9-4V9z"/></svg>
                        Inventory
                    </a>
                    <a href="#" class="flex items-center gap-1.5 px-3 py-1.5 mx-1 rounded-md text-sm font-medium transition-colors text-gray-500 hover:text-gray-800 hover:bg-gray-100">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M3 21h18v-8l-4 2v-2l-4 2v-2l-6 3V9H3v12z"/></svg>
                        Production
                    </a>
                `;
            } else if (view === 'layup-detail') {
                linksHtml = `
                    <a href="#" onclick="navigate('suppliers'); return false;" class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors text-gray-500 hover:text-gray-800 hover:bg-gray-100">Dashboard</a>
                    <a href="#" class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors text-green-700 border-b-2 border-green-700 rounded-b-none">Inventory</a>
                    <a href="#" onclick="navigate('suppliers'); return false;" class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors text-gray-500 hover:text-gray-800 hover:bg-gray-100">Suppliers</a>
                    <a href="#" class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors text-gray-500 hover:text-gray-800 hover:bg-gray-100">Reports</a>
                `;
            }
            nav.innerHTML = linksHtml;
            nav.className = "hidden md:flex items-center justify-center gap-1 absolute left-1/2 -translate-x-1/2";

        } else {
            if(titleEl) titleEl.textContent = 'CLT Layup';
            if(subtitleEl) subtitleEl.textContent = 'MANAGER';

            if (originalNavHtml) nav.innerHTML = originalNavHtml;
            
            nav.className = "hidden md:flex items-center justify-center gap-1";

            nav.querySelectorAll('a').forEach(link => {
                const href = link.getAttribute('href') || '';
                let isActive = false;
                
                if (view === 'suppliers' && (href.endsWith('/suplayer') || href.endsWith('/'))) isActive = true;
                if (view === 'global-layups' && href.includes('layups')) isActive = true;
                if (view === 'global-layers' && href.includes('layers')) isActive = true;

                if (isActive) {
                    link.className = "px-3 py-1.5 rounded-md text-sm font-medium transition-colors text-green-700 border-b-2 border-green-700 rounded-b-none";
                } else if (!href.includes('profile.edit')) {
                    link.className = "px-3 py-1.5 rounded-md text-sm font-medium transition-colors text-gray-500 hover:text-gray-800 hover:bg-gray-100";
                }

                if (href.includes('dashboard') || href.includes('profile')) return;

                link.onclick = (e) => {
                    e.preventDefault();
                    if (href.includes('/layups')) navigate('global-layups');
                    else if (href.includes('/layers')) navigate('global-layers');
                    else navigate('suppliers');
                };
            });
        }
    }

    // ===================== NAVIGATION =====================
    function navigate(view, data = null) {
        currentView = view;
        if (view === 'supplier-detail' && data) currentSupplier = data;
        if (view === 'layup-detail' && data) currentLayup = data;
        
        const urlMap = {
            'suppliers': '/',
            'global-layups': '/layups/?view=layups',
            'global-layers': '/layers/?view=layers'
        };
        if (urlMap[view]) window.history.pushState({}, '', urlMap[view]);
        
        updateTopNav(view);
        renderView();
    }

    function renderView() {
        const root = document.getElementById('clt-app');
        if (!root) return;
        const views = {
            'suppliers':       renderSuppliersView,
            'supplier-detail': renderSupplierDetailView,
            'layup-detail':    renderLayupDetailView,
            'global-layups':   renderGlobalLayupsView,
            'global-layers':   renderGlobalLayersView
        };
        if (views[currentView]) {
            root.innerHTML = '';
            views[currentView](root);
        }
    }

    // ===================== SUPPLIERS VIEW =====================
    function renderSuppliersView(root) {
        root.innerHTML = `
        <div class="flex items-end justify-between mb-8">
            <div>
                <h1 class="font-serif-display text-3xl text-gray-900">Suppliers</h1>
                <p class="text-sm text-gray-500 mt-1">Manage timber suppliers and material sourcing.</p>
            </div>
            <button onclick="openSupplierModal()" class="inline-flex items-center gap-1.5 bg-green-700 hover:bg-green-800 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4v16m8-8H4"/></svg>
                Add Supplier
            </button>
        </div>
        <div class="flex items-center justify-between mb-4">
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                <input id="supplierSearch" oninput="debounceSupplierSearch()" placeholder="Search suppliers by name…"
                    class="pl-9 pr-4 py-2 w-72 border border-gray-200 rounded-lg text-sm outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition bg-white shadow-sm"/>
            </div>
            <div class="flex gap-2">
                <button class="inline-flex items-center gap-1.5 px-3 py-2 border border-gray-200 bg-white text-gray-600 rounded-lg text-sm font-medium hover:bg-gray-50 transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    Filter
                </button>
                <button onclick="exportAllSuppliers()" class="inline-flex items-center gap-1.5 px-3 py-2 border border-gray-200 bg-white text-gray-600 rounded-lg text-sm font-medium hover:bg-gray-50 transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Export All
                </button>
            </div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div id="suppliersTableBody">
                <div class="py-16 text-center"><div class="spinner"></div><p class="text-sm text-gray-400 mt-3">Loading suppliers…</p></div>
            </div>
        </div>`;
        loadSuppliers();
    }

    async function loadSuppliers(page = 1) {
        const search = document.getElementById('supplierSearch')?.value ?? '';
        const q = new URLSearchParams({ page, per_page: 15, search }).toString();
        const el = document.getElementById('suppliersTableBody');
        if (!el) return;
        el.innerHTML = '<div class="py-16 text-center"><div class="spinner"></div><p class="text-sm text-gray-400 mt-3">Loading…</p></div>';
        try {
            const res = await apiGet(`/suppliers?${q}`);
            suppliersData.items = res.data ?? [];
            suppliersData.meta  = { total: res.total, per_page: res.per_page, current_page: res.current_page };
            renderSuppliersTable();
        } catch (e) {
            el.innerHTML = `<div class="py-16 text-center text-red-500 text-sm">${escHtml(e.message ?? 'Failed to load suppliers.')}</div>`;
        }
    }

    function renderSuppliersTable() {
        const el = document.getElementById('suppliersTableBody');
        if (!el) return;
        const { items, meta } = suppliersData;
        if (!items.length) {
            el.innerHTML = `<div class="py-20 text-center">
                <div class="text-5xl mb-4">🏭</div>
                <h3 class="font-serif-display text-xl text-gray-800 mb-1">No suppliers yet</h3>
                <p class="text-sm text-gray-500 mb-4">Add your first timber supplier to get started.</p>
                <button onclick="openSupplierModal()" class="inline-flex items-center gap-1.5 bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-medium">+ Add Supplier</button>
            </div>`;
            return;
        }
        const rows = items.map(s => {
            const [bg, fg] = avatarStyle(s.name);
            const date = s.created_at ? new Date(s.created_at).toLocaleDateString('en', { year:'numeric', month:'short', day:'2-digit' }) : '—';
            const sJson = escAttr(JSON.stringify(s));
            return `<tr class="hover:bg-gray-50 transition-colors group">
                <td class="px-5 py-3.5">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold flex-shrink-0" style="background:${bg};color:${fg}">${initials(s.name)}</div>
                        <div>
                            <div class="font-semibold text-gray-800 cursor-pointer hover:text-green-700 transition-colors text-sm" onclick='navigateToSupplier(${sJson})'>${escHtml(s.name)}</div>
                            <div class="font-mono-code text-xs text-gray-400 mt-0.5">ID: SUP-${String(s.id).padStart(4,'0')}</div>
                        </div>
                    </div>
                </td>
                <td class="px-5 py-3.5 text-sm text-gray-600">${s.layups_count ?? 0}</td>
                <td class="px-5 py-3.5 text-sm text-gray-500">${date}</td>
                <td class="px-5 py-3.5">
                    <div class="flex items-center justify-end gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button onclick='navigateToSupplier(${sJson})' class="px-2 py-1 rounded-md text-xs font-medium text-gray-500 hover:text-green-700 hover:bg-green-50 transition-colors">View</button>
                        <button onclick='openSupplierModal(${sJson})' class="px-2 py-1 rounded-md text-xs font-medium text-gray-500 hover:text-blue-600 hover:bg-blue-50 transition-colors">Edit</button>
                        <button onclick="deleteSupplier(${s.id}, '${escJs(s.name)}')" class="px-2 py-1 rounded-md text-xs font-medium text-gray-500 hover:text-red-600 hover:bg-red-50 transition-colors">Delete</button>
                    </div>
                </td>
            </tr>`;
        }).join('');
        const disablePrev = meta.current_page <= 1 ? 'disabled opacity-40 cursor-not-allowed' : '';
        const disableNext = meta.current_page * meta.per_page >= meta.total ? 'disabled opacity-40 cursor-not-allowed' : '';
        el.innerHTML = `
        <table class="w-full text-left">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Layups</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Created At</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">${rows}</tbody>
        </table>
        <div class="px-5 py-3 border-t border-gray-200 bg-gray-50 flex items-center justify-between text-xs text-gray-500">
            <span>Showing ${items.length} of ${meta.total} results</span>
            <div class="flex gap-1">
                <button class="w-7 h-7 rounded-md border border-gray-200 bg-white flex items-center justify-center text-gray-600 hover:bg-gray-50 transition ${disablePrev}" onclick="loadSuppliers(${meta.current_page - 1})" ${disablePrev ? 'disabled' : ''}>‹</button>
                <button class="w-7 h-7 rounded-md border border-gray-200 bg-white flex items-center justify-center text-gray-600 hover:bg-gray-50 transition ${disableNext}" onclick="loadSuppliers(${meta.current_page + 1})" ${disableNext ? 'disabled' : ''}>›</button>
            </div>
        </div>`;
    }

    function navigateToSupplier(s) { navigate('supplier-detail', s); }
    function debounceSupplierSearch() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => loadSuppliers(1), 300);
    }
    async function deleteSupplier(id, name) {
        if (!confirm(`Delete "${name}"?`)) return;
        try { await apiDel(`/suppliers/${id}`); toast('Supplier deleted'); loadSuppliers(); }
        catch { toast('Delete failed', 'error'); }
    }

    // ===================== SUPPLIER MODAL =====================
    function openSupplierModal(supplier = null) {
        editingSupplier = supplier;
        const name = escHtml(supplier?.name ?? '');
        const html = `
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-[200] p-4" id="supplierModal">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md animate-modal">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="font-serif-display text-lg text-gray-900">${supplier ? 'Edit Supplier' : 'Add Supplier'}</h3>
                    <button onclick="closeModal('supplierModal')" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition text-lg">&times;</button>
                </div>
                <div class="p-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Name <span class="text-red-500">*</span></label>
                    <input id="supplierNameInput" value="${name}" placeholder="Nordic Timber Co."
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition"/>
                    <div id="supplierNameError" class="text-xs text-red-500 mt-1 hidden"></div>
                </div>
                <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-2 rounded-b-xl">
                    <button onclick="closeModal('supplierModal')" class="px-4 py-2 border border-gray-200 bg-white rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Cancel</button>
                    <button onclick="saveSupplier()" id="saveSupplierBtn" class="px-4 py-2 bg-green-700 hover:bg-green-800 text-white rounded-lg text-sm font-medium transition shadow-sm">Save Supplier</button>
                </div>
            </div>
        </div>`;
        document.body.insertAdjacentHTML('beforeend', html);
        document.getElementById('supplierNameInput').focus();
        document.getElementById('supplierNameInput').addEventListener('keydown', e => { if (e.key === 'Enter') saveSupplier(); });
    }
    async function saveSupplier() {
        const name = document.getElementById('supplierNameInput').value.trim();
        const errEl = document.getElementById('supplierNameError');
        if (!name) { errEl.textContent = 'Name is required.'; errEl.classList.remove('hidden'); return; }
        errEl.classList.add('hidden');
        const btn = document.getElementById('saveSupplierBtn');
        btn.textContent = 'Saving…'; btn.disabled = true;
        try {
            if (editingSupplier) {
                const updated = await apiPut(`/suppliers/${editingSupplier.id}`, { name });
                if (currentView === 'supplier-detail') { currentSupplier = updated; initSupplierDetail(); }
                toast('Supplier updated');
            } else {
                await apiPost('/suppliers', { name });
                toast('Supplier created');
            }
            closeModal('supplierModal');
            if (currentView === 'suppliers') loadSuppliers();
        } catch (e) {
            if (e.errors?.name) { errEl.textContent = e.errors.name[0]; errEl.classList.remove('hidden'); }
            else toast(e.message ?? 'Save failed', 'error');
        } finally { btn.textContent = 'Save Supplier'; btn.disabled = false; }
    }

    // ===================== SUPPLIER DETAIL VIEW =====================
    function renderSupplierDetailView(root) {
        root.innerHTML = `
        <div class="flex items-center gap-2 text-sm text-gray-400 mb-5 font-medium">
            <span class="hover:text-green-700 cursor-pointer transition-colors" onclick="navigate('suppliers')">Suppliers</span>
            <span class="text-gray-300">/</span>
            <span id="bc-supplier-name" class="text-gray-600">—</span>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 mb-6 flex items-center justify-between">
            <div>
                <div class="flex items-center gap-3 mb-1">
                    <h1 id="detail-supplier-name" class="font-serif-display text-2xl text-gray-900">—</h1>
                    <span class="bg-green-700 text-white text-xs font-bold px-2.5 py-0.5 rounded-full tracking-wide">Active Partner</span>
                </div>
                <div id="detail-supplier-id" class="font-mono-code text-xs text-gray-400">ID: —</div>
            </div>
            <button onclick="openSupplierModal(currentSupplier)" class="inline-flex items-center gap-1.5 px-3 py-2 border border-gray-200 bg-white text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                Edit Supplier
            </button>
        </div>
        <div class="grid grid-cols-4 gap-4 mb-6">
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Primary Contact</div>
                <div class="text-sm font-medium text-gray-700 flex items-center gap-1.5"><span class="text-green-600">✉</span> supply@company.com</div>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Location</div>
                <div class="text-sm font-medium text-gray-700 flex items-center gap-1.5"><span class="text-green-600">📍</span> Montreal, QC, Canada</div>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Certifications</div>
                <div class="text-sm font-medium text-gray-700 flex items-center gap-1.5"><span class="text-green-600">✓</span> SPF No. 1/2, D. Fir-L</div>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
                <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Last Audit Date</div>
                <div class="text-sm font-medium text-gray-700 flex items-center gap-1.5"><span class="text-green-600">📅</span> Oct 12, 2023</div>
            </div>
        </div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-serif-display text-xl text-gray-900">Associated Layups</h2>
            <div class="flex gap-2">
                <button onclick="openImportModal()" class="inline-flex items-center gap-1.5 px-3 py-2 border border-gray-200 bg-white text-gray-600 rounded-lg text-sm font-medium hover:bg-gray-50 transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>Import
                </button>
                <button onclick="exportSupplier()" class="inline-flex items-center gap-1.5 px-3 py-2 border border-gray-200 bg-white text-gray-600 rounded-lg text-sm font-medium hover:bg-gray-50 transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>Export
                </button>
                <button onclick="openLayupModal()" class="inline-flex items-center gap-1.5 px-3 py-2 bg-green-700 hover:bg-green-800 text-white rounded-lg text-sm font-medium transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4v16m8-8H4"/></svg>Add Layup
                </button>
            </div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div id="layupsTableBody">
                <div class="py-16 text-center"><div class="spinner"></div><p class="text-sm text-gray-400 mt-3">Loading layups…</p></div>
            </div>
        </div>`;
        initSupplierDetail();
    }

    function initSupplierDetail() {
        if (!currentSupplier) { navigate('suppliers'); return; }
        const bcEl = document.getElementById('bc-supplier-name');
        const nameEl = document.getElementById('detail-supplier-name');
        const idEl = document.getElementById('detail-supplier-id');
        if (bcEl) bcEl.textContent = currentSupplier.name;
        if (nameEl) nameEl.textContent = currentSupplier.name;
        if (idEl) idEl.textContent = `ID: SUP-${new Date().getFullYear()}-${String(currentSupplier.id).padStart(3,'0')}`;
        loadLayups();
    }

    async function loadLayups(page = 1) {
        const el = document.getElementById('layupsTableBody');
        if (!el) return;
        el.innerHTML = '<div class="py-16 text-center"><div class="spinner"></div></div>';
        try {
            const res = await apiGet(`/suppliers/${currentSupplier.id}/layups?page=${page}&per_page=15`);
            layupsData.items = res.data ?? [];
            layupsData.meta  = { total: res.total, per_page: res.per_page, current_page: res.current_page };
            renderLayupsTable();
        } catch (e) {
            el.innerHTML = `<div class="py-16 text-center text-red-500 text-sm">${escHtml(e.message ?? 'Failed to load layups.')}</div>`;
        }
    }

    function renderLayupsTable() {
        const el = document.getElementById('layupsTableBody');
        if (!el) return;
        const { items, meta } = layupsData;
        if (!items.length) {
            el.innerHTML = `<div class="py-20 text-center">
                <div class="text-5xl mb-4">📋</div>
                <h3 class="font-serif-display text-xl text-gray-800 mb-1">No layups yet</h3>
                <p class="text-sm text-gray-500 mb-4">Add a layup for this supplier.</p>
                <button onclick="openLayupModal()" class="inline-flex items-center gap-1.5 bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-medium">+ Add Layup</button>
            </div>`;
            return;
        }
        const statusBadge = status => {
            const map = {
                active:   'bg-green-100 text-green-800 border-green-200',
                draft:    'bg-yellow-100 text-yellow-800 border-yellow-200',
                archived: 'bg-gray-100 text-gray-500 border-gray-200',
            };
            const dotMap = { active: 'bg-green-500', draft: 'bg-yellow-400', archived: 'bg-gray-400' };
            const s = status || 'active';
            return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border capitalize ${map[s]||map.active}">
                <span class="w-1.5 h-1.5 rounded-full ${dotMap[s]||dotMap.active}"></span>${s}
            </span>`;
        };
        const rows = items.map(l => {
            const lJson = escAttr(JSON.stringify(l));
            const totalThickness = l.layers_sum_thickness
                ? `${parseFloat(l.layers_sum_thickness).toFixed(0)}mm`
                : '—';
            return `<tr class="hover:bg-gray-50 transition-colors group">
                <td class="px-5 py-3.5 font-mono-code text-xs text-gray-500">L-${String(l.id).padStart(3,'0')}-X</td>
                <td class="px-5 py-3.5 text-sm font-semibold text-gray-800 cursor-pointer hover:text-green-700 transition-colors" onclick='openLayupDetail(${lJson})'>${escHtml(l.name)}</td>
                <td class="px-5 py-3.5 text-sm font-semibold text-gray-700">${totalThickness}</td>
                <td class="px-5 py-3.5 text-center">
                    <span class="bg-gray-100 text-gray-700 font-bold px-2.5 py-0.5 rounded-md text-xs border border-gray-200">${l.layers_count ?? 0}</span>
                </td>
                <td class="px-5 py-3.5 text-center">${statusBadge(l.status)}</td>
                <td class="px-5 py-3.5">
                    <div class="flex items-center justify-end gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button onclick='openLayupDetail(${lJson})' class="px-2 py-1 rounded-md text-xs font-medium text-gray-500 hover:text-green-700 hover:bg-green-50 transition-colors">View</button>
                        <button onclick='openLayupModal(${lJson})' class="px-2 py-1 rounded-md text-xs font-medium text-gray-500 hover:text-blue-600 hover:bg-blue-50 transition-colors">Edit</button>
                        <button onclick="deleteLayup(${l.id}, '${escJs(l.name)}')" class="px-2 py-1 rounded-md text-xs font-medium text-gray-500 hover:text-red-600 hover:bg-red-50 transition-colors">Delete</button>
                    </div>
                </td>
            </tr>`;
        }).join('');
        const disablePrev = meta.current_page <= 1 ? 'disabled opacity-40 cursor-not-allowed' : '';
        const disableNext = meta.current_page * meta.per_page >= meta.total ? 'disabled opacity-40 cursor-not-allowed' : '';
        el.innerHTML = `
        <table class="w-full text-left">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Layup ID</th>
<th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Name</th>
<th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Thickness</th>
<th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider text-center">Ply Count</th>
<th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider text-center">Status</th>
<th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">${rows}</tbody>
        </table>
        <div class="px-5 py-3 border-t border-gray-200 bg-gray-50 flex items-center justify-between text-xs text-gray-500">
            <span>Showing ${items.length} of ${meta.total} layups</span>
            <div class="flex gap-1">
                <button class="w-7 h-7 rounded-md border border-gray-200 bg-white flex items-center justify-center text-gray-600 hover:bg-gray-50 transition ${disablePrev}" onclick="loadLayups(${meta.current_page - 1})" ${disablePrev ? 'disabled' : ''}>‹</button>
                <button class="w-7 h-7 rounded-md border border-gray-200 bg-white flex items-center justify-center text-gray-600 hover:bg-gray-50 transition ${disableNext}" onclick="loadLayups(${meta.current_page + 1})" ${disableNext ? 'disabled' : ''}>›</button>
            </div>
        </div>`;
    }

    function openLayupDetail(layup) { currentLayup = layup; navigate('layup-detail'); }
    async function deleteLayup(id, name) {
        if (!confirm(`Delete layup "${name}"?`)) return;
        try { await apiDel(`/suppliers/${currentSupplier.id}/layups/${id}`); toast('Layup deleted'); loadLayups(); }
        catch { toast('Delete failed', 'error'); }
    }
    async function exportSupplier() {
        window.location.href = `${BASE}/suppliers/${currentSupplier.id}/export`;
        toast('Export started');
    }

    function exportAllSuppliers() {
        window.location.href = `${BASE}/export-all`;
        toast('Global export started');
    }

    // ===================== GLOBAL LAYUPS VIEW =====================
    function renderGlobalLayupsView(root) {
        root.innerHTML = `
        <div class="flex items-end justify-between mb-8">
            <div>
                <h1 class="font-serif-display text-3xl text-gray-900">All Layups</h1>
                <p class="text-sm text-gray-500 mt-1">Global view of all panel configurations across suppliers.</p>
            </div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div id="globalLayupsTableBody">
                <div class="py-16 text-center"><div class="spinner"></div></div>
            </div>
        </div>`;
        loadGlobalLayups();
    }

    async function loadGlobalLayups(page = 1) {
        const el = document.getElementById('globalLayupsTableBody');
        if (!el) return;
        el.innerHTML = '<div class="py-16 text-center"><div class="spinner"></div></div>';
        try {
            const res = await apiGet(`/layups?page=${page}&per_page=15`);
            globalLayupsData.items = res.data ?? [];
            globalLayupsData.meta  = { total: res.total, per_page: res.per_page, current_page: res.current_page };
            renderGlobalLayupsTable();
        } catch (e) {
            el.innerHTML = `<div class="py-16 text-center text-red-500 text-sm">Failed to load global layups.</div>`;
        }
    }

    function renderGlobalLayupsTable() {
        const el = document.getElementById('globalLayupsTableBody');
        if (!el) return;
        const { items, meta } = globalLayupsData;
        
        const rows = items.map(l => {
            const statusMap = { active: 'bg-green-100 text-green-800', draft: 'bg-yellow-100 text-yellow-800', archived: 'bg-gray-100 text-gray-500' };
            const statusClass = statusMap[l.status] || statusMap.active;
            
            const lJson = escAttr(JSON.stringify(l));
            const sJson = escAttr(JSON.stringify(l.supplier));

            const totalThickness = parseFloat(l.layers_sum_thickness ?? 0).toFixed(1);

            return `<tr class="hover:bg-gray-50 transition-colors">
                <td class="px-5 py-3.5 font-mono-code text-xs text-gray-500">L-${String(l.id).padStart(3,'0')}</td>
                <td class="px-5 py-3.5 text-sm font-semibold text-gray-800 cursor-pointer hover:text-green-700 transition-colors" onclick='openGlobalLayupDetail(${sJson}, ${lJson})'>${escHtml(l.name)}</td>
                <td class="px-5 py-3.5 text-sm text-gray-600">${escHtml(l.supplier?.name || 'Unknown')}</td>
                <td class="px-5 py-3.5"><span class="bg-gray-100 text-gray-700 font-bold px-2 py-0.5 rounded-md text-xs border">${l.layers_count ?? 0}</span></td>
                <td class="px-5 py-3.5 text-center text-sm font-semibold text-green-700">
                    ${totalThickness} <span class="text-xs font-normal text-gray-400">mm</span>
                </td>
                <td class="px-5 py-3.5 text-right">
                    <button onclick='openGlobalLayupDetail(${sJson}, ${lJson})' class="text-xs font-semibold text-green-700 hover:underline">View Details →</button>
                </td>
            </tr>`;
        }).join('');

        el.innerHTML = `
        <table class="w-full text-left">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Layup Name</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Supplier</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Plies</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider text-center">Thickness</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">${rows}</tbody>
        </table>`;
    }

    function openGlobalLayupDetail(supplier, layup) {
        currentSupplier = supplier;
        currentLayup = layup;
        navigate('layup-detail');
    }

    // ===================== GLOBAL LAYERS VIEW =====================
    function renderGlobalLayersView(root) {
        root.innerHTML = `
        <div class="flex items-end justify-between mb-8">
            <div>
                <h1 class="font-serif-display text-3xl text-gray-900">All Layers</h1>
                <p class="text-sm text-gray-500 mt-1">Global database of all individual layer specifications.</p>
            </div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div id="globalLayersTableBody">
                <div class="py-16 text-center"><div class="spinner"></div></div>
            </div>
        </div>`;
        loadGlobalLayers();
    }

    async function loadGlobalLayers(page = 1) {
        const el = document.getElementById('globalLayersTableBody');
        if (!el) return;
        el.innerHTML = '<div class="py-16 text-center"><div class="spinner"></div></div>';
        try {
            const res = await apiGet(`/layers?page=${page}&per_page=15`);
            globalLayersData.items = res.data ?? [];
            globalLayersData.meta  = { total: res.total, per_page: res.per_page, current_page: res.current_page };
            renderGlobalLayersTable();
        } catch (e) {
            el.innerHTML = `<div class="py-16 text-center text-red-500 text-sm">Failed to load global layers.</div>`;
        }
    }

    function renderGlobalLayersTable() {
        const el = document.getElementById('globalLayersTableBody');
        if (!el) return;
        const { items, meta } = globalLayersData;
        
        const rows = items.map(l => {
            const isTrans = Math.abs(parseFloat(l.angle || 0)) >= 45;
            const angleBadge = isTrans
                ? `<span class="px-2 py-0.5 rounded text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">↻ ${l.angle}°</span>`
                : `<span class="px-2 py-0.5 rounded text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200">↑ ${l.angle}°</span>`;
            
            return `<tr class="hover:bg-gray-50 transition-colors">
                <td class="px-5 py-3.5 text-sm font-semibold text-gray-800">${l.thickness}mm</td>
                <td class="px-5 py-3.5 text-sm text-gray-600">${l.width}mm</td>
                <td class="px-5 py-3.5">${angleBadge}</td>
                <td class="px-5 py-3.5 text-sm font-medium text-gray-700">${escHtml(l.layup?.name || '—')}</td>
                <td class="px-5 py-3.5 text-sm text-gray-500">${escHtml(l.layup?.supplier?.name || '—')}</td>
            </tr>`;
        }).join('');

        el.innerHTML = `
        <table class="w-full text-left">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Thickness</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Width</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Angle</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Part of Layup</th>
                    <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Supplier</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">${rows}</tbody>
        </table>`;
    }

    // ===================== LAYUP MODAL =====================
    function openLayupModal(layup = null) {
        editingLayup = layup;
        const statusOpts = ['active','draft','archived'].map(s =>
            `<option value="${s}" ${(layup?.status||'active')===s?'selected':''}>${s.charAt(0).toUpperCase()+s.slice(1)}</option>`
        ).join('');
        const html = `
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-[200] p-4" id="layupModal">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md animate-modal">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="font-serif-display text-lg text-gray-900">${layup ? 'Edit Layup' : 'Add Layup'}</h3>
                    <button onclick="closeModal('layupModal')" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition text-lg">&times;</button>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Name <span class="text-red-500">*</span></label>
                        <input id="layupNameInput" value="${escHtml(layup?.name??'')}" placeholder="Standard 3-Ply Wall"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition"/>
                        <div id="layupNameError" class="text-xs text-red-500 mt-1 hidden"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Status</label>
                        <select id="layupStatusInput" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition">${statusOpts}</select>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-2 rounded-b-xl">
                    <button onclick="closeModal('layupModal')" class="px-4 py-2 border border-gray-200 bg-white rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Cancel</button>
                    <button onclick="saveLayup()" id="saveLayupBtn" class="px-4 py-2 bg-green-700 hover:bg-green-800 text-white rounded-lg text-sm font-medium transition shadow-sm">Save Layup</button>
                </div>
            </div>
        </div>`;
        document.body.insertAdjacentHTML('beforeend', html);
        document.getElementById('layupNameInput').focus();
    }
    async function saveLayup() {
        const name   = document.getElementById('layupNameInput').value.trim();
        const status = document.getElementById('layupStatusInput').value;
        const errEl  = document.getElementById('layupNameError');
        if (!name) { errEl.textContent = 'Name is required.'; errEl.classList.remove('hidden'); return; }
        errEl.classList.add('hidden');
        const btn = document.getElementById('saveLayupBtn');
        btn.textContent = 'Saving…'; btn.disabled = true;
        try {
            if (editingLayup) {
                await apiPut(`/suppliers/${currentSupplier.id}/layups/${editingLayup.id}`, { name, status });
                toast('Layup updated');
            } else {
                await apiPost(`/suppliers/${currentSupplier.id}/layups`, { name, status });
                toast('Layup created');
            }
            closeModal('layupModal');
            loadLayups();
        } catch (e) {
            if (e.errors?.name) { errEl.textContent = e.errors.name[0]; errEl.classList.remove('hidden'); }
            else toast(e.message ?? 'Save failed', 'error');
        } finally { btn.textContent = 'Save Layup'; btn.disabled = false; }
    }

    // ===================== LAYUP DETAIL VIEW =====================
    function renderLayupDetailView(root) {
        root.innerHTML = `
        <div class="flex items-center gap-2 text-sm text-gray-400 mb-5 font-medium">
            <span class="hover:text-green-700 cursor-pointer transition-colors" onclick="safeNavigate('suppliers')">Suppliers</span>
            <span class="text-gray-300">/</span>
            <span id="bc-layup-supplier" class="hover:text-green-700 cursor-pointer transition-colors" onclick="safeNavigate('supplier-detail')">—</span>
            <span class="text-gray-300">/</span>
            <span id="bc-layup-name" class="text-gray-600">—</span>
        </div>
        <div class="flex justify-end gap-2 mb-5">
            <button onclick="duplicateLayup()" class="inline-flex items-center gap-1.5 px-4 py-2 border border-gray-200 bg-white text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition shadow-sm" id="duplicateBtn">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                Duplicate
            </button>
            <button onclick="saveLayupChanges()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-green-700 hover:bg-green-800 text-white rounded-lg text-sm font-medium transition shadow-sm" id="saveChangesBtn">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                Save Changes
            </button>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 mb-6">
            <div class="flex items-start justify-between">
                <div class="flex-1 min-w-0 pr-6">
                    <div class="flex items-center gap-3 mb-2">
                        <h1 id="layup-detail-title" class="font-serif-display text-xl text-gray-900">Layup Specification: —</h1>
                        <span id="layup-detail-status" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border bg-green-100 text-green-800 border-green-200 capitalize">
                            <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>active
                        </span>
                    </div>
                    <div class="flex items-center gap-3 mt-3" id="layup-inline-edit">
                        <div class="flex-1">
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Layup Name</label>
                            <input id="layupInlineNameInput" type="text" 
                                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition bg-gray-50 hover:bg-white"
                                oninput="markLayupDirty()"
                                placeholder="Layup name…"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Status</label>
                            <select id="layupInlineStatusInput"
                                class="border border-gray-200 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition bg-gray-50 hover:bg-white"
                                onchange="markLayupDirty()">
                                <option value="active">Active</option>
                                <option value="draft">Draft</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                    </div>
                    <div id="unsaved-indicator" class="hidden mt-2 text-xs text-amber-600 font-medium flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        Unsaved changes — click Save Changes to apply
                    </div>
                </div>
                <div class="flex gap-8 border-l border-gray-200 pl-8 flex-shrink-0">
                    <div>
                        <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Total Thickness</div>
                        <div class="font-serif-display text-2xl text-green-700"><span id="layup-total-thickness">0</span><span class="text-sm font-medium text-gray-400 font-sans">mm</span></div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Total Layers</div>
                        <div class="font-serif-display text-2xl text-green-700"><span id="layup-ply-count">0</span><span class="text-sm font-medium text-gray-400 font-sans"> Layers</span></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-serif-display text-lg text-gray-900">Layer Composition</h2>
                    <button onclick="openLayerModal()" class="text-green-700 hover:text-green-800 text-sm font-semibold transition-colors">+ Add Layer</button>
                </div>
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                    <div id="layersTableBody">
                        <div class="py-12 text-center"><div class="spinner"></div></div>
                    </div>
                </div>
                <div id="layup-engineering-note" class="hidden mt-4 bg-amber-50 border border-amber-200 rounded-lg p-3 flex gap-2.5">
                    <span class="text-amber-500 flex-shrink-0 text-sm mt-0.5">ⓘ</span>
                    <div>
                        <div class="text-xs font-semibold text-amber-800 mb-0.5">Engineering Note</div>
                        <div class="text-xs text-amber-700">Ensure bonding pressure is adjusted for varying layer grades. Verify alignment of 90° transverse layers.</div>
                    </div>
                </div>
            </div>
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-serif-display text-lg text-gray-900">Structure Visualizer</h2>
                    <div class="flex gap-3 text-[10px] font-semibold text-gray-500 uppercase tracking-wide">
                        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm inline-block shadow-sm" style="background:#e8d5b0"></span>Longitudinal (0°)</span>
                        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm inline-block shadow-sm" style="background:#c9a96e"></span>Transverse (90°)</span>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col justify-center min-h-[400px]">
                    <div id="visLayers" class="w-full relative px-2">
                        <div class="py-10 text-center text-sm text-gray-400">No layers added yet</div>
                    </div>
                    <div class="text-center pb-6 pt-2">
                        <div class="text-sm font-serif-display text-gray-600 mb-0.5">Cross-Laminated Structural Assembly</div>
                        <p class="text-[10px] text-gray-400 italic font-sans">Note: 3D orientation is for schematic purposes. All layers bonded with industrial-grade adhesives.</p>
                    </div>
                </div>
            </div>
        </div>`;
        initLayupDetail();
    }

    function initLayupDetail() {
        if (!currentLayup || !currentSupplier) { navigate('suppliers'); return; }

        layupHasUnsavedChanges = false;

        const setEl = (id, val) => { const e = document.getElementById(id); if (e) e.textContent = val; };
        setEl('bc-layup-supplier', currentSupplier.name);
        setEl('bc-layup-name', currentLayup.name);
        setEl('layup-detail-title', `Layup Specification: L-${String(currentLayup.id).padStart(3,'0')}-X`);
        setEl('layup-detail-desc', currentLayup.description || 'Standard panel configuration.');

        const nameInput = document.getElementById('layupInlineNameInput');
        const statusInput = document.getElementById('layupInlineStatusInput');
        if (nameInput) nameInput.value = currentLayup.name ?? '';
        if (statusInput) statusInput.value = currentLayup.status ?? 'active';

        const status = currentLayup.status || 'active';
        const statusEl = document.getElementById('layup-detail-status');
        if (statusEl) {
            const map = { active: 'bg-green-100 text-green-800 border-green-200', draft: 'bg-yellow-100 text-yellow-800 border-yellow-200', archived: 'bg-gray-100 text-gray-500 border-gray-200' };
            const dotMap = { active: 'bg-green-500', draft: 'bg-yellow-400', archived: 'bg-gray-400' };
            statusEl.className = `inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border capitalize ${map[status]||map.active}`;
            statusEl.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${dotMap[status]||dotMap.active}"></span>${status}`;
        }

        loadLayers();
    }

    function markLayupDirty() {
        layupHasUnsavedChanges = true;
        const indicator = document.getElementById('unsaved-indicator');
        if (indicator) indicator.classList.remove('hidden');
        
        const btn = document.getElementById('saveChangesBtn');
        if (btn) {
            btn.className = 'inline-flex items-center gap-1.5 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-sm font-medium transition shadow-sm ring-2 ring-amber-300';
        }
    }

    function safeNavigate(view, data = null) {
        if (currentView === 'layup-detail' && layupHasUnsavedChanges) {
            const confirmed = confirm(
                'Anda memiliki perubahan nama/status yang belum disimpan.\n\nKlik OK untuk meninggalkan halaman tanpa menyimpan, atau Cancel untuk kembali dan menyimpan.'
            );
            if (!confirmed) return;
        }
        layupHasUnsavedChanges = false;
        navigate(view, data);
    }

    async function duplicateLayup() {
        if (!currentLayup || !currentSupplier) return;
        const btn = document.getElementById('duplicateBtn');
        if (btn) { btn.textContent = 'Duplicating…'; btn.disabled = true; }
        try {
            const newLayup = await apiPost(
                `/suppliers/${currentSupplier.id}/layups/${currentLayup.id}/duplicate`
            );
            toast(`Layup duplicated as "${newLayup.name}"`);
            currentLayup = newLayup;
            navigate('layup-detail');
        } catch (e) {
            toast(e.message ?? 'Duplicate failed', 'error');
            if (btn) { btn.textContent = 'Duplicate'; btn.disabled = false; }
        }
    }

    async function saveLayupChanges() {
        if (!currentLayup || !currentSupplier) return;

        const nameInput  = document.getElementById('layupInlineNameInput');
        const statusInput = document.getElementById('layupInlineStatusInput');
        const name   = nameInput?.value.trim() ?? currentLayup.name;
        const status = statusInput?.value ?? currentLayup.status;

        if (!name) { toast('Nama layup tidak boleh kosong', 'error'); nameInput?.focus(); return; }

        const btn = document.getElementById('saveChangesBtn');
        if (btn) { btn.innerHTML = `<svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 12a8 8 0 018-8v8z"/></svg> Saving…`; btn.disabled = true; }

        try {
            const updated = await apiPut(
                `/suppliers/${currentSupplier.id}/layups/${currentLayup.id}`,
                { name, status }
            );
            currentLayup = { ...currentLayup, ...updated };
            layupHasUnsavedChanges = false;

            const setEl = (id, val) => { const e = document.getElementById(id); if (e) e.textContent = val; };
            setEl('bc-layup-name', currentLayup.name);
            setEl('layup-detail-title', `Layup Specification: L-${String(currentLayup.id).padStart(3,'0')}-X`);

            const statusEl = document.getElementById('layup-detail-status');
            if (statusEl) {
                const map = { active: 'bg-green-100 text-green-800 border-green-200', draft: 'bg-yellow-100 text-yellow-800 border-yellow-200', archived: 'bg-gray-100 text-gray-500 border-gray-200' };
                const dotMap = { active: 'bg-green-500', draft: 'bg-yellow-400', archived: 'bg-gray-400' };
                const s = currentLayup.status || 'active';
                statusEl.className = `inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border capitalize ${map[s]||map.active}`;
                statusEl.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${dotMap[s]||dotMap.active}"></span>${s}`;
            }

            const indicator = document.getElementById('unsaved-indicator');
            if (indicator) indicator.classList.add('hidden');

            toast('Changes saved');
        } catch (e) {
            toast(e.message ?? 'Save failed', 'error');
        } finally {
            if (btn) {
                btn.className = 'inline-flex items-center gap-1.5 px-4 py-2 bg-green-700 hover:bg-green-800 text-white rounded-lg text-sm font-medium transition shadow-sm';
                btn.innerHTML = `<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg> Save Changes`;
                btn.disabled = false;
            }
        }
    }

    async function loadLayers() {
        const el = document.getElementById('layersTableBody');
        if (!el) return;
        el.innerHTML = '<div class="py-12 text-center"><div class="spinner"></div></div>';
        try {
            const res = await apiGet(`/suppliers/${currentSupplier.id}/layups/${currentLayup.id}/layers`);
            layersData = Array.isArray(res) ? res : (res.data ?? []);
            renderLayersTable();
            renderVisualizer();
            updateLayupStats();
        } catch (e) {
            el.innerHTML = `<div class="py-12 text-center text-red-500 text-sm">${escHtml(e.message ?? 'Failed to load layers.')}</div>`;
        }
    }

    function updateLayupStats() {
        const total = layersData.reduce((s, l) => s + parseFloat(l.thickness || 0), 0);
        const setEl = (id, val) => { const e = document.getElementById(id); if (e) e.textContent = val; };
        setEl('layup-total-thickness', total.toFixed(1));
        setEl('layup-ply-count', layersData.length);
        const note = document.getElementById('layup-engineering-note');
        if (note) note.classList.toggle('hidden', layersData.length === 0);
    }

    function renderLayersTable() {
        const el = document.getElementById('layersTableBody');
        if (!el) return;
        if (!layersData.length) {
            el.innerHTML = `<div class="py-16 text-center">
                <div class="text-4xl mb-3">📐</div>
                <h3 class="font-serif-display text-lg text-gray-800 mb-1">No layers yet</h3>
                <p class="text-sm text-gray-500 mb-4">Add the first layer to this layup.</p>
                <button onclick="openLayerModal()" class="inline-flex items-center gap-1.5 bg-green-700 text-white px-3 py-1.5 rounded-lg text-sm font-medium">+ Add Layer</button>
            </div>`;
            return;
        }
        const total = layersData.reduce((s, l) => s + parseFloat(l.thickness || 0), 0);
        const rows = layersData.map(l => {
            const isTrans = Math.abs(parseFloat(l.angle || 0)) >= 45;
            const angleBadge = isTrans
                ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold border bg-orange-50 text-orange-700 border-orange-200">↻ ${l.angle}°</span>`
                : `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold border bg-sky-50 text-sky-700 border-sky-200">↑ ${l.angle}°</span>`;
            return `<tr class="hover:bg-gray-50 transition-colors">
                <td class="px-4 py-3 text-center">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md border border-gray-200 text-xs text-gray-500">${l.layer_order}</span>
                </td>
                <td class="px-4 py-3 text-center text-sm font-semibold text-gray-800">${l.thickness}mm</td>
                <td class="px-4 py-3 text-center text-sm text-gray-500">${l.width}mm</td>
                <td class="px-4 py-3 text-center">${angleBadge}</td>
                <td class="px-4 py-3 text-right">
                    <button onclick="deleteLayer(${l.id})" class="text-gray-300 hover:text-red-500 font-bold text-lg leading-none transition-colors" title="Delete">×</button>
                </td>
            </tr>`;
        }).join('');
        el.innerHTML = `
        <table class="w-full text-left">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider text-center">Order</th>
                    <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider text-center">Thickness</th>
                    <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider text-center">Width</th>
                    <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider text-center">Angle</th>
                    <th class="px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider text-right">Del</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">${rows}</tbody>
        </table>
        <div class="px-4 py-2.5 border-t border-gray-200 bg-gray-50 flex items-center justify-between text-xs text-gray-500">
            <span>Showing ${layersData.length} layers</span>
            <span>Calculated Sum: ${total.toFixed(2)} mm</span>
        </div>`;
    }

    function renderVisualizer() {
        const el = document.getElementById('visLayers');
        if (!el) return;
        if (!layersData.length) {
            el.innerHTML = '<div class="py-20 text-center text-sm text-gray-400">No layers added yet</div>';
            return;
        }
        
        const blocksHtml = layersData.map(l => {
            const isTrans = Math.abs(parseFloat(l.angle || 0)) >= 45;
            
            const h = Math.max(30, Math.min(80, parseFloat(l.thickness) * 1.5));
            const orientationClass = isTrans ? 'transverse' : 'longitudinal';
            
            return `
            <div class="layer-block ${orientationClass} mb-1" style="height:${h}px;">
                <div class="flex items-center gap-6">
                    <span class="opacity-90 tracking-wide">L${l.layer_order} (${l.thickness}mm)</span>
                </div>
                <span class="absolute right-4 opacity-60 font-sans text-sm">${isTrans ? '↻' : '↑'}</span>
            </div>`;
        }).join('');

        el.innerHTML = `
        <div class="relative py-12 flex justify-center bg-white rounded-lg shadow-[0px_0px_20px_rgba(0,0,0,0.03)] border border-gray-50 mx-4 my-2">
            
            <div class="vis-axis-line hidden sm:block"></div>
            
            <div class="absolute left-1 top-2 hidden sm:flex flex-col z-10 bg-white pr-2 py-1">
                <span class="text-[9px] font-bold text-gray-500 uppercase tracking-widest leading-tight">TOP</span>
                <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest leading-tight">(OUTSIDE)</span>
            </div>
            
            <div class="absolute left-1 bottom-2 hidden sm:flex flex-col z-10 bg-white pr-2 py-1">
                <span class="text-[9px] font-bold text-gray-500 uppercase tracking-widest leading-tight">BOTTOM</span>
                <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest leading-tight">(INSIDE)</span>
            </div>

            <div class="flex flex-col items-center z-10 relative">
                ${blocksHtml}
            </div>
            
        </div>`;
    }

    async function deleteLayer(id) {
        if (!confirm('Delete this layer?')) return;
        try {
            await apiDel(`/suppliers/${currentSupplier.id}/layups/${currentLayup.id}/layers/${id}`);
            toast('Layer deleted');
            loadLayers();
        } catch { toast('Delete failed', 'error'); }
    }

    // ===================== LAYER MODAL =====================
    function openLayerModal() {
        const nextOrder = layersData.length ? Math.max(...layersData.map(l => l.layer_order)) + 1 : 1;
        const html = `
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-[200] p-4" id="layerModal">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-sm animate-modal">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="font-serif-display text-lg text-gray-900">Add Layer</h3>
                    <button onclick="closeModal('layerModal')" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition text-lg">&times;</button>
                </div>
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Layer Order</label>
                            <input id="layerOrderInput" type="number" value="${nextOrder}" min="1"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition"/>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Thickness (mm) <span class="text-red-500">*</span></label>
                            <input id="layerThicknessInput" type="number" step="0.5" placeholder="40"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition"/>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Width (mm)</label>
                            <input id="layerWidthInput" type="number" value="1200"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition"/>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Angle</label>
                            <select id="layerAngleInput" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition">
                                <option value="0">0° — Longitudinal</option>
                                <option value="90">90° — Transverse</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-2 rounded-b-xl">
                    <button onclick="closeModal('layerModal')" class="px-4 py-2 border border-gray-200 bg-white rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Cancel</button>
                    <button onclick="saveLayer()" id="saveLayerBtn" class="px-4 py-2 bg-green-700 hover:bg-green-800 text-white rounded-lg text-sm font-medium transition shadow-sm">Save Layer</button>
                </div>
            </div>
        </div>`;
        document.body.insertAdjacentHTML('beforeend', html);
        document.getElementById('layerThicknessInput').focus();
    }

    async function saveLayer() {
        const thickness = parseFloat(document.getElementById('layerThicknessInput').value);
        if (!thickness || thickness <= 0) { toast('Thickness is required.', 'error'); return; }
        const btn = document.getElementById('saveLayerBtn');
        btn.textContent = 'Saving…'; btn.disabled = true;
        const body = {
            layer_order: parseInt(document.getElementById('layerOrderInput').value),
            thickness,
            width: parseFloat(document.getElementById('layerWidthInput').value) || 1200,
            angle: parseFloat(document.getElementById('layerAngleInput').value) || 0,
        };
        try {
            await apiPost(`/suppliers/${currentSupplier.id}/layups/${currentLayup.id}/layers`, body);
            toast('Layer added');
            closeModal('layerModal');
            loadLayers();
        } catch (e) {
            toast(e.message ?? 'Save failed', 'error');
        } finally { btn.textContent = 'Save Layer'; btn.disabled = false; }
    }

    // ===================== IMPORT MODAL =====================
    function openImportModal() {
        importFileData = null; importConflicts = []; importResolutionMap = {};
        const html = `
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-[200] p-4" id="importModal">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl animate-modal">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="font-serif-display text-xl text-gray-900">Import Layup Data</h3>
                    <button onclick="closeModal('importModal')" class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition text-lg">&times;</button>
                </div>
                <div class="p-6 space-y-4">
                    <div id="importDropzone" ondragover="event.preventDefault();this.classList.add('border-green-500','bg-green-50')" ondragleave="this.classList.remove('border-green-500','bg-green-50')" ondrop="handleDrop(event)"
                        class="relative border-2 border-dashed border-gray-300 rounded-xl p-12 text-center cursor-pointer hover:border-green-500 hover:bg-green-50 transition-colors">
                        <input type="file" id="importFileInput" accept=".json,.csv" onchange="handleFileSelect(event)"
                            class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"/>
                        <div class="text-green-600 text-3xl mb-2">☁</div>
                        <p class="text-sm text-gray-600"><span class="font-semibold text-green-700">Click to upload</span> or drag and drop</p>
                        <p class="text-xs text-gray-400 mt-1">CSV or JSON up to 10MB</p>
                        <div id="filePill" class="mt-3"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Conflict Resolution Strategy</label>
                        <select id="importStrategy" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition">
                            <option value="skip">Skip conflicts (Default)</option>
                            <option value="overwrite">Overwrite</option>
                            <option value="duplicate">Duplicate</option>
                            <option value="manual">Manual Review</option>
                        </select>
                    </div>
                    <label class="flex items-start gap-3 border border-gray-200 rounded-lg p-3 cursor-pointer hover:bg-gray-50 transition">
                        <input type="checkbox" id="dryRunCheck" class="mt-0.5 accent-green-700"/>
                        <div>
                            <div class="text-sm font-semibold text-gray-800">Run as Dry Run</div>
                            <div class="text-xs text-gray-500 mt-0.5">Simulate the import process without saving changes to the database.</div>
                        </div>
                    </label>
                    <div id="importConflictAlert" class="hidden rounded-lg p-3 border">
                        <div class="flex items-center gap-2 text-sm font-semibold" id="conflictAlertInner">
                            <span>⚠</span><span id="conflictAlertText">Potential Conflicts Detected</span>
                        </div>
                        <p id="conflictAlertDesc" class="text-xs mt-1"></p>
                        <button onclick="openConflictResolution()" class="mt-2 text-xs font-semibold text-green-700 hover:underline">View & Resolve →</button>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end gap-2 rounded-b-xl">
                    <button onclick="closeModal('importModal')" class="px-4 py-2 border border-gray-200 bg-white rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Cancel</button>
                    <button onclick="runDryRun()" id="dryRunBtn" class="px-4 py-2 border border-gray-200 bg-white rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">🧪 Dry Run</button>
                    <button onclick="confirmImport()" id="confirmImportBtn" class="px-4 py-2 bg-green-700 hover:bg-green-800 text-white rounded-lg text-sm font-medium transition shadow-sm">✓ Confirm Import</button>
                </div>
            </div>
        </div>`;
        document.body.insertAdjacentHTML('beforeend', html);
    }

    function handleFileSelect(e) { const f = e.target.files[0]; if (f) readImportFile(f); }
    function handleDrop(e) {
        e.preventDefault();
        document.getElementById('importDropzone')?.classList.remove('border-green-500','bg-green-50');
        const f = e.dataTransfer.files[0];
        if (f) readImportFile(f);
    }
    function readImportFile(file) {
        const reader = new FileReader();
        reader.onload = ev => {
            try {
                importFileData = JSON.parse(ev.target.result);
                const pill = document.getElementById('filePill');
                if (pill) pill.innerHTML = `<span class="inline-flex items-center gap-1.5 bg-green-100 text-green-800 rounded-full px-3 py-1 text-xs font-semibold">📄 ${escHtml(file.name)}</span>`;
            } catch { toast('Invalid JSON file', 'error'); }
        };
        reader.readAsText(file);
    }

    async function runDryRun() {
        if (!importFileData) { toast('Please select a file first', 'error'); return; }
        const btn = document.getElementById('dryRunBtn');
        btn.textContent = 'Analyzing…'; btn.disabled = true;
        try {
            const res = await fetch(`${BASE}/suppliers/${currentSupplier.id}/import/dry-run`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ payload: importFileData }),
            });
            const data = await res.json();
            importConflicts = data.conflicts ?? [];
            const alertEl = document.getElementById('importConflictAlert');
            const inner = document.getElementById('conflictAlertInner');
            const descEl = document.getElementById('conflictAlertDesc');
            alertEl.classList.remove('hidden');
            if (data.has_conflicts) {
                alertEl.className = 'rounded-lg p-3 border bg-yellow-50 border-yellow-300';
                inner.className = 'flex items-center gap-2 text-sm font-semibold text-yellow-800';
                document.getElementById('conflictAlertText').textContent = 'Potential Conflicts Detected';
                descEl.className = 'text-xs mt-1 text-yellow-700';
                descEl.textContent = `${data.conflict_count} Layup(s) differ significantly from current records.`;
            } else {
                alertEl.className = 'rounded-lg p-3 border bg-green-50 border-green-300';
                inner.className = 'flex items-center gap-2 text-sm font-semibold text-green-800';
                document.getElementById('conflictAlertText').textContent = 'No Conflicts — Ready to Import';
                descEl.className = 'text-xs mt-1 text-green-700';
                descEl.textContent = 'All incoming data is compatible with existing records.';
            }
            toast('Dry run complete');
        } catch (e) {
            toast(e.message ?? 'Dry run failed', 'error');
        } finally { btn.textContent = '🧪 Dry Run'; btn.disabled = false; }
    }

    async function confirmImport() {
        if (!importFileData) { toast('Please select a file first', 'error'); return; }
        
        const strategy  = document.getElementById('importStrategy').value;
        const isDry     = document.getElementById('dryRunCheck').checked;
        
        if (isDry) { await runDryRun(); return; }

        const btn = document.getElementById('confirmImportBtn');
        btn.textContent = 'Checking…'; btn.disabled = true;

        try {
            const dryRes = await fetch(`${BASE}/suppliers/${currentSupplier.id}/import/dry-run`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ payload: importFileData }),
            });
            const dryData = await dryRes.json();
            importConflicts = dryData.conflicts ?? [];

            if (dryData.has_conflicts) {
                btn.textContent = '✓ Confirm Import'; btn.disabled = false;

                if (strategy === 'manual') {
                    openConflictResolution();
                    return;
                }

                if (strategy === 'skip' || strategy === 'overwrite' || strategy === 'duplicate') {
                    const msg = strategy === 'skip'
                        ? `${dryData.conflict_count} layup konflik akan di-SKIP. Lanjutkan?`
                        : strategy === 'overwrite'
                        ? `${dryData.conflict_count} layup konflik akan di-OVERWRITE (data lama diganti). Lanjutkan?`
                        : `${dryData.conflict_count} layup konflik akan di-DUPLICATE (disalin sebagai Copy). Lanjutkan?`;

                    if (!confirm(msg)) return;
                }
            }
        } catch (e) {
            btn.textContent = '✓ Confirm Import'; btn.disabled = false;
            toast(e.message ?? 'Failed to check conflicts', 'error');
            return;
        }

        btn.textContent = 'Importing…'; btn.disabled = true;
        try {
            const res = await fetch(`${BASE}/suppliers/${currentSupplier.id}/import`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ payload: importFileData, strategy }),
            });
            const data = await res.json();
            if (data.success) {
                toast(data.message ?? 'Import complete');
                closeModal('importModal');
                loadLayups();
            } else {
                toast(data.message ?? 'Import failed', 'error');
            }
        } catch (e) {
            toast(e.message ?? 'Import failed', 'error');
        } finally {
            btn.textContent = '✓ Confirm Import'; btn.disabled = false;
        }
    }

    // ===================== CONFLICT RESOLUTION =====================
    function openConflictResolution() {
        if (!importConflicts.length) { toast('No conflicts to resolve', 'error'); return; }
        conflictIndex = 0;
        importResolutionMap = {};
        renderConflictModal();
    }

    function renderConflictModal() {
        const existing = document.getElementById('conflictModal');
        if (existing) existing.remove();

        const c = importConflicts[conflictIndex];
        const discrepancies = c?.discrepancies ?? [];

        const changedOrders = new Set(discrepancies.map(d => Number(d.layer_order)));

        const existMap = {}, incomMap = {};
        if (c.existing_layers && c.existing_layers.length) {
            c.existing_layers.forEach(l => { existMap[Number(l.layer_order)] = l; });
        } else {
            discrepancies.forEach(d => { if (d.existing) existMap[Number(d.layer_order)] = d.existing; });
        }

        if (c.incoming_layers && c.incoming_layers.length) {
            c.incoming_layers.forEach(l => { incomMap[Number(l.layer_order)] = l; });
        } else {
            discrepancies.forEach(d => { if (d.incoming) incomMap[Number(d.layer_order)] = d.incoming; });
        }

        const allOrdersSet = new Set([...Object.keys(existMap), ...Object.keys(incomMap)].map(Number));
        const allOrders = [...allOrdersSet].sort((a, b) => a - b);

        const renderAllRows = (map, isIncoming) => allOrders.map(order => {
            const row = map[order];
            const isDifferent = changedOrders.has(order);

            if (!row) {
                const missingCls = isDifferent ? 'bg-red-50 text-red-400' : 'text-gray-300';
                return `<tr class="${isDifferent ? 'bg-red-50' : ''}">
                    <td class="px-4 py-3 font-semibold ${missingCls}">${order}</td>
                    <td class="px-4 py-3 ${missingCls}">—</td>
                    <td class="px-4 py-3 ${missingCls}">—</td>
                    <td class="px-4 py-3 ${missingCls}">—</td>
                </tr>`;
            }

            if (isDifferent) {
                const rowBg = isIncoming ? 'bg-red-50' : 'bg-red-50';
                const textCls = isIncoming ? 'text-red-600 font-semibold' : 'text-red-500';
                return `<tr class="${rowBg} border-b border-red-100">
                    <td class="px-4 py-3 font-bold ${textCls}">${order}</td>
                    <td class="px-4 py-3 ${textCls}">${row.thickness ?? '—'}</td>
                    <td class="px-4 py-3 ${textCls}">${row.width ?? '—'}</td>
                    <td class="px-4 py-3 ${textCls}">${row.angle ?? '—'}</td>
                </tr>`;
            }

            return `<tr class="border-b border-gray-100 hover:bg-gray-50">
                <td class="px-4 py-3 font-semibold text-gray-700">${order}</td>
                <td class="px-4 py-3 text-gray-600">${row.thickness ?? '—'}</td>
                <td class="px-4 py-3 text-gray-600">${row.width ?? '—'}</td>
                <td class="px-4 py-3 text-gray-600">${row.angle ?? '—'}</td>
            </tr>`;
        }).join('');

        const conflictListItems = importConflicts.map((item, i) => {
            const isResolved = importResolutionMap[item.layup_name] !== undefined;
            const isSel = i === conflictIndex;

            let statusIcon = '<div class="w-2 h-2 rounded-full bg-red-500 flex-shrink-0 mt-1"></div>';
            let cls = 'conflict-sidebar-item pending';
            let subtext = `Conflict in layers ${item.discrepancies?.map(d => d.layer_order).join(', ')}`;
            let resolution = '';

            if (isResolved) {
                const action = importResolutionMap[item.layup_name] === 'keep' ? 'Kept existing' : 'Accepted new';
                statusIcon = '<svg class="w-4 h-4 text-green-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>';
                cls = 'conflict-sidebar-item resolved';
                subtext = `<span class="text-green-600 font-medium">${action}</span>`;
            }
            if (isSel) {
                cls = 'conflict-sidebar-item active shadow-sm';
            }

            return `<div class="px-4 py-3 cursor-pointer border-b border-gray-100 ${cls} flex items-start justify-between gap-2" onclick="selectConflict(${i})">
                <div class="min-w-0">
                    <div class="text-sm font-bold text-gray-800 mb-0.5 truncate">${escHtml(item.layup_name)}</div>
                    <div class="text-xs text-gray-500">${subtext}</div>
                </div>
                <div class="mt-0.5 flex-shrink-0">${statusIcon}</div>
            </div>`;
        }).join('');

        const allResolved = Object.keys(importResolutionMap).length === importConflicts.length;
        const resolvedCount = Object.keys(importResolutionMap).length;

        const fileInput = document.getElementById('importFileInput');
        const fileName = fileInput && fileInput.files[0] ? fileInput.files[0].name : 'Data.json';

        const html = `
        <div class="fixed inset-0 bg-gray-900/60 flex items-center justify-center z-[300] p-4 md:p-6" id="conflictModal">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-5xl animate-modal flex flex-col" style="height:88vh; max-height:860px;">

                <div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between flex-shrink-0">
                    <div class="min-w-0 pr-4">
                        <div class="flex items-center gap-3 flex-wrap mb-1">
                            <h3 class="font-serif-display text-lg text-gray-900 truncate">Conflict Resolution: Import [${escHtml(fileName)}]</h3>
                            <span class="text-[10px] font-bold px-2 py-0.5 bg-orange-100 text-orange-800 rounded-md uppercase tracking-wider flex-shrink-0">Needs Review</span>
                        </div>
                        <p class="text-xs text-gray-500">Review discrepancies between incoming data and existing records. Red rows indicate differences.</p>
                    </div>
                    <button onclick="closeModal('conflictModal')" class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition text-xl flex-shrink-0">&times;</button>
                </div>

                <div class="flex flex-1 overflow-hidden">

                    <div class="w-64 border-r border-gray-200 flex-shrink-0 flex flex-col bg-white">
                        <div class="px-4 py-3 bg-gray-50 border-b border-gray-200">
                            <div class="text-xs font-bold text-gray-700 flex items-center gap-1.5">
                                <span class="text-red-500">⚠</span>
                                Conflicting Layups (${importConflicts.length})
                            </div>
                            <div class="text-xs text-gray-400 mt-0.5">${resolvedCount} of ${importConflicts.length} resolved</div>
                        </div>
                        <div class="overflow-y-auto flex-1">
                            ${conflictListItems}
                        </div>
                        <div class="p-4 border-t border-gray-200">
                            <button onclick="closeModal('conflictModal');closeModal('importModal')"
                                class="w-full px-4 py-2 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                                Cancel Import
                            </button>
                        </div>
                    </div>

                    <div class="flex-1 flex flex-col bg-gray-50 overflow-hidden">

                        ${c ? `
                        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between flex-shrink-0 bg-white">
                            <div class="flex items-center gap-3">
                                <h2 class="text-base font-bold text-gray-900">${escHtml(c.layup_name)}</h2>
                                <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider">${discrepancies.length} DIFF</span>
                                <span class="bg-gray-100 text-gray-600 text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider">${allOrders.length} TOTAL LAYERS</span>
                            </div>
                            <div class="text-xs text-gray-500 flex items-center gap-1.5">
                                <div class="w-2 h-2 rounded-full bg-red-500"></div> Red rows = differences
                            </div>
                        </div>

                        <div class="flex-1 overflow-y-auto p-6">
                            <div class="grid grid-cols-2 gap-5">

                                <div class="bg-white border border-gray-200 rounded-xl shadow-sm flex flex-col overflow-hidden">
                                    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                                        <div>
                                            <div class="flex items-center gap-2 font-bold text-gray-800 text-sm mb-0.5">
                                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path></svg>
                                                Existing Version
                                            </div>
                                            <div class="text-xs text-gray-400">Current database record</div>
                                        </div>
                                        <div class="w-2.5 h-2.5 rounded-full" style="background:#e8d5b0"></div>
                                    </div>

                                    <div class="flex-1 overflow-y-auto">
                                        <table class="w-full text-left text-sm">
                                            <thead class="bg-gray-50 sticky top-0">
                                                <tr>
                                                    <th class="px-4 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Order</th>
                                                    <th class="px-4 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Thickness<br/>(mm)</th>
                                                    <th class="px-4 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Width<br/>(mm)</th>
                                                    <th class="px-4 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Angle<br/>(°)</th>
                                                </tr>
                                            </thead>
                                            <tbody>${renderAllRows(existMap, false)}</tbody>
                                        </table>
                                    </div>

                                    <div class="p-4 border-t border-gray-100 bg-gray-50">
                                        <button onclick="resolveConflict('keep')"
                                            class="w-full flex items-center justify-center gap-2 py-2.5 border-2 border-gray-400 text-gray-700 bg-white rounded-lg text-sm font-bold hover:bg-gray-50 hover:border-gray-500 transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                                            Keep Existing <span class="text-xs font-normal text-gray-400 ml-1">(skip changes)</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="bg-white border border-green-300 rounded-xl shadow-sm flex flex-col overflow-hidden relative">
                                    <div class="absolute top-0 left-0 w-full h-1 bg-green-600"></div>
                                    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                                        <div>
                                            <div class="flex items-center gap-2 font-bold text-green-800 text-sm mb-0.5">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                                Importing Version
                                            </div>
                                            <div class="text-xs text-gray-400">Data from uploaded file</div>
                                        </div>
                                        <div class="w-2.5 h-2.5 rounded-full bg-green-600"></div>
                                    </div>

                                    <div class="flex-1 overflow-y-auto">
                                        <table class="w-full text-left text-sm">
                                            <thead class="bg-green-50 sticky top-0">
                                                <tr>
                                                    <th class="px-4 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Order</th>
                                                    <th class="px-4 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Thickness<br/>(mm)</th>
                                                    <th class="px-4 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Width<br/>(mm)</th>
                                                    <th class="px-4 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Angle<br/>(°)</th>
                                                </tr>
                                            </thead>
                                            <tbody>${renderAllRows(incomMap, true)}</tbody>
                                        </table>
                                    </div>

                                    <div class="p-4 border-t border-gray-100 bg-gray-50">
                                        <button onclick="resolveConflict('accept')"
                                            class="w-full flex items-center justify-center gap-2 py-2.5 bg-green-700 text-white rounded-lg text-sm font-bold hover:bg-green-800 transition shadow-sm">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                            Accept New <span class="text-xs font-normal opacity-75 ml-1">(apply changes)</span>
                                        </button>
                                    </div>
                                </div>

                            </div>
                        </div>
                        ` : `
                        <div class="flex-1 flex flex-col items-center justify-center text-gray-400">
                            <svg class="w-12 h-12 mb-3 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                            <p class="text-sm">Select a conflict from the list to review.</p>
                        </div>
                        `}

                        <div class="px-6 py-4 border-t border-gray-200 bg-white flex items-center justify-between flex-shrink-0">
                            <button onclick="prevConflict()"
                                class="flex items-center gap-1.5 text-sm font-bold text-gray-600 hover:text-green-700 transition ${conflictIndex === 0 ? 'opacity-30 cursor-not-allowed pointer-events-none' : ''}"
                                ${conflictIndex === 0 ? 'disabled' : ''}>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                                Previous Conflict
                            </button>

                            <div class="text-xs font-bold text-gray-500 uppercase tracking-widest">
                                ${conflictIndex + 1} of ${importConflicts.length} DISCREPANCIES
                            </div>

                            ${allResolved
                                ? `<button data-apply-btn onclick="applyManualResolutions()"
                                    class="flex items-center gap-2 text-sm font-bold text-white bg-green-700 hover:bg-green-800 transition px-4 py-2 rounded-lg shadow-sm">
                                    Apply All Resolutions
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                </button>`
                                : `<button onclick="nextConflict()"
                                    class="flex items-center gap-1.5 text-sm font-bold text-gray-600 hover:text-green-700 transition ${conflictIndex >= importConflicts.length - 1 ? 'opacity-30 cursor-not-allowed pointer-events-none' : ''}"
                                    ${conflictIndex >= importConflicts.length - 1 ? 'disabled' : ''}>
                                    Next Conflict
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                </button>`
                            }
                        </div>
                    </div>
                </div>
            </div>
        </div>`;

        document.body.insertAdjacentHTML('beforeend', html);
    }

    function selectConflict(i) { conflictIndex = i; renderConflictModal(); }
    function prevConflict() { if (conflictIndex > 0) { conflictIndex--; renderConflictModal(); } }
    function nextConflict() { if (conflictIndex < importConflicts.length - 1) { conflictIndex++; renderConflictModal(); } }

    function resolveConflict(resolution) {
        const c = importConflicts[conflictIndex];
        if (!c) return;
        importResolutionMap[c.layup_name] = resolution;
        if (conflictIndex < importConflicts.length - 1) {
            conflictIndex++;
        }
        renderConflictModal();
    }

    async function applyManualResolutions() {
        const unresolvedCount = importConflicts.filter(
            c => importResolutionMap[c.layup_name] === undefined
        ).length;

        if (unresolvedCount > 0) {
            toast(`Masih ada ${unresolvedCount} konflik belum diputuskan`, 'error');
            return;
        }

        const resolutions = {};
        for (const [layupName, resolution] of Object.entries(importResolutionMap)) {
            resolutions[layupName] = resolution;
        }

        const btn = document.querySelector('#conflictModal [data-apply-btn]');
        if (btn) { btn.textContent = 'Applying…'; btn.disabled = true; }

        try {
            const res = await fetch(`${BASE}/suppliers/${currentSupplier.id}/import`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    payload: importFileData,
                    strategy: 'manual',
                    resolutions
                }),
            });
            const data = await res.json();
            if (data.success) {
                toast(data.message ?? 'Import complete');
                closeModal('conflictModal');
                closeModal('importModal');
                loadLayups();
            } else {
                toast(data.message ?? 'Import failed', 'error');
            }
        } catch (e) {
            toast(e.message ?? 'Import failed', 'error');
            if (btn) { btn.textContent = 'Apply All Resolutions'; btn.disabled = false; }
        }
    }

    // ===================== UTILS =====================
    function closeModal(id) { document.getElementById(id)?.remove(); }
    function escHtml(str) {
        return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function escAttr(str) { return String(str ?? '').replace(/'/g,'&#39;').replace(/"/g,'&quot;'); }
    function escJs(str)   { return String(str ?? '').replace(/\\/g,'\\\\').replace(/'/g,"\\'"); }

    // ===================== INIT =====================
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('a[href^="{{ url('') }}"]').forEach(link => {
            link.addEventListener('click', (e) => {
                const url = new URL(link.href);
                if (url.pathname.includes('/layups') || url.searchParams.get('view') === 'layups') {
                    e.preventDefault();
                    navigate('global-layups');
                } else if (url.pathname.includes('/layers') || url.searchParams.get('view') === 'layers') {
                    e.preventDefault();
                    navigate('global-layers');
                } else if (url.pathname === '/' || url.pathname === '/suplayer') {
                    e.preventDefault();
                    navigate('suppliers');
                }
            });
        });

        const nav = document.getElementById('top-nav-links');
        if (nav) {
            originalNavHtml = nav.innerHTML; 
        }

        const params = new URLSearchParams(window.location.search);
        if (params.get('view') === 'layups' || window.location.pathname.includes('/layups')) {
            currentView = 'global-layups';
        } else if (params.get('view') === 'layers' || window.location.pathname.includes('/layers')) {
            currentView = 'global-layers';
        } else {
            currentView = 'suppliers';
        }
        
        updateTopNav(currentView);
        renderView();
    });

    window.addEventListener('beforeunload', (e) => {
        if (currentView === 'layup-detail' && layupHasUnsavedChanges) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
    
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            ['conflictModal','importModal','layerModal','layupModal','supplierModal'].forEach(id => closeModal(id));
        }
    });
    </script>
</x-app-layout>