@extends('layouts.app')

@section('title', 'Transformasi')
@section('description', 'Visualisasi aturan transformasi ERD ke LRS dengan kotak putus-putus untuk setiap calon tabel akhir.')

@section('actions')
@verbatim
<button type="button" id="png"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="1"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 15l-5-5L5 20"/></svg><span>Ekspor PNG</span></button>
<div class="menu-sep" aria-hidden="true"></div>
<a href="/lrs"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" aria-hidden="true"><path d="M7 10l-4 4 4 4"/><path d="M3 14h14"/><path d="M17 6l4 4-4 4"/><path d="M21 10H7"/></svg><span>Impor / ekspor di LRS</span></a>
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
                <h1><label for="src">Skema Transformasi</label></h1>
                <span id="meta" class="panel-meta" aria-live="polite">0 tabel</span>
            </div>
            <textarea id="src" class="schema-editor" spellcheck="false" placeholder="table kategori&#10;  id Bigint pk&#10;  nama Varchar&#10;&#10;rel kategori.id 1:0M produk.kategori_id memiliki"></textarea>
            <div id="err" class="err-box" role="alert"></div>
            <details class="syntax-details">
                <summary>Aturan pengelompokan</summary>
                <dl class="syntax-body">
                    <dt>1 : M</dt><dd>Relasi melebur ke entitas sisi <code>M</code>.</dd>
                    <dt>1 : 1</dt><dd>Relasi melebur ke entitas pemilik <code>fk</code>.</dd>
                    <dt>M : M</dt><dd>Relasi dibungkus terpisah menjadi tabel baru.</dd>
                    <dt>Sintaks</dt><dd><code>rel a.id 1:0M b.a_id memiliki</code></dd>
                </dl>
            </details>
        </section>
    </aside>
    <div class="stage">
        <svg id="c" aria-label="Diagram transformasi ERD ke LRS">
            <g id="g"></g>
        </svg>
        <div id="empty" class="empty-state">
            <div class="empty-card">
                <h2>Belum ada entitas</h2>
                <p>Tulis skema atau muat contoh untuk melihat kotak putus-putus pengelompokan tabel LRS.</p>
                <button type="button" id="sample" class="primary">Lihat contoh</button>
            </div>
        </div>
        <div class="tools" role="toolbar" aria-label="Kontrol diagram">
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
@include('partials.diagram-layout')
@verbatim
<script>
    // Skema dan posisi dibagi dengan halaman ERD.
    const SHARED = 'diagram-db-v1',
        POSKEY = 'erd2lrs-erd-pos';
    const SAMPLE = `table kategori
  id Bigint pk
  nama Varchar

table produk
  id Bigint pk
  kategori_id Bigint fk
  nama Varchar
  harga Decimal

rel kategori.id 1:0M produk.kategori_id memiliki`;
    const EH = 80,
        DW = 160,
        DH = 100,
        LH = 28;
    const $ = id => document.getElementById(id);
    const src = $('src'),
        svg = $('c'),
        g = $('g');
    let tables = {},
        rels = [],
        pos = {},
        boxes = {},
        view = {
            x: 20,
            y: 20,
            k: 1
        },
        stored = {};
    const esc = s => s.replace(/[&<>"]/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;'
    } [c]));
    const ctx = document.createElement('canvas').getContext('2d');
    ctx.font = 'bold 24px Arial';
    try {
        stored = JSON.parse(localStorage.getItem(SHARED)) || {};
        pos = JSON.parse(localStorage.getItem(POSKEY)) || {}
    } catch (e) {}

    function say(text, isError) {
        const el = $('msg');
        el.textContent = text;
        el.classList.toggle('is-error', Boolean(isError));
    }

    function parse() {
        tables = Object.create(null);
        rels = [];
        let cur, bad = '';
        src.value.split('\n').forEach((raw, i) => {
            const l = raw.trim();
            let m;
            if (!l || l.startsWith('//')) return;
            if (m = l.match(/^table\s+(\S+)$/i)) cur = tables[m[1]] = {
                name: m[1],
                cols: []
            };
            else if (m = l.match(/^rel\s+(\S+)\.(\S+)\s+(1M|0M|01|1|M):(1M|0M|01|1|M)\s+(\S+)\.(\S+)(?:\s+(.+))?$/i))
                rels.push({
                    a: m[1],
                    ac: m[2],
                    s: m[3].toUpperCase(),
                    e: m[4].toUpperCase(),
                    b: m[5],
                    bc: m[6],
                    name: m[7] || 'memiliki'
                });
            else if (cur && !/^rel\s/i.test(l)) {
                const p = l.split(/\s+/),
                    k = /^(pk|fk)$/i.test(p.at(-1)) ? p.pop().toUpperCase() : '';
                cur.cols.push(p[0] + (k ? ' (' + k + ')' : ''));
            } else bad = bad || 'Baris ' + (i + 1) + ' tidak dikenali';
        });
        rels = rels.filter(r => {
            const ok = tables[r.a] && tables[r.b];
            if (!ok) bad = bad || 'Relasi menunjuk tabel yang tidak ada';
            return ok
        });
        window.ERD2LRSLayout.assignRelationKeys(rels);
        $('err').textContent = bad;
    }

    // Tiga entitas pertama disusun zigzag, selebihnya dalam grid.
    function layout() {
        const SLOT = [
            [20, 207],
            [381, 31],
            [206, 631]
        ];
        boxes = {};
        Object.values(tables).forEach((t, i) => {
            const m = window.ERD2LRSLayout.measureEntityBox(t, ctx, { EH, LH });
            const [x, y] = SLOT[i] || [20 + (i % 3) * 420, 1100 + Math.floor((i - 3) / 3) * 520];
            pos[t.name] ||= {
                x,
                y
            };
            ctx.font = '22px Arial';
            const attrW = Math.max(0, ...t.cols.map(c => ctx.measureText(c).width + 16));
            boxes[t.name] = {
                ...pos[t.name],
                w: m.rectW,
                h: EH,
                fullW: m.fullW,
                fullH: m.fullH,
                attrW
            };
        });
    }

    function diamond(r) {
        const key = r.key,
            A = boxes[r.a],
            B = boxes[r.b];
        const overlap = A.x < B.x + B.w && B.x < A.x + A.w;
        pos[key] ||= r.a === r.b ? {
            x: A.x + A.fullW + 140,
            y: A.y + 40
        } : overlap ? {
            x: B.x + B.w / 2,
            y: B.y - 210
        } : {
            x: A.x + A.w / 2,
            y: B.y + 40
        };
        return {
            key,
            ...pos[key]
        };
    }

    // 1:M dilebur ke sisi M, 1:1 ke pemilik FK, M:M berdiri sendiri.
    const owner = r => window.ERD2LRSLayout.relationOwner(r, tables);

    function frame(items) {
        const r = window.ERD2LRSLayout.frameRectOf(items);
        return `<rect class="box" x="${r.x}" y="${r.y}" width="${r.w}" height="${r.h}"/>`;
    }

    function tidy() {
        parse();
        if (!Object.keys(tables).length) return;
        pos = window.ERD2LRSLayout.layoutERDLike(tables, rels, ctx, { mode: 'transformasi', EH, DW, DH, LH });
        update();
        fit();
    }

    function draw() {
        layout();
        const diamonds = rels.map(diamond);
        const routes = window.ERD2LRSLayout.routeERDLike(tables, rels, boxes, diamonds, { mode: 'transformasi', EH, DW, DH, LH });
        let lines = '',
            shapes = '',
            frames = '';
        const groups = {};
        Object.keys(tables).forEach(n => {
            const b = boxes[n];
            groups[n] = [{ x: b.x, y: b.y, w: b.fullW, h: b.fullH }];
        });
        rels.forEach((r, i) => {
            const d = diamonds[i],
                o = owner(r),
                area = {
                    x: d.x - DW / 2,
                    y: d.y - DH / 2,
                    w: DW,
                    h: DH
                };
            if (o) groups[o].push(area);
            else frames += frame([area]);
            routes[i].forEach(h => {
                lines += `<path d="${h.d}"/><text x="${h.label.x}" y="${h.label.y}" text-anchor="middle" font-weight="bold" font-size="${h.label.fontSize}">${h.label.text}</text>`;
            });
            shapes += `<g class="t" data-n="${esc(d.key)}"><path class="d" d="M${d.x-DW/2},${d.y}L${d.x},${d.y-DH/2}L${d.x+DW/2},${d.y}L${d.x},${d.y+DH/2}Z"/><text x="${d.x}" y="${d.y+6}" text-anchor="middle" font-weight="bold">${esc(r.name)}</text></g>`;
        });
        Object.values(tables).forEach(t => {
            const b = boxes[t.name];
            shapes += `<g class="t" data-n="${esc(t.name)}"><rect x="${b.x}" y="${b.y}" width="${b.w}" height="${EH}"/><text x="${b.x+b.w/2}" y="${b.y+48}" text-anchor="middle" font-weight="bold" font-size="24">${esc(t.name)}</text>` +
                t.cols.map((c, i) => `<text x="${b.x+4}" y="${b.y+EH+44+i*LH}" font-size="22">${esc(c)}</text>`).join('') + '</g>';
        });
        Object.values(groups).forEach(items => frames += frame(items));
        g.innerHTML = lines + shapes + frames;
        g.setAttribute('transform', `translate(${view.x},${view.y}) scale(${view.k})`);
        $('zpct').textContent = Math.round(view.k * 100) + '%';
    }

    function save() {
        try {
            localStorage.setItem(SHARED, JSON.stringify({
                src: src.value,
                pos: stored.pos || {}
            }));
            localStorage.setItem(POSKEY, JSON.stringify(pos));
        } catch (e) {}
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
        const k = Math.min(1, (svg.clientWidth - 48) / b.width, (svg.clientHeight - 64) / b.height);
        view = {
            k,
            x: (svg.clientWidth - b.width * k) / 2 - b.x * k,
            y: (svg.clientHeight - b.height * k) / 2 - b.y * k
        };
        draw();
    }

    function update() {
        parse();
        draw();
        save();
        const count = Object.keys(tables).length;
        $('empty').hidden = count > 0;
        $('meta').textContent = count + ' tabel' + (rels.length ? ', ' + rels.length + ' relasi' : '');
    }

    let drag = null;
    svg.onpointerdown = e => {
        e.preventDefault();
        window.getSelection?.()?.removeAllRanges();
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
        zoom(e.deltaY < 0 ? 1.1 : 1 / 1.1, e.clientX - r.left, e.clientY - r.top);
    }, {
        passive: false
    });
    src.oninput = update;
    $('zin').onclick = () => zoom(1.2);
    $('zout').onclick = () => zoom(1 / 1.2);
    $('sample').onclick = () => {
        src.value = SAMPLE;
        pos = {};
        update();
        fit()
    };
    $('png').onclick = async () => {
        const b = g.getBBox();
        if (!b.width) {
            say('Tambahkan tabel dulu sebelum mengekspor PNG.', true);
            return;
        }
        say('Menyiapkan file PNG...');
        try {
            const w = b.width + 48,
                h = b.height + 48,
                k = Math.min(2, 8000 / w, 8000 / h, Math.sqrt(16e6 / (w * h)));
            const svgText = `<svg xmlns="http://www.w3.org/2000/svg" width="${w*k}" height="${h*k}" viewBox="${b.x-24} ${b.y-24} ${w} ${h}" font-family="Arial" font-size="16"><style>path,rect{stroke:#0f172a;stroke-width:2;fill:none}rect,.d{fill:#fff}text{fill:#0f172a}.box{fill:none;stroke:#64748b;stroke-dasharray:8 6}</style>${g.innerHTML}</svg>`;
            const img = new Image();
            img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svgText);
            await img.decode();
            const cv = document.createElement('canvas');
            cv.width = w * k;
            cv.height = h * k;
            const c = cv.getContext('2d');
            c.fillStyle = '#fff';
            c.fillRect(0, 0, cv.width, cv.height);
            c.drawImage(img, 0, 0);
            const a = document.createElement('a');
            a.href = cv.toDataURL('image/png');
            a.download = 'transformasi.png';
            a.click();
            say('Tersimpan: transformasi.png');
        } catch (e) {
            say('Gagal mengekspor PNG: ' + (e?.message || 'terjadi kesalahan'), true);
        }
    };

    src.value = stored.src || '';
    update();
    fit();
    $('tidy').onclick = tidy;
    $('fit').onclick = fit;
    window.addEventListener('erd2lrs:canvas-visible', fit);
    if (Object.keys(tables).length > 3 && !Object.keys(tables).some(n => pos[n])) tidy();
</script>
@endverbatim
@endsection
