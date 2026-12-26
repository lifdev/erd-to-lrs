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
        $('err').textContent = bad;
    }

    // Tiga entitas pertama disusun zigzag, selebihnya dalam grid.
    function layout() {
        ctx.font = 'bold 24px Arial';
        const SLOT = [
            [20, 207],
            [381, 31],
            [206, 631]
        ];
        boxes = {};
        Object.values(tables).forEach((t, i) => {
            const [x, y] = SLOT[i] || [20 + (i % 3) * 420, 1100 + Math.floor((i - 3) / 3) * 520];
            pos[t.name] ||= {
                x,
                y
            };
            boxes[t.name] = {
                ...pos[t.name],
                w: Math.max(232, ctx.measureText(t.name).width + 40, (pos['@n']?.[t.name] || 0) * 180),
                h: EH
            };
        });
    }

    function diamond(r) {
        const key = 'rel:' + r.a + ':' + r.b + ':' + r.name,
            A = boxes[r.a],
            B = boxes[r.b];
        const overlap = A.x < B.x + B.w && B.x < A.x + A.w;
        pos[key] ||= r.a === r.b ? {
            x: A.x + A.w + 140,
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
    function owner(r) {
        const many = c => c.endsWith('M');
        if (many(r.s) && many(r.e)) return null;
        if (many(r.s)) return r.a;
        if (many(r.e)) return r.b;
        return tables[r.a].cols.includes(r.ac + ' (FK)') ? r.a : r.b;
    }

    function frame(items, pad) {
        const x = Math.min(...items.map(i => i.x)) - 20,
            y = Math.min(...items.map(i => i.y)) - pad;
        const w = Math.max(...items.map(i => i.x + i.w)) + 20 - x,
            h = Math.max(...items.map(i => i.y + i.h)) + 16 - y;
        return `<rect class="box" x="${x}" y="${y}" width="${w}" height="${h}"/>`;
    }

    // Urutkan tabel yang berelasi agar berdekatan.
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

    const child = r => {
        const many = c => c.endsWith('M');
        if (many(r.s) !== many(r.e)) return many(r.s) ? r.a : r.b;
        return tables[r.a].cols.includes(r.ac + ' (FK)') ? r.a : r.b;
    };
    const relKey = r => 'rel:' + r.a + ':' + r.b + ':' + r.name;

    function tidy() {
        const names = related();
        if (!names.length) return;
        const cols = Math.ceil(Math.sqrt(names.length * 1.6)),
            owned = {},
            keys = new Set();
        const list = rels.filter(r => !keys.has(relKey(r)) && keys.add(relKey(r)));
        list.forEach(r => (owned[child(r)] ||= []).push(r));
        pos = {
            '@n': {},
            '@lane': {}
        };
        const size = names.map(n => {
            const count = owned[n]?.length || 0;
            pos['@n'][n] = count;
            ctx.font = 'bold 24px Arial';
            const title = ctx.measureText(n).width + 40;
            ctx.font = '22px Arial';
            const attr = Math.max(0, ...tables[n].cols.map(c => ctx.measureText(c).width + 12));
            const ew = Math.max(232, title, count * 180);
            return {
                w: Math.max(ew, attr),
                h: 230 + EH + 44 + tables[n].cols.length * LH + 30
            };
        });
        const colW = [],
            rowH = [];
        size.forEach((s, i) => {
            const c = i % cols,
                r = i / cols | 0;
            colW[c] = Math.max(colW[c] || 0, s.w);
            rowH[r] = Math.max(rowH[r] || 0, s.h)
        });
        const cell = {};
        names.forEach((n, i) => {
            const c = i % cols,
                r = i / cols | 0;
            const x = colW.slice(0, c).reduce((a, v) => a + v + 120, 0),
                top = rowH.slice(0, r).reduce((a, v) => a + v, 0);
            cell[n] = {
                top,
                right: x + colW[c]
            };
            pos[n] = {
                x,
                y: top + 230
            };
        });
        names.forEach(n => (owned[n] || []).forEach((r, k) => pos[relKey(r)] = {
            x: pos[n].x + 90 + k * 180,
            y: pos[n].y - 100
        }));
        list.forEach((r, i) => {
            const ch = child(r),
                pa = ch === r.a ? r.b : r.a;
            pos['@lane'][relKey(r)] = {
                gx: cell[pa].right + 20 + (i % 8) * 11,
                ly: cell[ch].top + 6 + (i % 7) * 8,
                at: JSON.stringify([pos[pa], pos[ch], pos[relKey(r)]])
            };
        });
        update();
        fit();
    }

    // Pakai garis biasa bila salah satu ujung sudah digeser.
    function routed(r, d) {
        const lane = pos['@lane']?.[d.key];
        if (!lane) return null;
        const ch = child(r),
            first = ch === r.a,
            pa = first ? r.b : r.a;
        if (lane.at !== JSON.stringify([pos[pa], pos[ch], pos[d.key]])) return null;
        const A = boxes[pa],
            B = boxes[ch],
            ax = A.x + A.w,
            ay = A.y + EH / 2;
        const text = (x, y, card) => `<text x="${x}" y="${y}" text-anchor="middle" font-weight="bold">${card.endsWith('M')?'M':'1'}</text>`;
        return `<path d="M${ax},${ay}H${lane.gx}V${lane.ly}H${d.x}V${d.y-DH/2}M${d.x},${d.y+DH/2}V${B.y}"/>` +
            text(ax + 18, ay - 12, first ? r.e : r.s) + text(d.x + 22, B.y - 14, first ? r.s : r.e);
    }

    function link(d, R, card) {
        const label = card.endsWith('M') ? 'M' : '1';
        let path, tx, ty;
        if (d.x >= R.x && d.x <= R.x + R.w) {
            const up = R.y + R.h < d.y,
                ey = up ? R.y + R.h : R.y;
            path = `M${d.x},${d.y+(up?-1:1)*DH/2}V${ey}`;
            tx = d.x + 24;
            ty = ey + (up ? 30 : -14);
        } else {
            const right = R.x > d.x,
                sx = d.x + (right ? 1 : -1) * DW / 2,
                cy = R.y + R.h / 2;
            if (Math.abs(d.y - cy) <= R.h / 2) {
                const ex = right ? R.x : R.x + R.w;
                path = `M${sx},${d.y}H${ex}`;
                tx = ex + (right ? -28 : 28);
                ty = d.y - 14;
            } else {
                // Masuk dari bawah dilewatkan di kanan agar tidak menimpa atribut.
                const below = d.y > cy,
                    x = below ? R.x + R.w - 32 : R.x + R.w / 2,
                    ey = below ? R.y + R.h : R.y;
                path = `M${sx},${d.y}H${x}V${ey}`;
                tx = x + 24;
                ty = ey + (below ? 30 : -14);
            }
        }
        return `<path d="${path}"/><text x="${tx}" y="${ty}" text-anchor="middle" font-weight="bold">${label}</text>`;
    }

    function draw() {
        layout();
        let lines = '',
            shapes = '',
            frames = '';
        const groups = {};
        Object.keys(tables).forEach(n => groups[n] = [boxes[n]]);
        rels.forEach(r => {
            const d = diamond(r),
                o = owner(r),
                area = {
                    x: d.x - DW / 2,
                    y: d.y - DH / 2,
                    w: DW,
                    h: DH
                };
            if (o) groups[o].push(area);
            else frames += frame([area], 20);
            lines += routed(r, d) || link(d, boxes[r.a], r.s) + link(d, boxes[r.b], r.e);
            shapes += `<g class="t" data-n="${esc(d.key)}"><path class="d" d="M${d.x-DW/2},${d.y}L${d.x},${d.y-DH/2}L${d.x+DW/2},${d.y}L${d.x},${d.y+DH/2}Z"/><text x="${d.x}" y="${d.y+6}" text-anchor="middle" font-weight="bold">${esc(r.name)}</text></g>`;
        });
        Object.values(tables).forEach(t => {
            const b = boxes[t.name];
            shapes += `<g class="t" data-n="${esc(t.name)}"><rect x="${b.x}" y="${b.y}" width="${b.w}" height="${EH}"/><text x="${b.x+b.w/2}" y="${b.y+48}" text-anchor="middle" font-weight="bold" font-size="24">${esc(t.name)}</text>` +
                t.cols.map((c, i) => `<text x="${b.x+4}" y="${b.y+EH+44+i*LH}" font-size="22">${esc(c)}</text>`).join('') + '</g>';
        });
        Object.values(groups).forEach(items => frames += frame(items, items.length > 1 ? 20 : 36));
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
            const svgText = `<svg xmlns="http://www.w3.org/2000/svg" width="${w*k}" height="${h*k}" viewBox="${b.x-24} ${b.y-24} ${w} ${h}" font-family="Arial" font-size="16"><style>path,rect{stroke:#0f172a;stroke-width:2;fill:none}rect,.d{fill:#fff}text{fill:#0f172a}.box{fill:none;stroke:#1d4ed8;stroke-dasharray:8 6}</style>${g.innerHTML}</svg>`;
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
