@extends('layouts.app')

@section('title', 'LRS')
@section('description', 'Editor Logical Record Structure (LRS) dengan dukungan PK, FK, notasi crow\'s foot, impor/ekspor CSV, SQLite .db, dan PNG.')

@section('actions')
@verbatim
<label class="btn" for="file"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" aria-hidden="true"><path d="M12 15V4"/><path d="M8 8l4-4 4 4"/><path d="M4 15v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4"/></svg><span>Impor CSV / .db</span><input type="file" id="file" accept=".csv,.db,.sqlite,.sqlite3,.zip"></label>
<button type="button" id="undo" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" aria-hidden="true"><path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 1 1 0 12h-2"/></svg><span>Urungkan impor</span></button>
<div class="menu-sep" aria-hidden="true"></div>
<div id="exp" hidden>
    <button type="button" id="csv"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="1"/><path d="M3 10h18M9 10v10M15 10v10"/></svg><span>Ekspor CSV</span></button>
    <button type="button" id="dbx"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" aria-hidden="true"><ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v6c0 1.66 3.58 3 8 3s8-1.34 8-3V6"/><path d="M4 12v6c0 1.66 3.58 3 8 3s8-1.34 8-3v-6"/></svg><span>Ekspor .db</span></button>
</div>
<button type="button" id="png" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="1"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 15l-5-5L5 20"/></svg><span>Ekspor PNG</span></button>
@endverbatim
@endsection

@section('content')
@verbatim
<div id="msg" class="status-bar" role="status" aria-live="polite"></div>
<div class="mobile-switch" role="group" aria-label="Pilih panel">
    <button type="button" data-pane="canvas" aria-pressed="true">Diagram</button>
    <button type="button" data-pane="editor" aria-pressed="false">Skema</button>
</div>
<main id="main-content" class="workspace" data-pane="canvas">
    <aside class="sidebar">
        <section class="panel-section grow">
            <div class="panel-head">
                <h1><label for="src">Skema LRS</label></h1>
                <span id="meta" class="panel-meta" aria-live="polite">0 tabel</span>
            </div>
            <textarea id="src" class="schema-editor" spellcheck="false" placeholder="table nama_tabel&#10;  id Bigint pk&#10;  nama Varchar"></textarea>
            <div id="err" class="err-box" role="alert"></div>
            <details class="syntax-details">
                <summary>Panduan sintaks</summary>
                <dl class="syntax-body">
                    <dt>Tabel</dt><dd><code>table nama</code></dd>
                    <dt>Kolom</dt><dd><code>nama tipe pk|fk</code></dd>
                    <dt>Relasi</dt><dd><code>rel a.id 01:1M b.a_id</code></dd>
                    <dt>Simbol</dt><dd><code>1</code>, <code>01</code>, <code>M</code>, <code>1M</code>, <code>0M</code></dd>
                </dl>
            </details>
        </section>
        <section class="panel-section">
            <h2>Relasi baru</h2>
            <div>
                <label class="field-label" for="a">Kolom asal</label>
                <div class="row">
                    <select id="a" aria-label="Kolom asal"></select>
                    <select id="ca" aria-label="Simbol asal"></select>
                </div>
            </div>
            <div>
                <label class="field-label" for="b">Kolom tujuan</label>
                <div class="row">
                    <select id="b" aria-label="Kolom tujuan"></select>
                    <select id="cb" aria-label="Simbol tujuan"></select>
                </div>
            </div>
            <button type="button" id="add" class="primary">Tambah relasi</button>
            <p id="rel-hint" class="note">Tambahkan minimal satu tabel dan kolom untuk membuat relasi.</p>
        </section>
    </aside>
    <div class="stage">
        <svg id="c" aria-label="Diagram database LRS">
            <g id="g"></g>
        </svg>
        <div id="empty" class="empty-state">
            <div class="empty-card">
                <h2>Belum ada tabel</h2>
                <p>Impor file CSV atau SQLite (.db) dari menu File, tulis tabel di panel Skema, atau muat contoh bawaan.</p>
                <button type="button" id="reset" class="primary">Lihat contoh</button>
            </div>
        </div>
        <div class="tools" role="toolbar" aria-label="Kontrol diagram">
            <label class="tool-check"><input type="checkbox" id="lbl"> Teks 1 / M</label>
            <span class="tool-sep" aria-hidden="true"></span>
            <button type="button" id="zout" aria-label="Perkecil diagram">&minus;</button>
            <span id="zpct" class="zoom-readout" aria-label="Skala zoom">100%</span>
            <button type="button" id="zin" aria-label="Perbesar diagram">+</button>
            <span class="tool-sep" aria-hidden="true"></span>
            <button type="button" id="tidy">Rapikan</button>
            <button type="button" id="fit">Paskan</button>
        </div>
    </div>
</main>
@endverbatim
@endsection

@section('script')
@verbatim
<script>
    const SAMPLE = `table kategori
  id Bigint pk
  nama Varchar

table produk
  id Bigint pk
  kategori_id Bigint fk
  nama Varchar
  harga Decimal

rel kategori.id 1:0M produk.kategori_id`;
    const HOME = {
        kategori: {
            x: 20,
            y: 20
        },
        produk: {
            x: 540,
            y: 20
        }
    };
    const CARD = {
        '1': '1 (tepat satu)',
        '01': '0..1',
        'M': 'M (banyak)',
        '1M': '1..M',
        '0M': '0..M'
    };
    const HEAD = 46,
        ROW = 34,
        KEY = 64,
        KEYNAME = 'diagram-db-v1';
    const $ = id => document.getElementById(id);
    const src = $('src'),
        svg = $('c'),
        g = $('g');
    let pos = structuredClone(HOME),
        view = {
            x: 0,
            y: 0,
            k: 1
        },
        tables = {},
        rels = [];
    const esc = s => s.replace(/[&<>"]/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;'
    } [c]));
    const measure = document.createElement('canvas').getContext('2d');
    measure.font = 'bold 16px Arial';

    function parse() {
        tables = Object.create(null);
        rels = [];
        const bad = [];
        let cur;
        src.value.split('\n').forEach((raw, i) => {
            const l = raw.trim();
            let m;
            if (!l || l.startsWith('//')) return;
            if (m = l.match(/^table\s+(\S+)$/i)) cur = tables[m[1]] = {
                name: m[1],
                cols: []
            };
            else if (m = l.match(/^rel\s+(\S+)\.(\S+)\s+(1M|0M|01|1|M):(1M|0M|01|1|M)\s+(\S+)\.(\S+)(\s+.*)?$/i))
                rels.push({
                    a: m[1],
                    ac: m[2],
                    s: m[3].toUpperCase(),
                    e: m[4].toUpperCase(),
                    b: m[5],
                    bc: m[6],
                    line: i + 1
                });
            else if (cur && !/^rel\s/i.test(l)) {
                const p = l.split(/\s+/),
                    k = /^(pk|fk)$/i.test(p[p.length - 1]) ? p.pop().toUpperCase() : '';
                cur.cols.push({
                    n: p[0],
                    t: p.slice(1).join(' '),
                    k
                });
            } else bad.push('Baris ' + (i + 1) + ' tidak dikenali');
        });
        rels = rels.filter(r => {
            const ok = tables[r.a]?.cols.some(c => c.n === r.ac) && tables[r.b]?.cols.some(c => c.n === r.bc);
            if (!ok) bad.push('Baris ' + r.line + ': tabel atau kolom tidak ditemukan');
            return ok;
        });
        $('err').textContent = bad[0] || '';
    }

    function layout() {
        Object.values(tables).forEach((t, i) => {
            t.w = Math.max(360, measure.measureText(t.name).width + 40, ...t.cols.map(c => measure.measureText(c.n + ' (' + c.t + ')').width + KEY + 44));
            t.h = HEAD + ROW * Math.max(1, t.cols.length);
            if (!Object.hasOwn(pos, t.name)) pos[t.name] = {
                x: 20 + (i % 3) * 560,
                y: 20 + Math.floor(i / 3) * 460
            };
        });
    }

    const rowY = (name, col) => pos[name].y + HEAD + ROW * tables[name].cols.findIndex(c => c.n === col) + ROW / 2;

    // Tabel yang sejajar dihubungkan lewat sisi kiri agar garis tidak memotong badan tabel.
    function route(r, i) {
        const A = pos[r.a],
            B = pos[r.b],
            aw = tables[r.a].w,
            bw = tables[r.b].w,
            y1 = rowY(r.a, r.ac),
            y2 = rowY(r.b, r.bc);
        let x1, x2, mx, d1, d2;
        if (B.x > A.x + aw + 100) {
            x1 = A.x + aw;
            x2 = B.x;
            d1 = 1;
            d2 = -1;
            mx = (x1 + x2) / 2
        } else if (A.x > B.x + bw + 100) {
            x1 = A.x;
            x2 = B.x + bw;
            d1 = -1;
            d2 = 1;
            mx = (x1 + x2) / 2
        } else {
            x1 = A.x;
            x2 = B.x;
            d1 = d2 = -1;
            mx = Math.min(x1, x2) - 56 - (i % 4) * 10
        }
        return {
            p: [
                [x1, y1],
                [mx, y1],
                [mx, y2],
                [x2, y2]
            ],
            d1,
            d2
        };
    }

    // Tambah lengkungan kecil saat garis vertikal memotong relasi lain.
    function path(rt, all) {
        const [a, b, c, d] = rt.p, dir = Math.sign(c[1] - b[1]);
        const hops = [];
        all.forEach(o => {
            if (o === rt) return;
            [
                [o.p[0], o.p[1]],
                [o.p[2], o.p[3]]
            ].forEach(([p, q]) => {
                if (b[0] > Math.min(p[0], q[0]) + 8 && b[0] < Math.max(p[0], q[0]) - 8 && p[1] > Math.min(b[1], c[1]) + 8 && p[1] < Math.max(b[1], c[1]) - 8) hops.push(p[1]);
            });
        });
        hops.sort((m, n) => (m - n) * dir);
        let s = `M${a}L${b}`;
        hops.forEach(y => s += `L${b[0]},${y-7*dir}A7,7 0 0 ${dir>0?1:0} ${b[0]},${y+7*dir}`);
        return s + `L${c}L${d}`;
    }

    function mark([x, y], d, type) {
        const bar = n => `<line x1="${x+d*n}" y1="${y-11}" x2="${x+d*n}" y2="${y+11}"/>`;
        const ring = n => `<circle cx="${x+d*n}" cy="${y}" r="9"/>`;
        const foot = `<path d="M${x},${y-11}L${x+d*24},${y}L${x},${y+11}"/>`;
        return {
            '1': bar(12) + bar(20),
            '01': bar(12) + ring(37),
            'M': foot,
            '1M': foot + bar(25),
            '0M': foot + ring(35)
        } [type];
    }

    const tag = ([x, y], d, type) => `<text x="${x+d*30}" y="${y-16}" text-anchor="middle" font-weight="bold">${type.endsWith('M')?'M':'1'}</text>`;

    function draw() {
        const all = rels.map(route);
        let h = all.map((rt, i) => `<path d="${path(rt,all)}"/>` + mark(rt.p[0], rt.d1, rels[i].s) + mark(rt.p[3], rt.d2, rels[i].e) + ($('lbl').checked ? tag(rt.p[0], rt.d1, rels[i].s) + tag(rt.p[3], rt.d2, rels[i].e) : '')).join('');
        Object.values(tables).forEach(t => {
            const {
                x,
                y
            } = pos[t.name], keys = t.cols.filter(c => c.k).length;
            h += `<g class="t" data-n="${esc(t.name)}"><rect x="${x}" y="${y}" width="${t.w}" height="${t.h}"/>
<text x="${x+t.w/2}" y="${y+29}" text-anchor="middle" font-weight="bold">${esc(t.name)}</text>
<line x1="${x}" y1="${y+HEAD}" x2="${x+t.w}" y2="${y+HEAD}"/><line x1="${x+KEY}" y1="${y+HEAD}" x2="${x+KEY}" y2="${y+t.h}"/>`;
            t.cols.forEach((c, i) => {
                const cy = y + HEAD + ROW * i + 22;
                h += `<text x="${x+32}" y="${cy}" text-anchor="middle" class="key-label">${c.k}</text><text x="${x+KEY+18}" y="${cy}"${c.k?' text-decoration="underline"':''}>${esc(c.n+(c.t?' ('+c.t+')':''))}</text>`;
            });
            if (keys && keys < t.cols.length) {
                const ly = y + HEAD + ROW * keys;
                h += `<line x1="${x}" y1="${ly}" x2="${x+t.w}" y2="${ly}"/>`
            }
            h += '</g>';
        });
        g.innerHTML = h;
        g.setAttribute('transform', `translate(${view.x},${view.y}) scale(${view.k})`);
        $('zpct').textContent = Math.round(view.k * 100) + '%';
    }

    function related() {
        const names = Object.keys(tables),
            next = n => rels.flatMap(r => r.a === n ? [r.b] : r.b === n ? [r.a] : []);
        const seen = new Set(),
            out = [];
        [...names].sort((a, b) => next(b).length - next(a).length).forEach(start => {
            const queue = [start];
            while (queue.length) {
                const n = queue.shift();
                if (seen.has(n)) continue;
                seen.add(n);
                out.push(n);
                queue.push(...next(n))
            }
        });
        return out;
    }

    function tidy() {
        const names = related();
        if (!names.length) return;
        const cols = Math.ceil(Math.sqrt(names.length * 1.6)),
            colW = [],
            rowH = [];
        names.forEach((n, i) => {
            const c = i % cols,
                r = i / cols | 0;
            colW[c] = Math.max(colW[c] || 0, tables[n].w);
            rowH[r] = Math.max(rowH[r] || 0, tables[n].h)
        });
        pos = {};
        names.forEach((n, i) => pos[n] = {
            x: colW.slice(0, i % cols).reduce((a, v) => a + v + 200, 0),
            y: rowH.slice(0, i / cols | 0).reduce((a, v) => a + v + 90, 0)
        });
        update();
        fit();
    }

    function save() {
        try {
            localStorage.setItem(KEYNAME, JSON.stringify({
                src: src.value,
                pos
            }))
        } catch (e) {}
    }

    function options() {
        const list = Object.values(tables).flatMap(t => t.cols.map(c => esc(t.name + '.' + c.n)));
        const hasCols = list.length > 0;
        ['a', 'b'].forEach(id => {
            const old = $(id).value;
            $(id).innerHTML = list.map(v => `<option>${v}</option>`).join('');
            if (old) $(id).value = old;
            $(id).disabled = !hasCols;
        });
        $('ca').disabled = !hasCols;
        $('cb').disabled = !hasCols;
        $('add').disabled = !hasCols;
        $('rel-hint').hidden = hasCols;
    }

    function update() {
        parse();
        layout();
        options();
        draw();
        save();
        const count = Object.keys(tables).length;
        $('empty').hidden = count > 0;
        $('meta').textContent = count + ' tabel' + (rels.length ? ', ' + rels.length + ' relasi' : '');
    }

    function zoom(f, cx = svg.clientWidth / 2, cy = svg.clientHeight / 2) {
        const k = Math.min(3, Math.max(.15, view.k * f));
        view = {
            x: cx - (cx - view.x) * k / view.k,
            y: cy - (cy - view.y) * k / view.k,
            k
        };
        draw();
    }

    function fit() {
        if (!svg.clientWidth || !svg.clientHeight) return;
        view = {
            x: 0,
            y: 0,
            k: 1
        };
        draw();
        const b = g.getBBox();
        if (!b.width) return;
        const k = Math.min(1.3, (svg.clientWidth - 48) / b.width, (svg.clientHeight - 64) / b.height);
        view = {
            k,
            x: (svg.clientWidth - b.width * k) / 2 - b.x * k,
            y: (svg.clientHeight - b.height * k) / 2 - b.y * k
        };
        draw();
    }

    let drag = null;
    svg.onpointerdown = e => {
        const n = e.target.closest('.t')?.dataset.n,
            o = n ? pos[n] : view;
        drag = {
            o,
            x: e.clientX,
            y: e.clientY,
            ox: o.x,
            oy: o.y,
            k: n ? view.k : 1
        };
        svg.setPointerCapture(e.pointerId);
    };
    svg.onpointermove = e => {
        if (!drag) return;
        drag.o.x = drag.ox + (e.clientX - drag.x) / drag.k;
        drag.o.y = drag.oy + (e.clientY - drag.y) / drag.k;
        draw()
    };
    svg.onpointerup = svg.onpointercancel = () => {
        drag = null;
        save()
    };
    svg.addEventListener('wheel', e => {
        e.preventDefault();
        const r = svg.getBoundingClientRect();
        zoom(e.deltaY < 0 ? 1.1 : 1 / 1.1, e.clientX - r.left, e.clientY - r.top)
    }, {
        passive: false
    });
    $('zin').onclick = () => zoom(1.2);
    $('zout').onclick = () => zoom(1 / 1.2);
    $('fit').onclick = fit;
    $('tidy').onclick = tidy;
    src.oninput = update;
    try {
        $('lbl').checked = localStorage.getItem(KEYNAME + '-lbl') === '1'
    } catch (e) {}
    $('lbl').onchange = () => {
        try {
            localStorage.setItem(KEYNAME + '-lbl', $('lbl').checked ? '1' : '0')
        } catch (e) {}
        draw()
    };
    ['ca', 'cb'].forEach(id => $(id).innerHTML = Object.entries(CARD).map(([v, t]) => `<option value="${v}">${t}</option>`).join(''));
    $('ca').value = '1';
    $('cb').value = '0M';
    $('add').onclick = () => {
        if (!$('a').value) return;
        src.value = src.value.trimEnd() + `\nrel ${$('a').value} ${$('ca').value}:${$('cb').value} ${$('b').value}`;
        update()
    };
    $('reset').onclick = () => {
        src.value = SAMPLE;
        pos = structuredClone(HOME);
        update();
        fit()
    };

    const say = (text, isError) => {
        const el = $('msg');
        el.textContent = text;
        el.classList.toggle('is-error', Boolean(isError));
    };

    // Relasi M:M dilewati karena tidak menjadi satu kolom foreign key.
    function foreignKeys() {
        return rels.filter(r => !(r.s.endsWith('M') && r.e.endsWith('M'))).map(r => {
            const isFk = (t, c) => tables[t].cols.find(x => x.n === c).k === 'FK';
            if (isFk(r.b, r.bc)) return {
                t: r.b,
                c: r.bc,
                rt: r.a,
                rc: r.ac
            };
            if (isFk(r.a, r.ac)) return {
                t: r.a,
                c: r.ac,
                rt: r.b,
                rc: r.bc
            };
        }).filter(Boolean);
    }

    function toCsv() {
        const fks = foreignKeys(),
            q = v => '"' + String(v).replace(/"/g, '""') + '"';
        const rows = [
            ['tabel', 'kolom', 'tipe', 'kunci', 'referensi_tabel', 'referensi_kolom']
        ];
        Object.values(tables).forEach(t => t.cols.forEach(c => {
            const f = fks.find(f => f.t === t.name && f.c === c.n);
            rows.push([t.name, c.n, c.t, c.k, f ? f.rt : '', f ? f.rc : '']);
        }));
        return '\ufeff' + rows.map(r => r.map(q).join(',')).join('\r\n');
    }

    function toSql() {
        const fks = foreignKeys(),
            id = n => '"' + n.replace(/"/g, '""') + '"';
        return Object.values(tables).filter(t => t.cols.length).map(t => {
            const lines = t.cols.map(c => id(c.n) + ' ' + c.t.replace(/[^\w(), ]/g, ''));
            const pk = t.cols.filter(c => c.k === 'PK').map(c => id(c.n));
            if (pk.length) lines.push('PRIMARY KEY (' + pk.join(',') + ')');
            fks.filter(f => f.t === t.name).forEach(f => lines.push(`FOREIGN KEY (${id(f.c)}) REFERENCES ${id(f.rt)} (${id(f.rc)})`));
            return `CREATE TABLE ${id(t.name)} (\n  ${lines.join(',\n  ')}\n);`;
        }).join('\n\n');
    }

    // Pembungkus ZIP tanpa kompresi.
    function zip(name, data) {
        let crc = -1;
        for (const b of data) {
            crc ^= b;
            for (let i = 0; i < 8; i++) crc = crc >>> 1 ^ (0xEDB88320 & -(crc & 1))
        }
        crc = ~crc >>> 0;
        const n = new TextEncoder().encode(name),
            size = data.length;
        const pack = list => {
            const out = [];
            list.forEach(([v, len]) => {
                for (let i = 0; i < len; i++) out.push(v >>> 8 * i & 255)
            });
            return new Uint8Array(out)
        };
        const common = [
            [20, 2],
            [0, 2],
            [0, 2],
            [0, 2],
            [33, 2],
            [crc, 4],
            [size, 4],
            [size, 4],
            [n.length, 2],
            [0, 2]
        ];
        const local = pack([
            [0x04034b50, 4], ...common
        ]);
        const central = pack([
            [0x02014b50, 4],
            [20, 2], ...common, [0, 2],
            [0, 2],
            [0, 2],
            [0, 4],
            [0, 4]
        ]);
        const end = pack([
            [0x06054b50, 4],
            [0, 2],
            [0, 2],
            [1, 2],
            [1, 2],
            [central.length + n.length, 4],
            [local.length + n.length + size, 4],
            [0, 2]
        ]);
        return new Blob([local, n, data, central, n, end]);
    }

    // Muat sql.js hanya saat impor atau ekspor file SQLite.
    let sqlLib;
    const loadSql = () => sqlLib ||= new Promise((ok, no) => {
        const s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/sql.js/1.10.3/sql-asm.js';
        s.onload = () => initSqlJs().then(ok, no);
        s.onerror = no;
        document.head.append(s);
    }).catch(e => {
        sqlLib = null;
        throw e
    });

    async function toDb() {
        const SQL = await loadSql(),
            db = new SQL.Database();
        try {
            db.run(toSql());
            return new Blob([db.export()])
        } finally {
            db.close()
        }
    }

    async function toPng() {
        const b = g.getBBox(),
            pad = 24,
            w = b.width + pad * 2,
            h = b.height + pad * 2;
        if (!b.width) throw new Error('Tambahkan tabel dulu sebelum ekspor PNG');
        const k = Math.min(2, 8000 / w, 8000 / h, Math.sqrt(16e6 / (w * h)));
        const svgText = `<svg xmlns="http://www.w3.org/2000/svg" width="${w*k}" height="${h*k}" viewBox="${b.x-pad} ${b.y-pad} ${w} ${h}" font-family="Arial,Helvetica,sans-serif" font-size="16"><style>line,path,rect,circle{stroke:#0f172a;stroke-width:1.5;fill:none}rect,circle{fill:#fff}text{fill:#0f172a}.key-label{fill:#1d4ed8;font-weight:bold}</style>${g.innerHTML}</svg>`;
        const img = new Image();
        img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svgText);
        await img.decode();
        const cv = document.createElement('canvas');
        cv.width = w * k;
        cv.height = h * k;
        const x = cv.getContext('2d');
        x.fillStyle = '#fff';
        x.fillRect(0, 0, cv.width, cv.height);
        x.drawImage(img, 0, 0);
        return new Promise((ok, no) => cv.toBlob(o => o ? ok(o) : no(new Error('gambar terlalu besar')), 'image/png'));
    }

    function parseCsv(text) {
        text = text.replace(/^\ufeff/, '');
        const head = text.split('\n')[0],
            sep = [',', ';', '\t'].sort((a, b) => head.split(b).length - head.split(a).length)[0];
        const rows = [
            []
        ];
        let v = '',
            quoted = false;
        for (let i = 0; i < text.length; i++) {
            const c = text[i];
            if (quoted) {
                if (c !== '"') v += c;
                else if (text[i + 1] === '"') {
                    v += '"';
                    i++
                } else quoted = false
            } else if (c === '"') quoted = true;
            else if (c === sep) {
                rows.at(-1).push(v);
                v = ''
            } else if (c === '\n') {
                rows.at(-1).push(v);
                v = '';
                rows.push([])
            } else if (c !== '\r') v += c;
        }
        rows.at(-1).push(v);
        return rows.filter(r => r.some(x => x.trim()));
    }

    // Mendukung CSV ekspor aplikasi dan information_schema MySQL.
    function fromCsv(text) {
        const [head, ...rows] = parseCsv(text), h = (head || []).map(x => x.trim().toLowerCase());
        const col = (...names) => h.findIndex(x => names.includes(x));
        const T = col('tabel', 'table', 'table_name'),
            C = col('kolom', 'column', 'column_name'),
            Y = col('tipe', 'type', 'column_type', 'data_type'),
            K = col('kunci', 'key', 'column_key'),
            RT = col('referensi_tabel', 'referenced_table_name'),
            RC = col('referensi_kolom', 'referenced_column_name');
        if (T < 0 || C < 0) throw new Error('CSV harus punya kolom tabel dan kolom (atau table_name dan column_name)');
        const out = {},
            fks = [];
        rows.forEach(r => {
            const get = i => (r[i] || '').trim(),
                t = get(T),
                n = get(C);
            if (!t || !n) return;
            const cols = out[t] ||= [];
            if (!cols.some(c => c.n === n)) cols.push({
                n,
                t: get(Y),
                pk: /^(pk|pri)/i.test(get(K))
            });
            const rt = get(RT),
                rc = get(RC);
            if (rt && rc && !/^null$/i.test(rt)) fks.push({
                t,
                c: n,
                rt,
                rc
            });
        });
        return {
            out,
            fks
        };
    }

    async function fromDb(bytes) {
        if (bytes[0] === 80 && bytes[1] === 75) {
            const d = new DataView(bytes.buffer);
            if (d.getUint16(8, true)) throw new Error('Ekstrak dulu zip-nya, lalu pilih file .db');
            const start = 30 + d.getUint16(26, true) + d.getUint16(28, true);
            bytes = bytes.slice(start, start + d.getUint32(18, true));
        }
        const SQL = await loadSql(),
            db = new SQL.Database(bytes);
        try {
            const q = sql => db.exec(sql)[0]?.values || [],
                id = n => '"' + n.replace(/"/g, '""') + '"';
            const out = {},
                fks = [];
            const names = q("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'").map(r => r[0]);
            names.forEach(t => {
                out[t] = q(`PRAGMA table_info(${id(t)})`).map(r => ({
                    n: r[1],
                    t: r[2],
                    nn: !!r[3],
                    pk: r[5] > 0
                }));
                q(`PRAGMA index_list(${id(t)})`).filter(x => x[2]).forEach(x => {
                    const ic = q(`PRAGMA index_info(${id(x[1])})`);
                    const c = ic.length === 1 && out[t].find(c => c.n === ic[0][2]);
                    if (c) c.uq = true;
                });
            });
            names.forEach(t => q(`PRAGMA foreign_key_list(${id(t)})`).forEach(r => {
                const rt = names.find(n => n.toLowerCase() === String(r[2]).toLowerCase());
                const rc = r[4] || out[rt]?.filter(c => c.pk)[r[1]]?.n;
                if (rt && rc) fks.push({
                    t,
                    c: r[3],
                    rt,
                    rc
                });
            }));
            return {
                out,
                fks
            };
        } finally {
            db.close()
        }
    }

    function apply({
        out,
        fks
    }) {
        const names = Object.keys(out);
        if (!names.length) throw new Error('Tidak ada tabel di file ini');
        const nm = v => v.replace(/[\s.]+/g, '_');
        let text = names.map(t => {
            const cols = out[t].map(c => ({
                ...c,
                k: c.pk ? 'pk' : fks.some(f => f.t === t && f.c === c.n) ? 'fk' : ''
            }));
            cols.forEach(c => {
                if (c.pk && fks.some(f => f.t === t && f.c === c.n)) c.k = 'fk'
            });
            cols.sort((a, b) => !a.k - !b.k);
            return 'table ' + nm(t) + '\n' + cols.map(c => '  ' + [nm(c.n), c.t.replace(/\s+/g, ' '), c.k].filter(Boolean).join(' ')).join('\n');
        }).join('\n\n') + '\n';
        fks.forEach(f => {
            const c = out[f.t].find(c => c.n === f.c);
            if (!c || !out[f.rt]?.some(x => x.n === f.rc)) return;
            const one = c.uq || (c.pk && out[f.t].filter(x => x.pk).length === 1);
            text += `\nrel ${nm(f.rt)}.${nm(f.rc)} ${c.nn===false?'01':'1'}:${one?'01':'0M'} ${nm(f.t)}.${nm(f.c)}`;
        });
        src.value = text;
        pos = {};
        parse();
        layout();
        const list = Object.values(tables),
            cols = Math.ceil(Math.sqrt(list.length)),
            wide = Math.max(...list.map(t => t.w)) + 180,
            tall = Array(cols).fill(20);
        list.forEach(t => {
            const i = tall.indexOf(Math.min(...tall));
            pos[t.name] = {
                x: 20 + i * wide,
                y: tall[i]
            };
            tall[i] += t.h + 60
        });
        update();
        fit();
    }

    let before;
    $('file').onchange = async e => {
        const f = e.target.files[0];
        if (!f) return;
        say('Membaca ' + f.name + '...');
        try {
            const data = /\.csv$/i.test(f.name) ? fromCsv(await f.text()) : await fromDb(new Uint8Array(await f.arrayBuffer()));
            const old = {
                src: src.value,
                pos: structuredClone(pos)
            };
            apply(data);
            before = old;
            $('undo').hidden = false;
            say('Berhasil impor ' + Object.keys(data.out).length + ' tabel');
        } catch (err) {
            say('Gagal impor: ' + (err?.message || 'pustaka database tidak termuat'), true);
        }
        e.target.value = '';
    };
    $('undo').onclick = () => {
        src.value = before.src;
        pos = before.pos;
        $('undo').hidden = true;
        update();
        fit();
        say('Impor diurungkan');
    };

    Promise.resolve({
        save: async ({
            filename,
            data
        }) => {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(data instanceof Blob ? data : new Blob([data]));
            a.download = filename;
            a.click();
            setTimeout(() => URL.revokeObjectURL(a.href), 1000);
        }
    }).then(dl => {
        if (!dl) return;
        $('exp').hidden = $('png').hidden = false;
        const run = async (filename, make) => {
            if ($('err').textContent) return say('Perbaiki dulu: ' + $('err').textContent, true);
            say('Menyiapkan file...');
            try {
                await dl.save({
                    filename,
                    data: await make()
                });
                say('Tersimpan: ' + filename);
            } catch (e) {
                say(e?.code === 'declined' ? 'Unduhan dibatalkan' : 'Gagal ekspor: ' + (e?.message || 'pustaka database tidak termuat'), true);
            }
        };
        $('csv').onclick = () => run('skema-database.csv', toCsv);
        $('dbx').onclick = () => run('database.db', toDb);
        $('png').onclick = () => run('diagram-database.png', toPng);
    });

    pos = {};
    try {
        const s = JSON.parse(localStorage.getItem(KEYNAME));
        if (s) {
            src.value = s.src;
            pos = s.pos
        }
    } catch (e) {}
    update();
    fit();
    window.addEventListener('erd2lrs:canvas-visible', fit);
</script>
@endverbatim
@endsection
