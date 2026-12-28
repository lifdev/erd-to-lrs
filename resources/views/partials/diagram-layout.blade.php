<script>
window.ERD2LRSLayout = (function() {
    'use strict';

    const LANE_GAP = 14;
    const OBSTACLE_PAD = 16;
    const OUTER_PAD = 42;
    const LRS_STUB = 62;
    const ERD_STUB = 44;
    const DIAM_STUB = 18;
    const LABEL_FONT_SIZE = 20;
    const LABEL_W = 18;
    const LABEL_H = 16;
    const FRAME_PAD = { x: 42, top: 40, bot: 24 };

    const isMany = card => String(card || '').toUpperCase().endsWith('M');

    function isFkCol(table, colName) {
        if (!table || !colName) return false;
        const target = String(colName).toLowerCase();
        return table.cols.some(c => {
            if (typeof c === 'string') {
                return c.toLowerCase() === target + ' (fk)';
            }
            return c.n.toLowerCase() === target && String(c.k || '').toUpperCase() === 'FK';
        });
    }

    function relationChild(r, tables) {
        const ma = isMany(r.s);
        const mb = isMany(r.e);
        if (ma !== mb) return ma ? r.a : r.b;
        const aFk = isFkCol(tables[r.a], r.ac);
        const bFk = isFkCol(tables[r.b], r.bc);
        if (aFk !== bFk) return aFk ? r.a : r.b;
        return null;
    }

    function relationOwner(r, tables) {
        const ma = isMany(r.s);
        const mb = isMany(r.e);
        if (ma && mb) return null;
        if (ma) return r.a;
        if (mb) return r.b;
        const aFk = isFkCol(tables[r.a], r.ac);
        const bFk = isFkCol(tables[r.b], r.bc);
        if (aFk !== bFk) return aFk ? r.a : r.b;
        return r.b;
    }

    function assignRelationKeys(rels) {
        const counts = Object.create(null);
        rels.forEach(r => {
            const name = r.name || 'memiliki';
            const base = 'rel:' + r.a + ':' + r.b + ':' + name;
            const n = counts[base] || 0;
            counts[base] = n + 1;
            r.key = n === 0 ? base : base + '#' + n;
        });
        return rels;
    }

    function directedParentChild(r, tables) {
        const ch = relationChild(r, tables);
        if (ch === r.a) return { parent: r.b, child: r.a };
        if (ch === r.b) return { parent: r.a, child: r.b };
        return { parent: r.a, child: r.b };
    }

    function cmpStr(a, b) {
        return a < b ? -1 : a > b ? 1 : 0;
    }

    function buildComponents(names, rels) {
        const adj = Object.create(null);
        names.forEach(n => adj[n] = new Set());
        rels.forEach(r => {
            if (r.a === r.b) return;
            adj[r.a].add(r.b);
            adj[r.b].add(r.a);
        });
        const seen = new Set();
        const comps = [];
        names.slice().sort(cmpStr).forEach(start => {
            if (seen.has(start)) return;
            const q = [start];
            const comp = [];
            seen.add(start);
            while (q.length) {
                const u = q.shift();
                comp.push(u);
                Array.from(adj[u]).sort(cmpStr).forEach(v => {
                    if (!seen.has(v)) {
                        seen.add(v);
                        q.push(v);
                    }
                });
            }
            comp.sort(cmpStr);
            comps.push(comp);
        });
        const connected = comps.filter(c => c.length > 1 || rels.some(r => r.a === c[0] && r.b === c[0]));
        const isolated = comps.filter(c => c.length === 1 && !rels.some(r => r.a === c[0] && r.b === c[0])).map(c => c[0]);
        connected.sort((a, b) => b.length - a.length || cmpStr(a[0], b[0]));
        isolated.sort(cmpStr);
        return { connected, isolated };
    }

    function layerComponent(comp, compRels, tables) {
        const set = new Set(comp);
        const dirEdges = [];
        compRels.forEach(r => {
            if (r.a === r.b || !set.has(r.a) || !set.has(r.b)) return;
            const pc = directedParentChild(r, tables);
            dirEdges.push({ u: pc.parent, v: pc.child, r });
        });

        const out = Object.create(null);
        const inDeg = Object.create(null);
        comp.forEach(n => { out[n] = []; inDeg[n] = 0; });
        dirEdges.forEach((e, idx) => {
            out[e.u].push({ to: e.v, idx });
            inDeg[e.v]++;
        });
        comp.forEach(n => out[n].sort((a, b) => cmpStr(a.to, b.to) || a.idx - b.idx));

        // Deterministic DFS cycle breaking to identify back-edges.
        const state = Object.create(null); // 0=unvisited, 1=active, 2=done
        const dagEdges = [];
        const roots = comp.slice().sort((a, b) => inDeg[a] - inDeg[b] || cmpStr(a, b));
        function dfs(u) {
            state[u] = 1;
            out[u].forEach(({ to }) => {
                if (state[to] === 1) return; // back-edge (cycle)
                dagEdges.push({ u, v: to });
                if (!state[to]) dfs(to);
            });
            state[u] = 2;
        }
        roots.forEach(n => { if (!state[n]) dfs(n); });

        // Longest-path layering from sources.
        const dagOut = Object.create(null);
        const dagIn = Object.create(null);
        comp.forEach(n => { dagOut[n] = []; dagIn[n] = 0; });
        dagEdges.forEach(e => {
            dagOut[e.u].push(e.v);
            dagIn[e.v]++;
        });

        const layer = Object.create(null);
        comp.forEach(n => layer[n] = 0);
        const q = comp.filter(n => dagIn[n] === 0).sort(cmpStr);
        const rem = Object.assign(Object.create(null), dagIn);
        while (q.length) {
            const u = q.shift();
            dagOut[u].forEach(v => {
                if (layer[v] < layer[u] + 1) layer[v] = layer[u] + 1;
                rem[v]--;
                if (rem[v] === 0) q.push(v);
            });
        }

        // Pull pure parent roots right if all children sit much deeper (tighter edges).
        const dagChildren = Object.create(null);
        comp.forEach(n => dagChildren[n] = []);
        dagEdges.forEach(e => dagChildren[e.u].push(e.v));
        for (let pass = 0; pass < 3; pass++) {
            comp.slice().reverse().forEach(n => {
                if (dagIn[n] === 0 && dagChildren[n].length) {
                    const minChild = Math.min(...dagChildren[n].map(v => layer[v]));
                    if (minChild - 1 > layer[n]) layer[n] = minChild - 1;
                }
            });
        }

        const maxLayer = Math.max(0, ...comp.map(n => layer[n]));
        const layers = Array.from({ length: maxLayer + 1 }, () => []);
        comp.forEach(n => layers[layer[n]].push(n));
        layers.forEach(arr => arr.sort(cmpStr));

        // Barycenter crossing minimization (row-index aware for LRS so FK order reduces crossings).
        const colRatio = (tName, colName) => {
            const t = tables[tName];
            if (!t || !colName || !t.cols.length) return 0.5;
            const idx = t.cols.findIndex(c => (typeof c === 'string' ? c.split(' ')[0] : c.n) === colName);
            return idx < 0 ? 0.5 : (idx + 0.5) / t.cols.length;
        };
        const edgeLinks = Object.create(null);
        comp.forEach(n => edgeLinks[n] = []);
        dirEdges.forEach(e => {
            const r = e.r;
            const cu = r.a === e.u ? colRatio(r.a, r.ac) : colRatio(r.b, r.bc);
            const cv = r.a === e.v ? colRatio(r.a, r.ac) : colRatio(r.b, r.bc);
            edgeLinks[e.u].push({ nb: e.v, selfCol: cu, nbCol: cv });
            edgeLinks[e.v].push({ nb: e.u, selfCol: cv, nbCol: cu });
        });
        const orderIn = (n, targetLayer) => {
            const posMap = Object.create(null);
            layers[targetLayer].forEach((x, i) => posMap[x] = i);
            const list = edgeLinks[n].filter(l => layer[l.nb] === targetLayer);
            if (!list.length) return null;
            return list.reduce((s, l) => s + posMap[l.nb] + (l.nbCol - 0.5) * 0.45, 0) / list.length;
        };
        const sortByLayer = (li, refLi) => {
            const cur = Object.create(null);
            layers[li].forEach((n, i) => cur[n] = i);
            layers[li].sort((a, b) => {
                const ba = orderIn(a, refLi);
                const bb = orderIn(b, refLi);
                if (ba === null && bb === null) return cur[a] - cur[b] || cmpStr(a, b);
                if (ba === null) return 1;
                if (bb === null) return -1;
                if (Math.abs(ba - bb) > 1e-6) return ba - bb;
                return cur[a] - cur[b] || cmpStr(a, b);
            });
        };
        for (let iter = 0; iter < 8; iter++) {
            for (let li = 1; li <= maxLayer; li++) sortByLayer(li, li - 1);
            for (let li = maxLayer - 1; li >= 0; li--) sortByLayer(li, li + 1);
        }

        // Adjacent-pair crossing refinement (deterministic 2-opt between adjacent layers).
        const layerPos = () => {
            const m = Object.create(null);
            layers.forEach(arr => arr.forEach((n, i) => m[n] = i));
            return m;
        };
        const adjCrossings = (li, posMap) => {
            const setL = new Set(layers[li]);
            const edges = [];
            dirEdges.forEach(e => {
                if (setL.has(e.u) && layer[e.v] !== li && Math.abs(layer[e.v] - li) === 1) {
                    const r = e.r;
                    const cu = r.a === e.u ? colRatio(r.a, r.ac) : colRatio(r.b, r.bc);
                    const cv = r.a === e.v ? colRatio(r.a, r.ac) : colRatio(r.b, r.bc);
                    edges.push({ a: posMap[e.u] + cu * 0.4, b: posMap[e.v] + cv * 0.4, side: layer[e.v] > li ? 1 : -1 });
                } else if (setL.has(e.v) && layer[e.u] !== li && Math.abs(layer[e.u] - li) === 1) {
                    const r = e.r;
                    const cu = r.a === e.u ? colRatio(r.a, r.ac) : colRatio(r.b, r.bc);
                    const cv = r.a === e.v ? colRatio(r.a, r.ac) : colRatio(r.b, r.bc);
                    edges.push({ a: posMap[e.v] + cv * 0.4, b: posMap[e.u] + cu * 0.4, side: layer[e.u] > li ? 1 : -1 });
                }
            });
            let c = 0;
            for (let i = 0; i < edges.length; i++) {
                for (let j = i + 1; j < edges.length; j++) {
                    if (edges[i].side !== edges[j].side) continue;
                    if ((edges[i].a - edges[j].a) * (edges[i].b - edges[j].b) < 0) c++;
                }
            }
            return c;
        };
        for (let pass = 0; pass < 3; pass++) {
            let improved = false;
            for (let li = 0; li <= maxLayer; li++) {
                const arr = layers[li];
                for (let i = 0; i < arr.length - 1; i++) {
                    const pBefore = layerPos();
                    const cBefore = adjCrossings(li, pBefore);
                    const tmp = arr[i]; arr[i] = arr[i + 1]; arr[i + 1] = tmp;
                    const cAfter = adjCrossings(li, layerPos());
                    if (cAfter < cBefore) {
                        improved = true;
                    } else {
                        arr[i + 1] = arr[i]; arr[i] = tmp;
                    }
                }
            }
            if (!improved) break;
        }

        return { layers, layer, dirEdges };
    }

    function rectsOverlap(a, b, pad) {
        const p = pad || 0;
        return a.x - p < b.x + b.w && a.x + a.w + p > b.x &&
               a.y - p < b.y + b.h && a.y + a.h + p > b.y;
    }

    function intervalOverlap(a1, a2, b1, b2, tol) {
        const t = tol || 0;
        return Math.max(a1, b1) < Math.min(a2, b2) - t;
    }

    // Small binary min-heap for deterministic fast A*.
    class MinHeap {
        constructor() { this.a = []; }
        get size() { return this.a.length; }
        push(node) {
            const a = this.a;
            a.push(node);
            let i = a.length - 1;
            while (i > 0) {
                const p = (i - 1) >> 1;
                if (this._less(a[p], a[i])) break;
                const tmp = a[p]; a[p] = a[i]; a[i] = tmp;
                i = p;
            }
        }
        pop() {
            const a = this.a;
            const top = a[0];
            const last = a.pop();
            if (a.length) {
                a[0] = last;
                let i = 0;
                const n = a.length;
                while (true) {
                    let s = i;
                    const l = i * 2 + 1, r = l + 1;
                    if (l < n && this._less(a[l], a[s])) s = l;
                    if (r < n && this._less(a[r], a[s])) s = r;
                    if (s === i) break;
                    const tmp = a[i]; a[i] = a[s]; a[s] = tmp;
                    i = s;
                }
            }
            return top;
        }
        _less(x, y) {
            if (x.f !== y.f) return x.f < y.f;
            if (x.g !== y.g) return x.g < y.g;
            return x.k < y.k;
        }
    }

    function simplifyPoints(pts) {
        const out = [];
        for (let i = 0; i < pts.length; i++) {
            const p = pts[i];
            if (out.length && Math.abs(out[out.length - 1][0] - p[0]) < 0.5 && Math.abs(out[out.length - 1][1] - p[1]) < 0.5) {
                continue;
            }
            out.push([Math.round(p[0] * 10) / 10, Math.round(p[1] * 10) / 10]);
            while (out.length >= 3) {
                const a = out[out.length - 3], b = out[out.length - 2], c = out[out.length - 1];
                const sameX = Math.abs(a[0] - b[0]) < 0.5 && Math.abs(b[0] - c[0]) < 0.5;
                const sameY = Math.abs(a[1] - b[1]) < 0.5 && Math.abs(b[1] - c[1]) < 0.5;
                if (sameX || sameY) out.splice(out.length - 2, 1);
                else break;
            }
        }
        return out;
    }

    function segmentHitsBox(x1, y1, x2, y2, box, pad) {
        const p = pad || 0;
        const bx1 = box.x - p, bx2 = box.x + box.w + p;
        const by1 = box.y - p, by2 = box.y + box.h + p;
        if (Math.abs(y1 - y2) < 0.5) {
            const y = y1;
            if (y <= by1 || y >= by2) return false;
            return Math.max(Math.min(x1, x2), bx1) < Math.min(Math.max(x1, x2), bx2) - 0.5;
        }
        const x = x1;
        if (x <= bx1 || x >= bx2) return false;
        return Math.max(Math.min(y1, y2), by1) < Math.min(Math.max(y1, y2), by2) - 0.5;
    }

    function segmentOverlapsUsed(x1, y1, x2, y2, reg, tol) {
        const t = tol || 3;
        if (Math.abs(y1 - y2) < 0.5) {
            const y = y1, a = Math.min(x1, x2), b = Math.max(x1, x2);
            if (b - a < 1) return false;
            for (let i = 0; i < reg.h.length; i++) {
                const s = reg.h[i];
                if (Math.abs(s.c - y) < t && intervalOverlap(a, b, s.a, s.b, 1)) return true;
            }
            return false;
        }
        const x = x1, a = Math.min(y1, y2), b = Math.max(y1, y2);
        if (b - a < 1) return false;
        for (let i = 0; i < reg.v.length; i++) {
            const s = reg.v[i];
            if (Math.abs(s.c - x) < t && intervalOverlap(a, b, s.a, s.b, 1)) return true;
        }
        return false;
    }

    function countSegmentCrossings(x1, y1, x2, y2, reg) {
        let count = 0;
        if (Math.abs(y1 - y2) < 0.5) {
            const y = y1, a = Math.min(x1, x2), b = Math.max(x1, x2);
            for (let i = 0; i < reg.v.length; i++) {
                const s = reg.v[i];
                if (s.c > a + 1 && s.c < b - 1 && y > s.a + 1 && y < s.b - 1) count++;
            }
        } else {
            const x = x1, a = Math.min(y1, y2), b = Math.max(y1, y2);
            for (let i = 0; i < reg.h.length; i++) {
                const s = reg.h[i];
                if (s.c > a + 1 && s.c < b - 1 && x > s.a + 1 && x < s.b - 1) count++;
            }
        }
        return count;
    }

    function registerPolyline(pts, reg, edgeId) {
        for (let i = 0; i < pts.length - 1; i++) {
            const [x1, y1] = pts[i], [x2, y2] = pts[i + 1];
            if (Math.abs(y1 - y2) < 0.5) {
                if (Math.abs(x2 - x1) >= 1) {
                    reg.h.push({ c: y1, a: Math.min(x1, x2), b: Math.max(x1, x2), id: edgeId });
                }
            } else if (Math.abs(x1 - x2) < 0.5) {
                if (Math.abs(y2 - y1) >= 1) {
                    reg.v.push({ c: x1, a: Math.min(y1, y2), b: Math.max(y1, y2), id: edgeId });
                }
            }
        }
    }

    function polylineClean(pts, obstacles, pad, reg, ignoreIds) {
        for (let i = 0; i < pts.length - 1; i++) {
            const [x1, y1] = pts[i], [x2, y2] = pts[i + 1];
            for (let j = 0; j < obstacles.length; j++) {
                const o = obstacles[j];
                if (ignoreIds && ignoreIds.has(o.id)) continue;
                if (segmentHitsBox(x1, y1, x2, y2, o, pad)) return false;
            }
            if (segmentOverlapsUsed(x1, y1, x2, y2, reg, 5)) return false;
        }
        return true;
    }

    function uniqueSorted(arr, tol) {
        const t = tol || 2;
        const s = arr.filter(Number.isFinite).sort((a, b) => a - b);
        const out = [];
        for (let i = 0; i < s.length; i++) {
            if (!out.length || s[i] - out[out.length - 1] >= t) out.push(Math.round(s[i] * 2) / 2);
        }
        return out;
    }

    function nearestIndex(arr, val) {
        let best = 0, bestD = Infinity;
        for (let i = 0; i < arr.length; i++) {
            const d = Math.abs(arr[i] - val);
            if (d < bestD) { bestD = d; best = i; }
        }
        return best;
    }

    function findFreeTrack(preferred, minSpan, maxSpan, usedList, obstacles, isVert, pad, step) {
        const candidates = [preferred];
        for (let k = 1; k <= 24; k++) {
            candidates.push(preferred + k * step);
            candidates.push(preferred - k * step);
        }
        for (const c of candidates) {
            let blocked = false;
            for (let i = 0; i < usedList.length; i++) {
                const s = usedList[i];
                if (Math.abs(s.c - c) < step * 0.65 && intervalOverlap(minSpan, maxSpan, s.a, s.b, 1)) {
                    blocked = true;
                    break;
                }
            }
            if (blocked) continue;
            for (let i = 0; i < obstacles.length; i++) {
                const hit = isVert
                    ? segmentHitsBox(c, minSpan, c, maxSpan, obstacles[i], pad)
                    : segmentHitsBox(minSpan, c, maxSpan, c, obstacles[i], pad);
                if (hit) { blocked = true; break; }
            }
            if (!blocked) return c;
        }
        return preferred;
    }

    // Main orthogonal router between two exterior anchor stubs (sx,sy) -> (tx,ty).
    function routeOrthogonal(pStart, sx, sy, tx, ty, pEnd, obstacles, reg, edgeId, ignoreIds, opt) {
        const pad = (opt && opt.pad != null) ? opt.pad : 6;
        const laneGap = (opt && opt.laneGap != null) ? opt.laneGap : LANE_GAP;

        // 1. Fast path: straight horizontal line if aligned and clean.
        if (Math.abs(sy - ty) < 0.8) {
            const straight = simplifyPoints([pStart, [sx, sy], [tx, sy], pEnd]);
            if (polylineClean([[sx, sy], [tx, sy]], obstacles, pad, reg, ignoreIds)) {
                return straight;
            }
        }

        // 2. Fast path: clean 3-segment H-V-H using a free vertical lane between sx and tx.
        const minX = Math.min(sx, tx), maxX = Math.max(sx, tx);
        const minY = Math.min(sy, ty), maxY = Math.max(sy, ty);
        const midX = (sx + tx) / 2;
        const laneCandX = [midX];
        for (let k = 1; k <= 12; k++) {
            if (midX + k * laneGap < maxX - 4) laneCandX.push(midX + k * laneGap);
            if (midX - k * laneGap > minX + 4) laneCandX.push(midX - k * laneGap);
        }
        let bestFast = null, bestFastScore = Infinity;
        for (let i = 0; i < laneCandX.length; i++) {
            const mx = laneCandX[i];
            const inner = [[sx, sy], [mx, sy], [mx, ty], [tx, ty]];
            if (!polylineClean(inner, obstacles, pad, reg, ignoreIds)) continue;
            const full = simplifyPoints([pStart, ...inner, pEnd]);
            let cross = 0;
            for (let s = 0; s < full.length - 1; s++) {
                cross += countSegmentCrossings(full[s][0], full[s][1], full[s + 1][0], full[s + 1][1], reg);
            }
            const score = cross * 1000 + Math.abs(mx - midX);
            if (score < bestFastScore) {
                bestFastScore = score;
                bestFast = full;
                if (cross === 0 && i === 0) break;
            }
        }
        if (bestFast && bestFastScore < 1000) return bestFast;

        // Build obstacle-aware sparse Hanan + corridor grid scoped to the route region for fast A*.
        let bMinX = Math.min(sx, tx, pStart[0], pEnd[0]);
        let bMaxX = Math.max(sx, tx, pStart[0], pEnd[0]);
        let bMinY = Math.min(sy, ty, pStart[1], pEnd[1]);
        let bMaxY = Math.max(sy, ty, pStart[1], pEnd[1]);
        const winPad = 240;
        const wMinX = bMinX - winPad, wMaxX = bMaxX + winPad;
        const wMinY = bMinY - winPad, wMaxY = bMaxY + winPad;
        const xs = [sx, tx];
        const ys = [sy, ty];
        const obsPad = Math.max(OBSTACLE_PAD, pad + 8);
        const activeObs = [];
        const localObs = [];
        for (let i = 0; i < obstacles.length; i++) {
            const o = obstacles[i];
            if (ignoreIds && ignoreIds.has(o.id)) continue;
            activeObs.push(o);
            bMinX = Math.min(bMinX, o.x);
            bMaxX = Math.max(bMaxX, o.x + o.w);
            bMinY = Math.min(bMinY, o.y);
            bMaxY = Math.max(bMaxY, o.y + o.h);
            if (o.x + o.w >= wMinX && o.x <= wMaxX && o.y + o.h >= wMinY && o.y <= wMaxY) {
                localObs.push(o);
                xs.push(o.x - obsPad, o.x + o.w + obsPad);
                ys.push(o.y - obsPad, o.y + o.h + obsPad);
            }
        }

        // Add midpoints of open gaps between local obstacle intervals.
        const xEdges = uniqueSorted(localObs.flatMap(o => [o.x, o.x + o.w]), 6);
        const yEdges = uniqueSorted(localObs.flatMap(o => [o.y, o.y + o.h]), 6);
        for (let i = 0; i < xEdges.length - 1; i++) {
            const a = xEdges[i], b = xEdges[i + 1];
            if (b - a >= obsPad * 1.4) xs.push((a + b) / 2);
        }
        for (let i = 0; i < yEdges.length - 1; i++) {
            const a = yEdges[i], b = yEdges[i + 1];
            if (b - a >= obsPad * 1.4) ys.push((a + b) / 2);
        }

        // Perimeter highway tracks (only 3 levels needed near route span).
        const perimGap = laneGap;
        for (let k = 0; k < 3; k++) {
            xs.push(bMinX - OUTER_PAD - k * perimGap, bMaxX + OUTER_PAD + k * perimGap);
            ys.push(bMinY - OUTER_PAD - k * perimGap, bMaxY + OUTER_PAD + k * perimGap);
        }

        // Inject parallel offset tracks only for busy segments overlapping our local window.
        const seenX = new Set();
        const seenY = new Set();
        reg.v.forEach(s => {
            if (s.c < wMinX || s.c > wMaxX || s.b < wMinY || s.a > wMaxY) return;
            if (Math.abs(s.c - sx) < 4 || Math.abs(s.c - tx) < 4) return;
            const rc = Math.round(s.c);
            if (!seenX.has(rc)) { seenX.add(rc); xs.push(rc - laneGap, rc + laneGap); }
        });
        reg.h.forEach(s => {
            if (s.c < wMinY || s.c > wMaxY || s.b < wMinX || s.a > wMaxX) return;
            if (Math.abs(s.c - sy) < 4 || Math.abs(s.c - ty) < 4) return;
            const rc = Math.round(s.c);
            if (!seenY.has(rc)) { seenY.add(rc); ys.push(rc - laneGap, rc + laneGap); }
        });

        // Snap near-duplicate coords except exact sx/tx and sy/ty.
        const gridX = uniqueSorted(xs, 6);
        const gridY = uniqueSorted(ys, 6);
        if (!gridX.some(v => Math.abs(v - sx) < 0.5)) gridX.push(sx);
        if (!gridX.some(v => Math.abs(v - tx) < 0.5)) gridX.push(tx);
        if (!gridY.some(v => Math.abs(v - sy) < 0.5)) gridY.push(sy);
        if (!gridY.some(v => Math.abs(v - ty) < 0.5)) gridY.push(ty);
        gridX.sort((a, b) => a - b);
        gridY.sort((a, b) => a - b);

        const nx = gridX.length, ny = gridY.length;
        const startIx = nearestIndex(gridX, sx), startIy = nearestIndex(gridY, sy);
        const endIx = nearestIndex(gridX, tx), endIy = nearestIndex(gridY, ty);

        // Node state = (ix, iy, dir) where dir: 0=none, 1=horiz, 2=vert.
        const strideY = 3;
        const strideX = ny * strideY;
        const total = nx * strideX;
        const gScore = new Float64Array(total);
        gScore.fill(Infinity);
        const prev = new Int32Array(total);
        prev.fill(-1);
        const heap = new MinHeap();

        const keyOf = (ix, iy, d) => ix * strideX + iy * strideY + d;
        const hCost = (ix, iy) => (Math.abs(gridX[ix] - gridX[endIx]) + Math.abs(gridY[iy] - gridY[endIy])) * 1.15;

        const startKey = keyOf(startIx, startIy, 0);
        gScore[startKey] = 0;
        heap.push({ k: startKey, ix: startIx, iy: startIy, d: 0, g: 0, f: hCost(startIx, startIy) });

        // Prefer stepping away in stub direction on first move.
        const sDx = Math.sign(sx - pStart[0]);
        const sDy = Math.sign(sy - pStart[1]);
        const tDx = Math.sign(tx - pEnd[0]);
        const tDy = Math.sign(ty - pEnd[1]);

        let bestGoal = -1;
        const DIRS = [[1, 0, 1], [-1, 0, 1], [0, 1, 2], [0, -1, 2]];

        const maxIter = Math.min(10000, total * 3 + 1200);
        let iter = 0;
        while (heap.size && iter++ < maxIter) {
            const cur = heap.pop();
            if (cur.g > gScore[cur.k] + 1e-6) continue;
            if (cur.ix === endIx && cur.iy === endIy) {
                bestGoal = cur.k;
                break;
            }
            const cx = gridX[cur.ix], cy = gridY[cur.iy];
            for (let m = 0; m < 4; m++) {
                const [dx, dy, nd] = DIRS[m];
                const nix = cur.ix + dx, niy = cur.iy + dy;
                if (nix < 0 || nix >= nx || niy < 0 || niy >= ny) continue;
                const nxv = gridX[nix], nyv = gridY[niy];
                const dist = Math.abs(nxv - cx) + Math.abs(nyv - cy);
                if (dist < 0.1) continue;

                // Hard obstacle collision check.
                let hitObs = false;
                for (let j = 0; j < activeObs.length; j++) {
                    if (segmentHitsBox(cx, cy, nxv, nyv, activeObs[j], pad)) {
                        hitObs = true;
                        break;
                    }
                }
                if (hitObs) continue;

                // Penalize collinear overlap very heavily, crossing moderately, bends slightly.
                let pen = 0;
                if (segmentOverlapsUsed(cx, cy, nxv, nyv, reg, 5)) pen += 50000;
                else if (segmentOverlapsUsed(cx, cy, nxv, nyv, reg, 9)) pen += 600;
                const cross = countSegmentCrossings(cx, cy, nxv, nyv, reg);
                if (cross) pen += cross * 1200;
                if (cur.d !== 0 && cur.d !== nd) pen += 95;
                // Tiny penalty if immediately doubling back toward start stub.
                if (cur.d === 0 && ((sDx && dx === -sDx) || (sDy && dy === -sDy))) pen += 500;
                // Tiny penalty if approaching end stub from wrong direction.
                if (nix === endIx && niy === endIy && ((tDx && dx === tDx) || (tDy && dy === tDy))) pen += 300;

                const ng = cur.g + dist + pen;
                const nk = keyOf(nix, niy, nd);
                if (ng + 1e-6 < gScore[nk]) {
                    gScore[nk] = ng;
                    prev[nk] = cur.k;
                    heap.push({ k: nk, ix: nix, iy: niy, d: nd, g: ng, f: ng + hCost(nix, niy) });
                }
            }
        }

        if (bestGoal >= 0) {
            const pathPts = [];
            let cur = bestGoal;
            while (cur >= 0) {
                const ix = Math.floor(cur / strideX);
                const rem = cur - ix * strideX;
                const iy = Math.floor(rem / strideY);
                pathPts.push([gridX[ix], gridY[iy]]);
                cur = prev[cur];
            }
            pathPts.reverse();
            return simplifyPoints([pStart, ...pathPts, pEnd]);
        }

        // Last-resort guaranteed clean perimeter fallback (above or below all obstacles).
        const topY = findFreeTrack(bMinY - OUTER_PAD, minX, maxX, reg.h, activeObs, false, pad, laneGap);
        return simplifyPoints([pStart, [sx, sy], [sx, topY], [tx, topY], [tx, ty], pEnd]);
    }

    function addHops(pts, allRoutes, selfIdx) {
        if (pts.length < 2) return '';
        let d = `M${pts[0][0]},${pts[0][1]}`;
        for (let i = 0; i < pts.length - 1; i++) {
            const a = pts[i], b = pts[i + 1];
            if (Math.abs(a[0] - b[0]) < 0.8 && Math.abs(b[1] - a[1]) > 18) {
                const x = a[0];
                const dir = Math.sign(b[1] - a[1]);
                const yMin = Math.min(a[1], b[1]), yMax = Math.max(a[1], b[1]);
                const hops = [];
                for (let j = 0; j < allRoutes.length; j++) {
                    if (j === selfIdx) continue;
                    const op = allRoutes[j].pts;
                    for (let k = 0; k < op.length - 1; k++) {
                        const p = op[k], q = op[k + 1];
                        if (Math.abs(p[1] - q[1]) < 0.8) {
                            const hy = p[1];
                            if (hy > yMin + 10 && hy < yMax - 10 && x > Math.min(p[0], q[0]) + 10 && x < Math.max(p[0], q[0]) - 10) {
                                if (!hops.some(v => Math.abs(v - hy) < 15)) hops.push(hy);
                            }
                        }
                    }
                }
                hops.sort((m, n) => (m - n) * dir);
                hops.forEach(y => {
                    d += `L${x},${y - 7 * dir}A7,7 0 0 ${dir > 0 ? 1 : 0} ${x},${y + 7 * dir}`;
                });
            }
            d += `L${b[0]},${b[1]}`;
        }
        return d;
    }

    function rectToSegmentDist(box, x1, y1, x2, y2) {
        const bx1 = box.x, bx2 = box.x + box.w;
        const by1 = box.y, by2 = box.y + box.h;
        if (Math.abs(y1 - y2) < 0.8) {
            const y = y1;
            const sx1 = Math.min(x1, x2), sx2 = Math.max(x1, x2);
            const dx = sx2 < bx1 ? bx1 - sx2 : sx1 > bx2 ? sx1 - bx2 : 0;
            const dy = y < by1 ? by1 - y : y > by2 ? y - by2 : 0;
            return Math.hypot(dx, dy);
        }
        const x = x1;
        const sy1 = Math.min(y1, y2), sy2 = Math.max(y1, y2);
        const dx = x < bx1 ? bx1 - x : x > bx2 ? x - bx2 : 0;
        const dy = sy2 < by1 ? by1 - sy2 : sy1 > by2 ? sy1 - by2 : 0;
        return Math.hypot(dx, dy);
    }

    function rectDist(a, b) {
        const dx = a.x + a.w < b.x ? b.x - (a.x + a.w) : b.x + b.w < a.x ? a.x - (b.x + b.w) : 0;
        const dy = a.y + a.h < b.y ? b.y - (a.y + a.h) : b.y + b.h < a.y ? a.y - (b.y + b.h) : 0;
        return Math.hypot(dx, dy);
    }

    // Uniform visual glyph bounding box for BOTH "1" and "M" at LABEL_FONT_SIZE bold Arial.
    // text-anchor="middle" at alphabetic baseline y => glyph spans [x - w/2, x + w/2] x [y - h, y].
    function labelBoxOf(c) {
        const w = c.w || LABEL_W;
        const h = c.h || LABEL_H;
        return { x: c.x - w / 2, y: c.y - h, w, h };
    }

    function placeLabel(candidates, placedBoxes, obstacles, segs, minClear, frameSegs) {
        const reqObs = typeof minClear === 'object' ? minClear.obs : (minClear != null ? minClear : 9);
        const reqSeg = typeof minClear === 'object' ? minClear.seg : (minClear != null ? minClear : 7);
        const reqLbl = typeof minClear === 'object' ? minClear.lbl : (minClear != null ? minClear : 9);
        const reqFrame = typeof minClear === 'object' && minClear.frame != null ? minClear.frame : 9;
        let best = candidates[0], bestScore = -Infinity;
        for (let i = 0; i < candidates.length; i++) {
            const c = candidates[i];
            const box = labelBoxOf(c);
            let minObs = Infinity, minSeg = Infinity, minLbl = Infinity, minFrame = Infinity;
            for (let j = 0; j < obstacles.length; j++) {
                const d = rectDist(box, obstacles[j]);
                if (d < minObs) minObs = d;
            }
            for (let j = 0; j < placedBoxes.length; j++) {
                const d = rectDist(box, placedBoxes[j]);
                if (d < minLbl) minLbl = d;
            }
            if (segs) {
                for (let j = 0; j < segs.length; j++) {
                    const s = segs[j];
                    const d = rectToSegmentDist(box, s[0], s[1], s[2], s[3]);
                    if (d < minSeg) minSeg = d;
                }
            }
            if (frameSegs) {
                for (let j = 0; j < frameSegs.length; j++) {
                    const s = frameSegs[j];
                    const d = rectToSegmentDist(box, s[0], s[1], s[2], s[3]);
                    if (d < minFrame) minFrame = d;
                }
            }
            if (minObs >= reqObs && minSeg >= reqSeg && minLbl >= reqLbl && minFrame >= reqFrame) {
                placedBoxes.push(box);
                return { ...c, fontSize: LABEL_FONT_SIZE, box };
            }
            // If no candidate meets full clearance, maximize worst shortfall relative to required margins.
            const worstGap = Math.min(minObs - reqObs, minSeg - reqSeg, minLbl - reqLbl, minFrame - reqFrame);
            const score = worstGap * 100 - i * 0.5;
            if (score > bestScore) {
                bestScore = score;
                best = c;
            }
        }
        const bestBox = labelBoxOf(best);
        placedBoxes.push(bestBox);
        return { ...best, fontSize: LABEL_FONT_SIZE, box: bestBox };
    }

    function frameRectOf(items) {
        const x = Math.min(...items.map(i => i.x)) - FRAME_PAD.x;
        const y = Math.min(...items.map(i => i.y)) - FRAME_PAD.top;
        const w = Math.max(...items.map(i => i.x + i.w)) + FRAME_PAD.x - x;
        const h = Math.max(...items.map(i => i.y + i.h)) + FRAME_PAD.bot - y;
        return { x, y, w, h };
    }

    function computeTransformasiFrames(tables, rels, fullBoxes, diamonds, DW, DH) {
        const groups = Object.create(null);
        Object.keys(tables).forEach(n => {
            const b = fullBoxes[n];
            groups[n] = [{ x: b.x, y: b.y, w: b.w, h: b.h }];
        });
        const frames = [];
        rels.forEach((r, i) => {
            const d = diamonds[i];
            const o = relationOwner(r, tables);
            const area = { x: d.x - DW / 2, y: d.y - DH / 2, w: DW, h: DH };
            if (o && groups[o]) groups[o].push(area);
            else frames.push(frameRectOf([area]));
        });
        Object.values(groups).forEach(items => frames.push(frameRectOf(items)));
        return frames;
    }

    function frameBorderSegments(frames) {
        const segs = [];
        frames.forEach(f => {
            segs.push(
                [f.x, f.y, f.x + f.w, f.y],
                [f.x + f.w, f.y, f.x + f.w, f.y + f.h],
                [f.x + f.w, f.y + f.h, f.x, f.y + f.h],
                [f.x, f.y + f.h, f.x, f.y]
            );
        });
        return segs;
    }

    function collectSegments(routePtsList) {
        const segs = [];
        for (let i = 0; i < routePtsList.length; i++) {
            const pts = routePtsList[i];
            for (let k = 0; k < pts.length - 1; k++) {
                segs.push([pts[k][0], pts[k][1], pts[k + 1][0], pts[k + 1][1]]);
            }
        }
        return segs;
    }

    // ------------------------------------------------------------------
    // 1. LRS LAYOUT (layered left-to-right: parent PK on left, FK child on right)
    // ------------------------------------------------------------------
    function layoutLRS(tables, rels) {
        const names = Object.keys(tables).sort(cmpStr);
        if (!names.length) return {};
        const { connected, isolated } = buildComponents(names, rels);
        const pos = {};
        let curY = 20;

        connected.forEach(comp => {
            const set = new Set(comp);
            const compRels = rels.filter(r => set.has(r.a) && set.has(r.b));
            const { layers, layer } = layerComponent(comp, compRels, tables);

            // Dynamic column width & gap scaled by edge density between adjacent layers.
            const colW = layers.map(arr => Math.max(0, ...arr.map(n => tables[n].w)));
            const colGap = layers.map((_, li) => {
                if (li === layers.length - 1) return 0;
                const crossing = compRels.filter(r => {
                    const la = layer[r.a], lb = layer[r.b];
                    const mn = Math.min(la, lb), mx = Math.max(la, lb);
                    return mn <= li && mx >= li + 1;
                }).length;
                return Math.max(210, 128 + crossing * 26);
            });
            const colX = [];
            let cx = 20;
            layers.forEach((_, li) => {
                colX[li] = cx;
                cx += colW[li] + colGap[li];
            });

            // Count back-edges / skip-edges to leave extra vertical headroom.
            const hasSkip = compRels.some(r => r.a !== r.b && Math.abs(layer[r.a] - layer[r.b]) > 1);
            const hasCycle = compRels.some(r => {
                if (r.a === r.b) return false;
                const pc = directedParentChild(r, tables);
                return layer[pc.parent] >= layer[pc.child];
            });
            const rowGap = hasSkip || hasCycle ? 96 : 74;

            // Initial stack per layer, then center each layer around the tallest layer.
            const layerH = layers.map(arr => arr.reduce((s, n) => s + tables[n].h, 0) + Math.max(0, arr.length - 1) * rowGap);
            const maxH = Math.max(...layerH);
            const yPos = Object.create(null);
            layers.forEach((arr, li) => {
                let y = curY + (maxH - layerH[li]) / 2;
                arr.forEach(n => {
                    yPos[n] = y;
                    y += tables[n].h + rowGap;
                });
            });

            // Light vertical alignment toward connected neighbors (without violating rowGap).
            const adj = Object.create(null);
            comp.forEach(n => adj[n] = []);
            compRels.forEach(r => {
                if (r.a === r.b) return;
                adj[r.a].push(r.b);
                adj[r.b].push(r.a);
            });
            for (let pass = 0; pass < 4; pass++) {
                layers.forEach((arr, li) => {
                    if (arr.length <= 1) {
                        const n = arr[0];
                        if (adj[n].length) {
                            const targetCenter = adj[n].reduce((s, nb) => s + yPos[nb] + tables[nb].h / 2, 0) / adj[n].length;
                            yPos[n] = targetCenter - tables[n].h / 2;
                        }
                        return;
                    }
                    const desired = arr.map(n => {
                        const nbs = adj[n];
                        if (!nbs.length) return yPos[n];
                        const targetCenter = nbs.reduce((s, nb) => s + yPos[nb] + tables[nb].h / 2, 0) / nbs.length;
                        return targetCenter - tables[n].h / 2;
                    });
                    // Enforce sequential order and minimum rowGap.
                    for (let i = 1; i < arr.length; i++) {
                        const minY = desired[i - 1] + tables[arr[i - 1]].h + rowGap;
                        if (desired[i] < minY) desired[i] = minY;
                    }
                    const oldMid = (yPos[arr[0]] + yPos[arr[arr.length - 1]] + tables[arr[arr.length - 1]].h) / 2;
                    const newMid = (desired[0] + desired[arr.length - 1] + tables[arr[arr.length - 1]].h) / 2;
                    const shift = oldMid - newMid;
                    arr.forEach((n, i) => yPos[n] = desired[i] + shift);
                });
            }

            // Normalize component top edge so nothing overlaps previous component.
            const minCompY = Math.min(...comp.map(n => yPos[n]));
            const yShift = curY + (hasCycle ? 44 : 0) - minCompY;
            let compBottom = curY;
            layers.forEach((arr, li) => {
                arr.forEach(n => {
                    const y = Math.round(yPos[n] + yShift);
                    // Right-align roots slightly? Left-align within column keeps FK columns crisp.
                    pos[n] = { x: Math.round(colX[li]), y };
                    compBottom = Math.max(compBottom, y + tables[n].h);
                });
            });
            curY = compBottom + 110;
        });

        // Pack isolated tables cleanly below connected components.
        if (isolated.length) {
            const cols = Math.min(isolated.length, Math.max(2, Math.ceil(Math.sqrt(isolated.length * 1.8))));
            const colW = [];
            const rowH = [];
            isolated.forEach((n, i) => {
                const c = i % cols, r = Math.floor(i / cols);
                colW[c] = Math.max(colW[c] || 0, tables[n].w);
                rowH[r] = Math.max(rowH[r] || 0, tables[n].h);
            });
            isolated.forEach((n, i) => {
                const c = i % cols, r = Math.floor(i / cols);
                const x = 20 + colW.slice(0, c).reduce((a, v) => a + v + 80, 0);
                const y = curY + rowH.slice(0, r).reduce((a, v) => a + v + 60, 0);
                pos[n] = { x: Math.round(x), y: Math.round(y) };
            });
        }
        return pos;
    }

    // ------------------------------------------------------------------
    // 2. LRS ORTHOGONAL EDGE ROUTER (exact PK/FK column rows, zero overlap)
    // ------------------------------------------------------------------
    function routeLRS(tables, rels, pos, opts) {
        const HEAD = opts.HEAD, ROW = opts.ROW;
        const obstacles = Object.values(tables).map(t => ({
            id: t.name,
            x: pos[t.name].x,
            y: pos[t.name].y,
            w: t.w,
            h: t.h
        }));
        const obsMap = Object.create(null);
        obstacles.forEach(o => obsMap[o.id] = o);

        const rowCenterY = (tName, colName) => {
            const idx = tables[tName].cols.findIndex(c => c.n === colName);
            return pos[tName].y + HEAD + ROW * Math.max(0, idx) + ROW / 2;
        };

        // Determine exit/entry side for each relation.
        const specs = rels.map((r, i) => {
            const A = obsMap[r.a], B = obsMap[r.b];
            const ya = rowCenterY(r.a, r.ac);
            const yb = rowCenterY(r.b, r.bc);
            let d1, d2;
            if (r.a === r.b) {
                d1 = 1; d2 = 1;
            } else if (B.x >= A.x + A.w + 60) {
                d1 = 1; d2 = -1;
            } else if (A.x >= B.x + B.w + 60) {
                d1 = -1; d2 = 1;
            } else {
                // Horizontally overlapping tables: prefer right side if less obstructed, else left.
                const rightClear = !obstacles.some(o => o.id !== r.a && o.id !== r.b && o.x >= Math.max(A.x + A.w, B.x + B.w) && o.x < Math.max(A.x + A.w, B.x + B.w) + 90 && o.y < Math.max(ya, yb) + 20 && o.y + o.h > Math.min(ya, yb) - 20);
                d1 = d2 = rightClear ? 1 : -1;
            }
            return { r, i, A, B, ya, yb, d1, d2, spanX: Math.abs((A.x + A.w / 2) - (B.x + B.w / 2)) };
        });

        // Spread multiple endpoints attached to the exact same (table, col, side) strictly inside its row height.
        const portBuckets = Object.create(null);
        const addPort = (spec, end, tName, colName, side, baseY, partnerY) => {
            const k = tName + '|' + colName + '|' + side;
            (portBuckets[k] ||= []).push({ spec, end, baseY, partnerY });
        };
        specs.forEach(s => {
            addPort(s, 1, s.r.a, s.r.ac, s.d1, s.ya, s.yb);
            addPort(s, 2, s.r.b, s.r.bc, s.d2, s.yb, s.ya);
        });
        Object.values(portBuckets).forEach(list => {
            list.sort((a, b) => {
                // For self-loops going down from the same PK, farther target exits higher so loops nest without crossing.
                if (a.spec.r.a === a.spec.r.b && b.spec.r.a === b.spec.r.b && a.partnerY > a.baseY && b.partnerY > b.baseY) {
                    return b.partnerY - a.partnerY || a.spec.i - b.spec.i;
                }
                return a.partnerY - b.partnerY || a.spec.i - b.spec.i;
            });
            const m = list.length;
            const maxSpread = m > 1 ? Math.min(9, (ROW - 12) / (m - 1)) : 0;
            list.forEach((item, idx) => {
                const offset = m === 1 ? 0 : (idx - (m - 1) / 2) * maxSpread;
                if (item.end === 1) {
                    item.spec.y1 = item.baseY + offset;
                    item.spec.p1idx = idx;
                    item.spec.p1cnt = m;
                } else {
                    item.spec.y2 = item.baseY + offset;
                    item.spec.p2idx = idx;
                    item.spec.p2cnt = m;
                }
            });
        });

        // Assign nesting rank for self-loops per table (smaller vertical span sits closer inside).
        const selfGroups = Object.create(null);
        specs.forEach(s => {
            if (s.r.a === s.r.b) (selfGroups[s.r.a] ||= []).push(s);
        });
        Object.values(selfGroups).forEach(list => {
            list.sort((a, b) => Math.abs(a.y2 - a.y1) - Math.abs(b.y2 - b.y1) || a.i - b.i);
            list.forEach((s, idx) => s.selfRank = idx);
        });

        // Route shorter/direct edges first so long/back-edges detour cleanly around them.
        const order = specs.slice().sort((a, b) => {
            const selfA = a.r.a === a.r.b ? 0 : 1;
            const selfB = b.r.a === b.r.b ? 0 : 1;
            if (selfA !== selfB) return selfA - selfB;
            return a.spanX - b.spanX || Math.abs(a.ya - a.yb) - Math.abs(b.ya - b.yb) || a.i - b.i;
        });

        const markExtent = card => ({
            '1': 20,
            '01': 46,
            'M': 24,
            '1M': 25,
            '0M': 44
        }[String(card || '').toUpperCase()] || 25);

        const reg = { h: [], v: [] };
        const results = new Array(rels.length);
        const markBoxes = [];

        // Pre-compute exit/entry stubs and reserve them in reg.h so earlier routes never cut along a later edge's stub.
        order.forEach(s => {
            const { r, A, B, d1, d2, y1, y2 } = s;
            s.x1 = d1 > 0 ? A.x + A.w : A.x;
            s.x2 = d2 > 0 ? B.x + B.w : B.x;
            s.ext1 = markExtent(r.s);
            s.ext2 = markExtent(r.e);
            s.baseStub1 = Math.max(LRS_STUB, s.ext1 + 8 + LABEL_W + 8);
            s.baseStub2 = Math.max(LRS_STUB, s.ext2 + 8 + LABEL_W + 8);
            if (r.a !== r.b) {
                s.sx = s.x1 + d1 * (s.baseStub1 + (s.p1cnt > 1 ? s.p1idx * LANE_GAP : 0));
                s.tx = s.x2 + d2 * (s.baseStub2 + (s.p2cnt > 1 ? s.p2idx * LANE_GAP : 0));
                reg.h.push({ c: y1, a: Math.min(s.x1, s.sx), b: Math.max(s.x1, s.sx), id: s.i, stub: true });
                reg.h.push({ c: y2, a: Math.min(s.x2, s.tx), b: Math.max(s.x2, s.tx), id: s.i, stub: true });
            }
        });

        order.forEach(s => {
            const { r, i, d1, d2, y1, y2, x1, x2, ext1, ext2, baseStub1, baseStub2 } = s;
            let pts;

            if (r.a === r.b) {
                // Dedicated clean self-loop outside the right/left side; shorter vertical span stays inside so loops nest with 0 crossings.
                const baseSelf = Math.max(baseStub1, baseStub2);
                const sx = x1 + d1 * baseSelf;
                const loopX = findFreeTrack(sx + d1 * (18 + (s.selfRank || 0) * (LANE_GAP + 4)), Math.min(y1, y2) - 8, Math.max(y1, y2) + 8, reg.v, obstacles, true, 8, LANE_GAP + 4);
                pts = simplifyPoints([[x1, y1], [loopX, y1], [loopX, y2], [x2, y2]]);
            } else {
                // Remove this edge's own pre-reserved stubs before routing it.
                reg.h = reg.h.filter(seg => !(seg.stub && seg.id === i));
                pts = routeOrthogonal([x1, y1], s.sx, y1, s.tx, y2, [x2, y2], obstacles, reg, i, null, { pad: 8, laneGap: LANE_GAP });
            }

            registerPolyline(pts, reg, i);
            const mkBox = (px, py, d, ext) => ({ x: d > 0 ? px : px - ext, y: py - 12, w: ext, h: 24 });
            markBoxes.push(mkBox(x1, y1, d1, ext1), mkBox(x2, y2, d2, ext2));
            results[i] = { pts, d1, d2, p1: [x1, y1], p2: [x2, y2], ext1, ext2 };
        });

        // Place labels AFTER all routes & crow's foot marks are known.
        // Label sits ~8px past the outer edge of its own symbol and ~6px above/below its line.
        const allSegs = collectSegments(results.map(rt => rt.pts));
        const labelObstacles = obstacles.concat(markBoxes);
        const labelBoxes = [];
        const makeLRSLabelCandidates = (px, py, d, card, ext) => {
            const text = isMany(card) ? 'M' : '1';
            const w = LABEL_W, h = LABEL_H;
            const out = [];
            const xGaps = [ext + 8, ext + 16, ext + 26, ext + 38, ext + 52, ext + 68];
            const yGaps = [6, 12, 18, 26, 36, 48];
            yGaps.forEach(gy => {
                xGaps.forEach(gx => {
                    const x = px + d * (gx + w / 2);
                    out.push({ x, y: py - gy, w, h, text });       // above line: bottom edge at py - gy
                    out.push({ x, y: py + gy + h, w, h, text });   // below line: top edge at py + gy
                });
            });
            // Fallback directly above/below the symbol if congested immediately past the symbol.
            const fallbackX = [8, Math.max(8, ext - w)];
            const fallbackY = [18, 26, 36, 48];
            fallbackY.forEach(gy => {
                fallbackX.forEach(gx => {
                    const x = px + d * (gx + w / 2);
                    out.push({ x, y: py - gy, w, h, text });
                    out.push({ x, y: py + gy + h, w, h, text });
                });
            });
            return out;
        };
        order.forEach(s => {
            const rt = results[s.i];
            rt.l1 = placeLabel(makeLRSLabelCandidates(rt.p1[0], rt.p1[1], rt.d1, s.r.s, rt.ext1), labelBoxes, labelObstacles, allSegs, { obs: 8, seg: 6, lbl: 8 });
            rt.l2 = placeLabel(makeLRSLabelCandidates(rt.p2[0], rt.p2[1], rt.d2, s.r.e, rt.ext2), labelBoxes, labelObstacles, allSegs, { obs: 8, seg: 6, lbl: 8 });
        });

        // Add arc hops on vertical segments crossing horizontal segments.
        results.forEach((rt, i) => {
            rt.d = addHops(rt.pts, results, i);
        });
        return results;
    }

    // ------------------------------------------------------------------
    // 3. ERD & TRANSFORMASI LAYOUT (diamonds between entities, full attr bbox, M:M separated)
    // ------------------------------------------------------------------
    function measureEntityBox(t, ctx, opts) {
        const EH = opts.EH, LH = opts.LH;
        ctx.font = 'bold 24px Arial';
        const titleW = ctx.measureText(t.name).width + 44;
        ctx.font = '22px Arial';
        const attrW = Math.max(0, ...t.cols.map(c => ctx.measureText(c).width + 16));
        const rectW = Math.max(232, titleW);
        const fullW = Math.max(rectW, attrW);
        const extraH = t.cols.length ? 44 + (t.cols.length - 1) * LH + 14 : 0;
        const fullH = EH + extraH;
        return { rectW, fullW, rectH: EH, fullH };
    }

    function layoutERDLike(tables, rels, ctx, opts) {
        const mode = opts.mode || 'erd'; // 'erd' | 'transformasi'
        const EH = opts.EH, DW = opts.DW, DH = opts.DH, LH = opts.LH;
        const names = Object.keys(tables).sort(cmpStr);
        if (!names.length) return {};

        assignRelationKeys(rels);
        const metrics = Object.create(null);
        names.forEach(n => metrics[n] = measureEntityBox(tables[n], ctx, opts));

        // Group owned diamonds (Transformasi absorbs 1:M/1:1 into owner; ERD places between entities).
        const ownedBy = Object.create(null);
        const selfRels = Object.create(null);
        const mmRels = [];
        names.forEach(n => { ownedBy[n] = []; selfRels[n] = []; });

        rels.forEach(r => {
            if (r.a === r.b) {
                selfRels[r.a].push(r);
                return;
            }
            if (mode === 'transformasi') {
                const o = relationOwner(r, tables);
                if (o) ownedBy[o].push(r);
                else mmRels.push(r);
            } else {
                const ch = relationChild(r, tables) || r.b;
                ownedBy[ch].push(r);
            }
        });

        // Compute cell footprint for each entity (including absorbed diamonds in Transformasi & self-loops).
        const cellMeta = Object.create(null);
        const FRAME_PAD_X = FRAME_PAD.x;
        const FRAME_PAD_TOP = FRAME_PAD.top;
        const FRAME_PAD_BOT = FRAME_PAD.bot;
        const DIAM_GAP = 64;
        const DIAMOND_SIDE_GAP = 104;

        names.forEach(n => {
            const m = metrics[n];
            const incoming = ownedBy[n].length;
            const selfs = selfRels[n].length;
            const selfOwned = selfRels[n].filter(r => mode !== 'transformasi' || relationOwner(r, tables) !== null).length;

            // Left zone reserved for incoming diamonds attached on left (facing parent).
            const leftPad = incoming ? (DW + DIAMOND_SIDE_GAP + (mode === 'transformasi' ? FRAME_PAD_X : 0)) : (mode === 'transformasi' ? FRAME_PAD_X : 0);
            // Right zone reserved for self-loop diamonds (if any).
            const rightPad = selfs ? (DW + DIAMOND_SIDE_GAP + (mode === 'transformasi' ? FRAME_PAD_X : 0)) : (mode === 'transformasi' ? FRAME_PAD_X : 0);

            const stackH = incoming ? incoming * DH + (incoming - 1) * DIAM_GAP : 0;
            const selfH = selfs ? selfs * DH + (selfs - 1) * DIAM_GAP : 0;
            const topPad = mode === 'transformasi' ? FRAME_PAD_TOP : 12;
            const contentH = Math.max(m.fullH, stackH, selfH);
            const w = leftPad + m.fullW + rightPad;
            const h = topPad + contentH + (mode === 'transformasi' ? FRAME_PAD_BOT : 12);

            cellMeta[n] = { w, h, leftPad, rightPad, topPad, m, stackH, selfH };
        });

        const { connected, isolated } = buildComponents(names, rels);
        const pos = {};
        let curY = 40;

        connected.forEach(comp => {
            const set = new Set(comp);
            const compRels = rels.filter(r => set.has(r.a) && set.has(r.b));
            const { layers, layer } = layerComponent(comp, compRels, tables);

            // Check if any M:M relation bridges adjacent layers (needs extra corridor for its own dashed box!).
            const colW = layers.map(arr => Math.max(0, ...arr.map(n => cellMeta[n].w)));
            const colGap = layers.map((_, li) => {
                if (li === layers.length - 1) return 0;
                const hasMM = mode === 'transformasi' && mmRels.some(r => set.has(r.a) && set.has(r.b) && Math.min(layer[r.a], layer[r.b]) === li && Math.max(layer[r.a], layer[r.b]) === li + 1);
                const crossing = compRels.filter(r => {
                    const la = layer[r.a], lb = layer[r.b];
                    return Math.min(la, lb) <= li && Math.max(la, lb) >= li + 1;
                }).length;
                const base = hasMM ? (DW + FRAME_PAD_X * 2 + 120) : 110;
                return Math.max(base, 80 + crossing * 28);
            });

            const colX = [];
            let cx = 40;
            layers.forEach((_, li) => {
                colX[li] = cx;
                cx += colW[li] + colGap[li];
            });

            const rowGap = mode === 'transformasi' ? 110 : 90;
            const layerH = layers.map(arr => arr.reduce((s, n) => s + cellMeta[n].h, 0) + Math.max(0, arr.length - 1) * rowGap);
            const maxH = Math.max(...layerH);

            // Stack each layer vertically centered relative to the tallest layer.
            const cellY = Object.create(null);
            layers.forEach((arr, li) => {
                let y = curY + (maxH - layerH[li]) / 2;
                arr.forEach(n => {
                    cellY[n] = y;
                    y += cellMeta[n].h + rowGap;
                });
            });

            // Align entities with connected neighbors vertically inside their layer.
            const adj = Object.create(null);
            comp.forEach(n => adj[n] = []);
            compRels.forEach(r => {
                if (r.a === r.b) return;
                adj[r.a].push(r.b);
                adj[r.b].push(r.a);
            });
            for (let pass = 0; pass < 3; pass++) {
                layers.forEach(arr => {
                    const desired = arr.map(n => {
                        const nbs = adj[n];
                        if (!nbs.length) return cellY[n];
                        const avg = nbs.reduce((s, nb) => s + cellY[nb] + cellMeta[nb].h / 2, 0) / nbs.length;
                        return avg - cellMeta[n].h / 2;
                    });
                    for (let i = 1; i < arr.length; i++) {
                        const minY = desired[i - 1] + cellMeta[arr[i - 1]].h + rowGap;
                        if (desired[i] < minY) desired[i] = minY;
                    }
                    const oldMid = (cellY[arr[0]] + cellY[arr[arr.length - 1]] + cellMeta[arr[arr.length - 1]].h) / 2;
                    const newMid = (desired[0] + desired[arr.length - 1] + cellMeta[arr[arr.length - 1]].h) / 2;
                    const shift = oldMid - newMid;
                    arr.forEach((n, i) => cellY[n] = desired[i] + shift);
                });
            }

            const minY = Math.min(...comp.map(n => cellY[n]));
            const yShift = curY - minY;
            let compBottom = curY;

            // Place entity boxes inside their cells.
            layers.forEach((arr, li) => {
                arr.forEach(n => {
                    const cm = cellMeta[n];
                    const cy = Math.round(cellY[n] + yShift);
                    const ex = Math.round(colX[li] + cm.leftPad);
                    const ey = Math.round(cy + cm.topPad);
                    pos[n] = { x: ex, y: ey };
                    compBottom = Math.max(compBottom, cy + cm.h);
                });
            });

            // Helper to keep track of all placed diamond areas to avoid overlap.
            const entityFrames = [];
            comp.forEach(n => {
                const cm = cellMeta[n];
                entityFrames.push({
                    x: pos[n].x - cm.leftPad,
                    y: pos[n].y - cm.topPad,
                    w: cm.w,
                    h: cm.h
                });
            });
            const placedDiamonds = [];

            // Place owned (1:M / 1:1) diamonds facing their partner on the LEFT of owner (or centered vertically).
            comp.forEach(n => {
                const list = ownedBy[n];
                if (!list.length) return;
                const ownerPos = pos[n];
                // Sort by partner vertical center (so upper parent maps to upper diamond -> zero crossing!).
                list.sort((a, b) => {
                    const pa = a.a === n ? a.b : a.a;
                    const pb = b.a === n ? b.b : b.a;
                    const ya = pos[pa].y + EH / 2;
                    const yb = pos[pb].y + EH / 2;
                    return ya - yb || cmpStr(a.key, b.key);
                });
                const totalH = list.length * DH + (list.length - 1) * DIAM_GAP;
                const centerY = ownerPos.y + Math.max(EH / 2, (list.length > 1 ? Math.min(cellMeta[n].m.fullH / 2, totalH / 2) : EH / 2));
                const startY = Math.max(ownerPos.y + DH / 2, centerY - totalH / 2 + DH / 2);
                const dx = Math.round(ownerPos.x - DIAMOND_SIDE_GAP - DW / 2);
                list.forEach((r, idx) => {
                    const dy = Math.round(startY + idx * (DH + DIAM_GAP));
                    pos[r.key] = { x: dx, y: dy };
                    placedDiamonds.push({ x: dx - DW / 2, y: dy - DH / 2, w: DW, h: DH });
                });
            });

            // Place self-loop diamonds neatly on the RIGHT of their entity.
            comp.forEach(n => {
                const list = selfRels[n];
                if (!list.length) return;
                const ep = pos[n];
                const cm = cellMeta[n];
                const dx = Math.round(ep.x + cm.m.fullW + DIAMOND_SIDE_GAP + DW / 2);
                const totalH = list.length * DH + (list.length - 1) * DIAM_GAP;
                const startY = Math.round(ep.y + Math.max(DH / 2, EH / 2 - totalH / 2 + DH / 2));
                list.forEach((r, idx) => {
                    const dy = Math.round(startY + idx * (DH + DIAM_GAP));
                    pos[r.key] = { x: dx, y: dy };
                    placedDiamonds.push({ x: dx - DW / 2, y: dy - DH / 2, w: DW, h: DH });
                });
            });

            // Place M:M standalone diamonds in Transformasi strictly clear of ALL entity frames & other diamonds!
            if (mode === 'transformasi') {
                const compMM = mmRels.filter(r => set.has(r.a) && set.has(r.b));
                compMM.sort((a, b) => cmpStr(a.key, b.key));
                const framePad = FRAME_PAD_X + 12;
                // Collect exact tight entity group frames (excluding empty M:M corridor).
                const solidFrames = comp.map(n => {
                    const cm = cellMeta[n];
                    const items = [{ x: pos[n].x, y: pos[n].y, w: cm.m.fullW, h: cm.m.fullH }];
                    ownedBy[n].forEach(r => {
                        const d = pos[r.key];
                        items.push({ x: d.x - DW / 2, y: d.y - DH / 2, w: DW, h: DH });
                    });
                    selfRels[n].forEach(r => {
                        if (relationOwner(r, tables) !== null) {
                            const d = pos[r.key];
                            items.push({ x: d.x - DW / 2, y: d.y - DH / 2, w: DW, h: DH });
                        }
                    });
                    const x1 = Math.min(...items.map(i => i.x)) - FRAME_PAD_X;
                    const y1 = Math.min(...items.map(i => i.y)) - FRAME_PAD_TOP;
                    const x2 = Math.max(...items.map(i => i.x + i.w)) + FRAME_PAD_X;
                    const y2 = Math.max(...items.map(i => i.y + i.h)) + FRAME_PAD_BOT;
                    return { x: x1, y: y1, w: x2 - x1, h: y2 - y1 };
                });

                compMM.forEach(r => {
                    const A = pos[r.a], B = pos[r.b];
                    const ma = metrics[r.a], mb = metrics[r.b];
                    const midX = Math.round(((A.x + ma.fullW / 2) + (B.x + mb.fullW / 2)) / 2);
                    const midY = Math.round(((A.y + EH / 2) + (B.y + EH / 2)) / 2);

                    const candOffsets = [[0, 0]];
                    for (let k = 1; k <= 12; k++) {
                        const dy = k * (DH + 64);
                        const dx = k * (DW + 64);
                        candOffsets.push([0, -dy], [0, dy], [dx, 0], [-dx, 0]);
                    }
                    let placed = false;
                    for (const [ox, oy] of candOffsets) {
                        const dx = midX + ox, dy = midY + oy;
                        const box = { x: dx - DW / 2 - FRAME_PAD_X, y: dy - DH / 2 - FRAME_PAD_TOP, w: DW + FRAME_PAD_X * 2, h: DH + FRAME_PAD_TOP + FRAME_PAD_BOT };
                        const hitFrame = solidFrames.some(f => rectsOverlap(box, f, 14));
                        const hitDiam = placedDiamonds.some(d => rectsOverlap(box, d, framePad));
                        if (!hitFrame && !hitDiam) {
                            pos[r.key] = { x: dx, y: dy };
                            placedDiamonds.push(box);
                            compBottom = Math.max(compBottom, box.y + box.h);
                            placed = true;
                            break;
                        }
                    }
                    if (!placed) {
                        const dy = compBottom + FRAME_PAD_TOP + DH / 2 + 24;
                        pos[r.key] = { x: midX, y: dy };
                        const box = { x: midX - DW / 2 - FRAME_PAD_X, y: dy - DH / 2 - FRAME_PAD_TOP, w: DW + FRAME_PAD_X * 2, h: DH + FRAME_PAD_TOP + FRAME_PAD_BOT };
                        placedDiamonds.push(box);
                        compBottom = Math.max(compBottom, box.y + box.h);
                    }
                });
            }

            curY = compBottom + 130;
        });

        // Pack isolated entities below connected components.
        if (isolated.length) {
            const cols = Math.min(isolated.length, Math.max(2, Math.ceil(Math.sqrt(isolated.length * 1.6))));
            const colW = [];
            const rowH = [];
            isolated.forEach((n, i) => {
                const c = i % cols, r = Math.floor(i / cols);
                colW[c] = Math.max(colW[c] || 0, cellMeta[n].w);
                rowH[r] = Math.max(rowH[r] || 0, cellMeta[n].h);
            });
            isolated.forEach((n, i) => {
                const c = i % cols, r = Math.floor(i / cols);
                const x = 40 + colW.slice(0, c).reduce((a, v) => a + v + 80, 0) + cellMeta[n].leftPad;
                const y = curY + rowH.slice(0, r).reduce((a, v) => a + v + 70, 0) + cellMeta[n].topPad;
                pos[n] = { x: Math.round(x), y: Math.round(y) };
            });
        }

        return pos;
    }

    // ------------------------------------------------------------------
    // 4. ERD & TRANSFORMASI ORTHOGONAL ROUTER (avoids entity rect, attrs, & diamonds!)
    // ------------------------------------------------------------------
    function routeERDLike(tables, rels, boxes, diamonds, opts) {
        const EH = opts.EH, DW = opts.DW, DH = opts.DH, LH = opts.LH;
        const obstacles = [];
        const fullBoxes = Object.create(null);

        Object.values(tables).forEach(t => {
            const b = boxes[t.name];
            const extraH = t.cols.length ? 44 + (t.cols.length - 1) * LH + 14 : 0;
            const fullW = Math.max(b.w, b.fullW || b.w);
            const fb = { id: 'e:' + t.name, x: b.x, y: b.y, w: fullW, h: EH + extraH, rx: b.x, ry: b.y, rw: b.w, rh: EH };
            fullBoxes[t.name] = fb;
            obstacles.push({ id: 'er:' + t.name, x: b.x, y: b.y, w: b.w, h: EH });
            if (t.cols.length) {
                const attrTop = b.y + EH + 14;
                const attrW = Math.max(b.attrW || fullW, 20);
                obstacles.push({ id: 'ea:' + t.name, x: b.x, y: attrTop, w: attrW, h: (b.y + EH + extraH) - attrTop });
            }
        });
        diamonds.forEach(d => {
            obstacles.push({ id: 'd:' + d.key, x: d.x - DW / 2, y: d.y - DH / 2, w: DW, h: DH });
        });

        const reg = { h: [], v: [] };
        const labelBoxes = [];
        const results = new Array(rels.length);

        // Compute side anchor points so multiple links entering the same side of an entity never overlap.
        const sideBuckets = Object.create(null);
        const edgeMeta = rels.map((r, i) => {
            const d = diamonds[i];
            const addEnd = (tName, sideKey, isFirst) => {
                const R = fullBoxes[tName];
                const dcx = d.x, dcy = d.y;
                const rcx = R.rx + R.rw / 2, rcy = R.ry + R.rh / 2;
                let eSide, dSide;
                if (dcx + DW / 2 <= R.rx - 10) {
                    eSide = 'left'; dSide = 'right';
                } else if (dcx - DW / 2 >= R.rx + R.rw + 10) {
                    eSide = 'right'; dSide = 'left';
                } else if (dcy + DH / 2 <= R.ry - 10) {
                    eSide = 'top'; dSide = 'bottom';
                } else if (dcy - DH / 2 >= R.ry + R.h + 10) {
                    eSide = 'bottom'; dSide = 'top';
                } else if (Math.abs(dcx - rcx) >= Math.abs(dcy - rcy)) {
                    eSide = dcx < rcx ? 'left' : 'right';
                    dSide = dcx < rcx ? 'right' : 'left';
                } else {
                    eSide = dcy < rcy ? 'top' : 'bottom';
                    dSide = dcy < rcy ? 'bottom' : 'top';
                }
                const entry = { i, isFirst, tName, R, d, eSide, dSide, sortVal: (eSide === 'left' || eSide === 'right') ? dcy : dcx };
                const bk = tName + '|' + eSide;
                (sideBuckets[bk] ||= []).push(entry);
                return entry;
            };
            // Self-loop: connect top/bottom tip of diamond to right edge of entity (or top/bottom if dragged).
            if (r.a === r.b) {
                const R = fullBoxes[r.a];
                const a1 = { i, isFirst: true, tName: r.a, R, d, eSide: 'right', dSide: 'top', sortVal: d.y - 50 };
                const a2 = { i, isFirst: false, tName: r.b, R, d, eSide: 'right', dSide: 'bottom', sortVal: d.y + 50 };
                (sideBuckets[r.a + '|right'] ||= []).push(a1, a2);
                return { r, i, d, ends: [a1, a2], isSelf: true };
            }
            return { r, i, d, ends: [addEnd(r.a, 'a', true), addEnd(r.b, 'b', false)], isSelf: false };
        });

        // Overflow redistribution: left/right sides hold max 2 well-spaced anchors (52px apart on EH=80).
        // When a side exceeds 2 links, move overflow links to top (or opposite free horizontal side) so labels fit cleanly.
        const V_SIDE_CAP = 2;
        Object.keys(sideBuckets).forEach(bk => {
            const sep = bk.lastIndexOf('|');
            const tName = bk.slice(0, sep);
            const side = bk.slice(sep + 1);
            if (side !== 'left' && side !== 'right') return;
            const list = sideBuckets[bk];
            if (list.length <= V_SIDE_CAP) return;
            list.sort((a, b) => a.sortVal - b.sortVal || a.i - b.i);
            const opp = side === 'right' ? 'left' : 'right';
            const oppKey = tName + '|' + opp;
            const topKey = tName + '|top';
            const kept = [];
            const overflow = [];
            // Keep the two middle/closest-to-center links on the original side; send outermost upward/outward.
            const rcy = list[0].R.ry + list[0].R.rh / 2;
            const ranked = list.slice().sort((a, b) => Math.abs(a.d.y - rcy) - Math.abs(b.d.y - rcy) || a.i - b.i);
            const keepSet = new Set(ranked.slice(0, V_SIDE_CAP));
            list.forEach(e => (keepSet.has(e) ? kept : overflow).push(e));
            sideBuckets[bk] = kept;
            overflow.forEach(e => {
                if (e.d.y <= e.R.ry + e.R.rh * 0.65) {
                    e.eSide = 'top';
                    e.sortVal = e.d.x;
                    (sideBuckets[topKey] ||= []).push(e);
                } else if ((sideBuckets[oppKey]?.length || 0) < V_SIDE_CAP) {
                    e.eSide = opp;
                    e.sortVal = e.d.y;
                    (sideBuckets[oppKey] ||= []).push(e);
                } else {
                    e.eSide = 'top';
                    e.sortVal = e.d.x;
                    (sideBuckets[topKey] ||= []).push(e);
                }
            });
        });

        // Assign generously spaced anchor coordinates along each entity rectangle side.
        Object.values(sideBuckets).forEach(list => {
            if (!list.length) return;
            list.sort((a, b) => a.sortVal - b.sortVal || a.i - b.i);
            const m = list.length;
            list.forEach((e, idx) => {
                const R = e.R;
                if (e.eSide === 'left' || e.eSide === 'right') {
                    const padV = m === 1 ? 0 : 12;
                    const y = m === 1
                        ? (Math.abs(e.d.y - (R.ry + R.rh / 2)) < R.rh / 2 - 12 ? e.d.y : R.ry + R.rh / 2)
                        : R.ry + padV + (idx * (R.rh - padV * 2)) / (m - 1);
                    e.ex = e.eSide === 'left' ? R.rx : R.rx + R.rw;
                    e.ey = y;
                    e.edx = e.eSide === 'left' ? -1 : 1;
                    e.edy = 0;
                } else {
                    const padH = m === 1 ? 0 : Math.min(34, Math.max(18, (R.rw - (m - 1) * 56) / 2));
                    const x = m === 1 ? R.rx + R.rw / 2 : R.rx + padH + (idx * (R.rw - padH * 2)) / (m - 1);
                    e.ex = x;
                    e.ey = e.eSide === 'top' ? R.ry : R.ry + R.h; // bottom below attribute list!
                    e.edx = 0;
                    e.edy = e.eSide === 'top' ? -1 : 1;
                }
                // Diamond tip coordinates.
                if (e.dSide === 'left') { e.dx = e.d.x - DW / 2; e.dy = e.d.y; e.ddx = -1; e.ddy = 0; }
                else if (e.dSide === 'right') { e.dx = e.d.x + DW / 2; e.dy = e.d.y; e.ddx = 1; e.ddy = 0; }
                else if (e.dSide === 'top') { e.dx = e.d.x; e.dy = e.d.y - DH / 2; e.ddx = 0; e.ddy = -1; }
                else { e.dx = e.d.x; e.dy = e.d.y + DH / 2; e.ddx = 0; e.ddy = 1; }
            });
        });

        // Route shorter half-links first.
        const allHalves = edgeMeta.flatMap(em => em.ends.map(end => ({ em, end, card: end.isFirst ? em.r.s : em.r.e, dist: Math.hypot(end.ex - end.dx, end.ey - end.dy) })));
        allHalves.sort((a, b) => a.dist - b.dist || a.em.i - b.em.i);

        const halfResults = edgeMeta.map(() => []);
        allHalves.forEach(({ em, end, card }) => {
            const dStub = Math.min(DIAM_STUB, Math.max(8, Math.hypot(end.ex - end.dx, end.ey - end.dy) * 0.25));
            const eStub = Math.min(ERD_STUB, Math.max(12, Math.hypot(end.ex - end.dx, end.ey - end.dy) * 0.48));
            const sx = end.dx + end.ddx * dStub;
            const sy = end.dy + end.ddy * dStub;
            const tx = end.ex + end.edx * eStub;
            const ty = end.ey + end.edy * eStub;

            // Avoid colliding with other entities, attributes, AND diamonds.
            const pts = routeOrthogonal([end.dx, end.dy], sx, sy, tx, ty, [end.ex, end.ey], obstacles, reg, em.i + ':' + (end.isFirst ? 'a' : 'b'), null, { pad: 6, laneGap: LANE_GAP });
            registerPolyline(pts, reg, em.i);
            halfResults[em.i].push({ pts, end, card });
        });

        // Place labels AFTER all half-links are routed so every label checks clearance against ALL lines, boxes, diamonds, attrs, dashed frames, and other labels.
        const allSegs = collectSegments(halfResults.flatMap(arr => arr.map(h => h.pts)));
        const frameSegs = opts.mode === 'transformasi'
            ? frameBorderSegments(computeTransformasiFrames(tables, rels, fullBoxes, diamonds, DW, DH))
            : null;
        const routedOrder = allHalves.map(({ em, end, card }) => ({
            em,
            entry: halfResults[em.i].find(h => h.end === end),
            card
        }));
        routedOrder.forEach(({ entry, card }) => {
            const end = entry.end;
            const text = isMany(card) ? 'M' : '1';
            const w = LABEL_W, h = LABEL_H;
            const candidates = [];
            if (end.edx !== 0) {
                // Edge-based symmetric offsets: identical for "1" and "M", left and right.
                // gapX = distance from entity border to near edge of text box (>= 12px, strictly > 8px).
                // gapY = distance from line to near edge of text box (>= 9px, strictly > 6px).
                const xGaps = [12, 22, 34, 48, 64];
                const yGaps = [9, 21, 33, 45];
                yGaps.forEach(gy => {
                    xGaps.forEach(gx => {
                        const x = end.ex + end.edx * (gx + w / 2);
                        candidates.push({ x, y: end.ey - gy, w, h, text });       // above line: bottom edge at end.ey - gy
                        candidates.push({ x, y: end.ey + gy + h, w, h, text });   // below line: top edge at end.ey + gy
                    });
                });
            } else {
                // Edge-based symmetric offsets: identical for "1" and "M", top and bottom.
                // gapY = distance from entity/attr border to near edge of text box (>= 12px, strictly > 8px).
                // gapX = distance from line to near edge of text box (>= 9px, strictly > 6px).
                const yGaps = [12, 24, 38, 52];
                const xGaps = [9, 21, 33, 45];
                xGaps.forEach(gx => {
                    yGaps.forEach(gy => {
                        const y = end.edy < 0 ? end.ey - gy : end.ey + gy + h;
                        candidates.push({ x: end.ex + gx + w / 2, y, w, h, text }); // right of line
                        candidates.push({ x: end.ex - gx - w / 2, y, w, h, text }); // left of line
                    });
                });
            }
            entry.label = placeLabel(candidates, labelBoxes, obstacles, allSegs, { obs: 9, seg: 7, lbl: 9, frame: 9 }, frameSegs);
        });

        const flatRoutes = [];
        halfResults.forEach((arr, i) => {
            arr.forEach(h => flatRoutes.push({ i, pts: h.pts, label: h.label }));
        });
        flatRoutes.forEach((rt, idx) => {
            rt.d = addHops(rt.pts, flatRoutes, idx);
        });

        halfResults.forEach((arr, i) => {
            results[i] = arr.map(h => {
                const match = flatRoutes.find(f => f.pts === h.pts);
                return { pts: h.pts, d: match ? match.d : addHops(h.pts, [], -1), label: h.label };
            });
        });

        return results;
    }

    return {
        FRAME_PAD,
        isMany,
        isFkCol,
        relationChild,
        relationOwner,
        assignRelationKeys,
        measureEntityBox,
        frameRectOf,
        computeTransformasiFrames,
        layoutLRS,
        routeLRS,
        layoutERDLike,
        routeERDLike,
        rectsOverlap,
        segmentHitsBox,
        intervalOverlap
    };
})();
</script>
