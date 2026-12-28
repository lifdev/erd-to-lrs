<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="@yield('description', 'Buat diagram ERD, transformasi ERD ke LRS, dan skema LRS dari satu teks skema di browser.')">
    <title>@yield('title', 'erd2lrs')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        (function() {
            try {
                var saved = localStorage.getItem('erd2lrs-theme');
                document.documentElement.setAttribute('data-theme', saved === 'dark' ? 'dark' : 'light');
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
    @verbatim
    <style>
        :root {
            --surface: #ffffff;
            --surface-subtle: #f1f5f9;
            --surface-inset: #f8fafc;
            --canvas-bg: #eef2f6;
            --canvas-dot: #c3cddb;
            --ink: #0f172a;
            --ink-secondary: #334155;
            --ink-muted: #475569;
            --border-subtle: #e2e8f0;
            --border: #cbd5e1;
            --border-control: #6e7e94;
            --accent: #1d4ed8;
            --accent-hover: #1e40af;
            --accent-solid: #1d4ed8;
            --accent-solid-hover: #1e40af;
            --accent-soft: #dbeafe;
            --accent-ink: #1e3a8a;
            --on-accent: #ffffff;
            --box-stroke: #64748b;
            --danger: #b91c1c;
            --danger-soft: #fef2f2;
            --danger-border: #fca5a5;
            --shadow-overlay: 0 12px 28px rgba(15, 23, 42, 0.14), 0 2px 6px rgba(15, 23, 42, 0.08);
            --shadow-float: 0 2px 8px rgba(15, 23, 42, 0.08);
            --radius-xs: 4px;
            --radius-sm: 6px;
            --radius-md: 8px;
            --header-h: 56px;
            color-scheme: light;
        }

        :root[data-theme="dark"] {
            --surface: #111827;
            --surface-subtle: #1e293b;
            --surface-inset: #0b1120;
            --canvas-bg: #0d1421;
            --canvas-dot: #273449;
            --ink: #f1f5f9;
            --ink-secondary: #cbd5e1;
            --ink-muted: #94a3b8;
            --border-subtle: #1e293b;
            --border: #334155;
            --border-control: #64748b;
            --accent: #60a5fa;
            --accent-hover: #93c5fd;
            --accent-solid: #2563eb;
            --accent-solid-hover: #1d4ed8;
            --accent-soft: #172554;
            --accent-ink: #bfdbfe;
            --on-accent: #ffffff;
            --box-stroke: #94a3b8;
            --danger: #fca5a5;
            --danger-soft: #2a1215;
            --danger-border: #7f1d1d;
            --shadow-overlay: 0 14px 32px rgba(2, 6, 23, 0.55), 0 2px 6px rgba(2, 6, 23, 0.35);
            --shadow-float: 0 2px 10px rgba(2, 6, 23, 0.45);
            color-scheme: dark;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        [hidden] {
            display: none !important;
        }

        html,
        body {
            height: 100%;
            margin: 0;
        }

        body {
            display: flex;
            flex-direction: column;
            min-height: 100dvh;
            padding-top: env(safe-area-inset-top, 0);
            padding-bottom: env(safe-area-inset-bottom, 0);
            background: var(--surface);
            color: var(--ink);
            font: 14px/1.55 "IBM Plex Sans", system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        body.page-home {
            height: auto;
            min-height: 100dvh;
        }

        a[href],
        button,
        summary,
        select,
        label[for],
        label:has(> input[type="checkbox"]),
        label:has(> input[type="radio"]),
        label:has(> input[type="file"]),
        input[type="checkbox"],
        input[type="radio"],
        [role="button"],
        [role="tab"] {
            cursor: pointer;
        }

        button:disabled,
        select:disabled,
        textarea:disabled,
        input:disabled,
        [aria-disabled="true"] {
            cursor: not-allowed;
            opacity: 0.55;
        }

        :focus-visible,
        .btn:focus-within {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: no-preference) {

            button,
            .btn,
            select,
            textarea,
            nav a,
            .menu summary,
            .stage-card,
            .footer-links a {
                transition: background-color 120ms ease, border-color 120ms ease, color 120ms ease;
            }
        }

        .skip-link {
            position: absolute;
            top: -100px;
            left: 12px;
            z-index: 100;
            padding: 10px 14px;
            background: var(--accent-solid);
            color: var(--on-accent);
            border-radius: var(--radius-sm);
            font-weight: 600;
            text-decoration: none;
        }

        .skip-link:focus {
            top: 12px;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .site-header {
            flex: none;
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: var(--header-h);
            padding: 8px 16px;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            position: relative;
            z-index: 30;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 36px;
            padding: 0 4px;
            color: var(--ink);
            text-decoration: none;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: -0.015em;
            white-space: nowrap;
        }

        .brand-mark {
            width: 22px;
            height: 22px;
            flex: none;
            color: var(--accent);
        }

        .header-divider {
            width: 1px;
            height: 20px;
            background: var(--border);
            flex: none;
        }

        .site-nav {
            display: flex;
            align-items: center;
            gap: 4px;
            min-width: 0;
        }

        .site-nav a {
            display: inline-flex;
            align-items: center;
            min-height: 36px;
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            color: var(--ink-muted);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            white-space: nowrap;
        }

        .site-nav a:hover {
            color: var(--ink);
            background: var(--surface-subtle);
        }

        .site-nav a.on {
            color: var(--accent-ink);
            background: var(--accent-soft);
            font-weight: 600;
        }

        .header-spacer {
            flex: 1;
        }

        .header-controls {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: none;
        }

        .icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-width: 36px;
            min-height: 36px;
            padding: 6px 10px;
            border: 1px solid var(--border-control);
            border-radius: var(--radius-sm);
            background: var(--surface);
            color: var(--ink);
            font: inherit;
            font-size: 13px;
            font-weight: 500;
            white-space: nowrap;
        }

        .icon-btn:hover {
            background: var(--surface-subtle);
            border-color: var(--ink);
        }

        .icon-btn:active {
            background: var(--border-subtle);
        }

        .icon-btn svg {
            width: 16px;
            height: 16px;
            flex: none;
        }

        .theme-icon-dark {
            display: none;
        }

        :root[data-theme="dark"] .theme-icon-light {
            display: none;
        }

        :root[data-theme="dark"] .theme-icon-dark {
            display: block;
        }

        .menu {
            position: relative;
        }

        .menu summary {
            list-style: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 36px;
            padding: 6px 12px;
            border: 1px solid var(--border-control);
            border-radius: var(--radius-sm);
            background: var(--surface);
            color: var(--ink);
            font-size: 13px;
            font-weight: 500;
            user-select: none;
        }

        .menu summary::-webkit-details-marker {
            display: none;
        }

        .menu summary:hover,
        .menu[open] summary {
            background: var(--surface-subtle);
            border-color: var(--ink);
        }

        .menu summary svg {
            width: 14px;
            height: 14px;
            display: block;
            flex: none;
            color: var(--ink-muted);
        }

        .menu summary .menu-icon {
            width: 15px;
            height: 15px;
            color: var(--ink-secondary);
        }

        .menu[open] summary svg:last-child {
            transform: rotate(180deg);
        }

        .menu-panel svg {
            width: 15px;
            height: 15px;
            display: block;
            flex: none;
            color: var(--ink-muted);
        }

        .menu-panel button:hover svg,
        .menu-panel .btn:hover svg,
        .menu-panel a:hover svg {
            color: var(--ink);
        }

        .menu-panel {
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            left: auto;
            z-index: 40;
            min-width: 224px;
            max-width: calc(100vw - 24px);
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding: 6px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-overlay);
        }

        .menu-panel button,
        .menu-panel .btn,
        .menu-panel a {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 10px;
            width: 100%;
            min-height: 36px;
            padding: 8px 12px;
            border: 0;
            border-radius: var(--radius-sm);
            background: transparent;
            color: var(--ink);
            text-align: left;
            text-decoration: none;
            white-space: nowrap;
            font: inherit;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.2;
        }

        .menu-panel button:hover,
        .menu-panel .btn:hover,
        .menu-panel a:hover {
            background: var(--surface-subtle);
            border-color: transparent;
        }

        .menu-panel button:active,
        .menu-panel .btn:active,
        .menu-panel a:active {
            background: var(--border-subtle);
        }

        .menu-panel #exp {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .menu-panel .menu-sep {
            height: 1px;
            margin: 4px 6px;
            background: var(--border-subtle);
        }

        .menu-panel label.btn {
            position: relative;
        }

        #file {
            position: absolute;
            opacity: 0;
            width: 1px;
            height: 1px;
            pointer-events: none;
        }

        textarea,
        select,
        button,
        .btn {
            font-family: inherit;
            font-size: 13px;
            background: var(--surface);
            color: var(--ink);
            border: 1px solid var(--border-control);
            border-radius: var(--radius-sm);
            padding: 8px 12px;
        }

        button,
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-weight: 500;
            line-height: 1.2;
            text-decoration: none;
        }

        button:hover:not(:disabled),
        .btn:hover:not(:disabled),
        select:hover:not(:disabled) {
            border-color: var(--ink);
            background: var(--surface-subtle);
        }

        button:active:not(:disabled),
        .btn:active:not(:disabled) {
            background: var(--border-subtle);
        }

        .primary {
            background: var(--accent-solid);
            border-color: var(--accent-solid);
            color: var(--on-accent);
            font-weight: 600;
        }

        .primary:hover:not(:disabled) {
            background: var(--accent-solid-hover);
            border-color: var(--accent-solid-hover);
            color: var(--on-accent);
        }

        .primary:active:not(:disabled) {
            background: var(--accent-solid-hover);
        }

        code {
            font-family: "IBM Plex Mono", Consolas, monospace;
            font-size: 0.92em;
            padding: 1px 5px;
            border-radius: var(--radius-xs);
            background: var(--surface-subtle);
            color: var(--ink);
        }

        .status-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 8px 16px;
            background: var(--accent-soft);
            border-bottom: 1px solid var(--border);
            color: var(--accent-ink);
            font-size: 13px;
            font-weight: 500;
        }

        .status-bar:empty {
            display: none;
        }

        .status-bar.is-error {
            background: var(--danger-soft);
            border-color: var(--danger-border);
            color: var(--danger);
        }

        .err-box {
            padding: 8px 10px;
            border: 1px solid var(--danger-border);
            border-radius: var(--radius-sm);
            background: var(--danger-soft);
            color: var(--danger);
            font-size: 12.5px;
            font-weight: 500;
            line-height: 1.4;
        }

        .err-box:empty {
            display: none;
        }

        .workspace {
            flex: 1;
            min-height: 0;
            display: flex;
            position: relative;
        }

        .sidebar {
            width: 340px;
            flex: none;
            display: flex;
            flex-direction: column;
            min-height: 0;
            background: var(--surface);
            border-right: 1px solid var(--border);
            overflow-y: auto;
        }

        .panel-section {
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            gap: 10px;
            padding: 16px;
            border-bottom: 1px solid var(--border-subtle);
        }

        .panel-section.grow {
            flex: 1 0 auto;
            min-height: 280px;
        }

        .panel-section:last-child {
            border-bottom: 0;
        }

        .panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .panel-head h1,
        .panel-head h2,
        .panel-section h2 {
            margin: 0;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--ink);
            letter-spacing: 0.01em;
        }

        .panel-meta {
            font-size: 12px;
            color: var(--ink-muted);
            font-family: "IBM Plex Mono", Consolas, monospace;
        }

        .schema-editor {
            flex: 1;
            width: 100%;
            min-height: 210px;
            padding: 12px;
            background: var(--surface-inset);
            color: var(--ink);
            border: 1px solid var(--border-control);
            border-radius: var(--radius-sm);
            font: 12.5px/1.65 "IBM Plex Mono", Consolas, monospace;
            white-space: pre;
            tab-size: 2;
            resize: none;
        }

        .schema-editor::placeholder {
            color: var(--ink-muted);
        }

        .note {
            margin: 0;
            font-size: 12.5px;
            line-height: 1.5;
            color: var(--ink-muted);
        }

        .syntax-details {
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            background: var(--surface-inset);
        }

        .syntax-details summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            list-style: none;
            padding: 8px 10px;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--ink-secondary);
        }

        .syntax-details summary::-webkit-details-marker {
            display: none;
        }

        .syntax-details summary::after {
            content: "+";
            font-family: "IBM Plex Mono", Consolas, monospace;
            color: var(--ink-muted);
        }

        .syntax-details[open] summary::after {
            content: "−";
        }

        .syntax-details[open] summary {
            border-bottom: 1px solid var(--border-subtle);
        }

        .syntax-body {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 6px 10px;
            padding: 10px;
            font-size: 12px;
            color: var(--ink-secondary);
        }

        .syntax-body dt {
            font-weight: 600;
            color: var(--ink);
        }

        .syntax-body dd {
            margin: 0;
        }

        .syntax-body code {
            font-size: 11.5px;
            background: var(--surface);
            border: 1px solid var(--border-subtle);
        }

        .row {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
            gap: 8px;
        }

        .field-label {
            display: block;
            margin-bottom: 4px;
            font-size: 12px;
            font-weight: 500;
            color: var(--ink-secondary);
        }

        .row select {
            width: 100%;
            min-width: 0;
        }

        .stage {
            flex: 1;
            min-width: 0;
            min-height: 0;
            position: relative;
            overflow: hidden;
            background-color: var(--canvas-bg);
            background-image: radial-gradient(var(--canvas-dot) 1.1px, transparent 1.1px);
            background-size: 20px 20px;
            user-select: none;
            -webkit-user-select: none;
        }

        .stage svg {
            display: block;
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            touch-action: none;
            user-select: none;
            -webkit-user-select: none;
            cursor: grab;
            font: 16px Arial, Helvetica, sans-serif;
        }

        .stage svg:active {
            cursor: grabbing;
        }

        .stage svg line,
        .stage svg path,
        .stage svg rect,
        .stage svg circle {
            stroke: var(--ink);
            stroke-width: 1.5;
            fill: none;
        }

        .stage svg rect,
        .stage svg circle {
            fill: var(--surface);
        }

        .stage svg text {
            fill: var(--ink);
        }

        .stage svg .d {
            fill: var(--surface);
        }

        .stage svg .box {
            fill: none;
            stroke: var(--box-stroke);
            stroke-width: 1.75;
            stroke-dasharray: 8 6;
            pointer-events: none;
        }

        .stage svg .t {
            cursor: move;
        }

        .stage svg .key-label {
            fill: var(--ink);
            font-weight: 700;
        }

        .empty-state {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 24px;
            text-align: center;
            pointer-events: none;
        }

        .empty-card {
            max-width: 380px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            padding: 24px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-float);
            pointer-events: auto;
        }

        .empty-card h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            color: var(--ink);
        }

        .empty-card p {
            margin: 0;
            font-size: 13px;
            color: var(--ink-muted);
            line-height: 1.5;
        }

        .tools {
            position: absolute;
            right: 16px;
            bottom: 16px;
            display: flex;
            align-items: center;
            gap: 4px;
            padding: 4px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-float);
            max-width: calc(100% - 32px);
        }

        .tools button {
            min-width: 36px;
            min-height: 36px;
            padding: 6px 10px;
            border: 1px solid transparent;
            border-radius: var(--radius-sm);
            background: transparent;
            font-size: 12.5px;
            font-weight: 500;
            white-space: nowrap;
        }

        .tools button:hover:not(:disabled) {
            background: var(--surface-subtle);
            border-color: var(--border);
        }

        .tools .zoom-readout {
            min-width: 48px;
            text-align: center;
            font-family: "IBM Plex Mono", Consolas, monospace;
            font-size: 12px;
            color: var(--ink-secondary);
            user-select: none;
        }

        .tools .tool-sep {
            width: 1px;
            height: 20px;
            margin: 0 2px;
            background: var(--border);
            flex: none;
        }

        .tools label.tool-check {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 36px;
            padding: 0 10px;
            border-radius: var(--radius-sm);
            font-size: 12.5px;
            font-weight: 500;
            color: var(--ink-secondary);
            white-space: nowrap;
        }

        .tools label.tool-check:hover {
            background: var(--surface-subtle);
        }

        .tools label.tool-check input {
            width: 15px;
            height: 15px;
            margin: 0;
            accent-color: var(--accent-solid);
        }

        .mobile-switch {
            display: none;
            flex: none;
            padding: 6px 12px;
            gap: 6px;
            background: var(--surface-subtle);
            border-bottom: 1px solid var(--border);
        }

        .mobile-switch button {
            flex: 1;
            min-height: 44px;
            border: 1px solid transparent;
            background: transparent;
            color: var(--ink-muted);
            font-weight: 600;
        }

        .mobile-switch button[aria-pressed="true"] {
            background: var(--surface);
            color: var(--accent-ink);
            border-color: var(--border-control);
        }

        .home-main {
            flex: 1;
            background: var(--surface);
        }

        .home-hero {
            border-bottom: 1px solid var(--border);
            background: var(--surface-inset);
        }

        .home-container {
            max-width: 1080px;
            margin: 0 auto;
            padding: 0 24px;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
            gap: 48px;
            align-items: center;
            padding-block: 64px;
        }

        .hero-copy h1 {
            margin: 0 0 16px;
            font-size: clamp(30px, 4.2vw, 44px);
            font-weight: 700;
            line-height: 1.14;
            letter-spacing: -0.025em;
            color: var(--ink);
        }

        .hero-copy p {
            margin: 0 0 28px;
            max-width: 52ch;
            font-size: 16px;
            line-height: 1.6;
            color: var(--ink-secondary);
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .hero-actions .btn {
            min-height: 44px;
            padding: 10px 20px;
            font-size: 14px;
        }

        .preview-frame {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            overflow: hidden;
            box-shadow: var(--shadow-float);
        }

        .preview-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            background: var(--surface-subtle);
            border-bottom: 1px solid var(--border);
            font-size: 12px;
            font-weight: 600;
            color: var(--ink-secondary);
        }

        .preview-code {
            margin: 0;
            padding: 16px;
            background: var(--surface-inset);
            border-bottom: 1px solid var(--border);
            font: 12.5px/1.65 "IBM Plex Mono", Consolas, monospace;
            color: var(--ink);
            overflow-x: auto;
        }

        .preview-code .kw {
            color: var(--accent);
            font-weight: 500;
        }

        .preview-code .meta {
            color: var(--ink-muted);
        }

        .preview-diagram {
            padding: 16px;
            background-color: var(--canvas-bg);
            background-image: radial-gradient(var(--canvas-dot) 1px, transparent 1px);
            background-size: 16px 16px;
        }

        .preview-diagram svg {
            display: block;
            width: 100%;
            height: auto;
        }

        .home-section {
            padding: 56px 0;
            border-bottom: 1px solid var(--border-subtle);
        }

        .section-head {
            max-width: 60ch;
            margin-bottom: 28px;
        }

        .section-head h2 {
            margin: 0 0 8px;
            font-size: clamp(22px, 2.6vw, 26px);
            font-weight: 700;
            letter-spacing: -0.015em;
            color: var(--ink);
        }

        .section-head p {
            margin: 0;
            font-size: 15px;
            color: var(--ink-secondary);
        }

        .stages-list {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .stage-card {
            display: flex;
            flex-direction: column;
            gap: 14px;
            padding: 20px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            color: inherit;
            text-decoration: none;
        }

        .stage-card:hover {
            border-color: var(--accent);
            background: var(--surface-inset);
        }

        .stage-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .stage-num {
            font-family: "IBM Plex Mono", Consolas, monospace;
            font-size: 12px;
            font-weight: 500;
            color: var(--accent);
        }

        .stage-route {
            font-family: "IBM Plex Mono", Consolas, monospace;
            font-size: 12px;
            color: var(--ink-muted);
        }

        .stage-thumb {
            width: 100%;
            height: 88px;
            display: block;
            padding: 8px;
            background-color: var(--canvas-bg);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-sm);
        }

        .stage-card h3 {
            margin: 0;
            font-size: 17px;
            font-weight: 600;
            color: var(--ink);
        }

        .stage-card p {
            margin: 0;
            font-size: 14px;
            line-height: 1.55;
            color: var(--ink-secondary);
        }

        .stage-cta {
            margin-top: auto;
            padding-top: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--accent);
        }

        .spec-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
            gap: 40px;
            align-items: start;
        }

        .spec-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        .spec-table th,
        .spec-table td {
            padding: 12px 10px;
            text-align: left;
            border-bottom: 1px solid var(--border-subtle);
            vertical-align: top;
        }

        .spec-table th {
            font-size: 12px;
            font-weight: 600;
            color: var(--ink-muted);
            border-bottom: 1px solid var(--border);
        }

        .spec-table td:first-child {
            white-space: nowrap;
            font-weight: 500;
            color: var(--ink);
        }

        .spec-aside h3 {
            margin: 0 0 10px;
            font-size: 16px;
            font-weight: 600;
            color: var(--ink);
        }

        .spec-list {
            margin: 0;
            padding: 0;
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .spec-list li {
            padding-top: 10px;
            border-top: 1px solid var(--border-subtle);
            font-size: 14px;
            color: var(--ink-secondary);
            line-height: 1.5;
        }

        .spec-list li:first-child {
            padding-top: 0;
            border-top: 0;
        }

        .spec-list strong {
            color: var(--ink);
            font-weight: 600;
        }

        .site-footer {
            background: var(--surface-inset);
            padding: 24px 0;
        }

        .footer-inner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px 24px;
            font-size: 13px;
            color: var(--ink-muted);
        }

        .footer-brand {
            display: inline-flex;
            align-items: baseline;
            gap: 6px;
            font-weight: 600;
            color: var(--ink-secondary);
        }

        .footer-credit {
            font-size: 11px;
            font-weight: 400;
            color: var(--ink-muted);
        }

        .footer-links {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
        }

        .footer-links a {
            color: var(--ink-secondary);
            text-decoration: none;
            font-weight: 500;
        }

        .footer-links a:hover {
            color: var(--accent);
        }

        @media (max-width: 1024px) {
            .sidebar {
                width: 290px;
            }

            .hero-grid {
                grid-template-columns: 1fr;
                gap: 32px;
                padding-block: 48px;
            }

            .stages-list {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .spec-grid {
                grid-template-columns: 1fr;
                gap: 32px;
            }
        }

        @media (max-width: 700px) {
            .site-header {
                flex-wrap: wrap;
                gap: 8px;
                padding: 8px 12px;
            }

            .header-divider {
                display: none;
            }

            .site-nav {
                order: 3;
                width: 100%;
                overflow-x: auto;
                padding-top: 6px;
                border-top: 1px solid var(--border-subtle);
            }

            .site-nav a {
                flex: 1 0 auto;
                justify-content: center;
                min-height: 44px;
                padding: 8px 12px;
            }

            .brand,
            .icon-btn,
            .menu summary {
                min-height: 44px;
            }

            .header-controls {
                margin-left: auto;
            }

            .header-spacer {
                display: none;
            }

            .theme-label {
                display: none;
            }

            .menu-panel button,
            .menu-panel .btn,
            .menu-panel a {
                min-height: 44px;
            }

            .mobile-switch {
                display: flex;
            }

            .workspace {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                flex: 1;
                border-right: 0;
            }

            .workspace[data-pane="canvas"] .sidebar {
                display: none;
            }

            .workspace[data-pane="editor"] .stage {
                display: none;
            }

            .stage {
                flex: 1;
                min-height: 360px;
            }

            .tools {
                left: 10px;
                right: 10px;
                bottom: 10px;
                max-width: none;
                flex-wrap: wrap;
                justify-content: center;
            }

            .tools button,
            .tools label.tool-check {
                min-height: 44px;
                min-width: 44px;
            }

            .schema-editor {
                min-height: 220px;
            }

            .panel-section button,
            .panel-section select {
                min-height: 44px;
            }

            .home-container {
                padding: 0 16px;
            }

            .hero-grid {
                padding-block: 48px;
            }

            .home-section {
                padding: 40px 0;
            }

            .stages-list {
                grid-template-columns: 1fr;
            }

            .spec-table th,
            .spec-table td {
                padding: 10px 6px;
            }
        }

        @media print {

            .site-header,
            .sidebar,
            .mobile-switch,
            .tools,
            .status-bar,
            .empty-state {
                display: none !important;
            }

            .stage {
                background: #fff !important;
            }
        }
    </style>
    @endverbatim
</head>

<body class="@yield('body_class', '')">
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>
    <header class="site-header">
        <a class="brand" href="/">
            <svg class="brand-mark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" aria-hidden="true">
                <rect x="2" y="3" width="8" height="7" rx="1" />
                <rect x="14" y="14" width="8" height="7" rx="1" />
                <path d="M10 6.5h7v7.5" />
            </svg>
            <span>ERD2LRS</span>
        </a>
        <span class="header-divider" aria-hidden="true"></span>
        <nav class="site-nav" aria-label="Navigasi utama">
            <a href="/erd" class="{{ request()->is('erd') ? 'on' : '' }}" @if(request()->is('erd')) aria-current="page" @endif>ERD</a>
            <a href="/transformasi" class="{{ request()->is('transformasi') ? 'on' : '' }}" @if(request()->is('transformasi')) aria-current="page" @endif>Transformasi</a>
            <a href="/lrs" class="{{ request()->is('lrs') ? 'on' : '' }}" @if(request()->is('lrs')) aria-current="page" @endif>LRS</a>
        </nav>
        <div class="header-spacer"></div>
        <div class="header-controls">
            @hasSection('actions')
            <details class="menu">
                <summary>
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" aria-hidden="true">
                        <path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z" />
                        <path d="M14 3v5h5" />
                    </svg>
                    <span>File</span>
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M4 6l4 4 4-4" />
                    </svg>
                </summary>
                <div class="menu-panel">
                    @yield('actions')
                </div>
            </details>
            @endif
            <button type="button" id="theme-toggle" class="icon-btn" aria-label="Ganti tema terang atau gelap">
                <svg class="theme-icon-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" />
                </svg>
                <svg class="theme-icon-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
                </svg>
                <span class="theme-label">Tema</span>
            </button>
        </div>
    </header>
    @yield('content')
    @yield('script')
    <script>
        (function() {
            const root = document.documentElement;
            const toggle = document.getElementById('theme-toggle');
            const label = toggle && toggle.querySelector('.theme-label');

            function currentTheme() {
                return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            }

            function syncThemeUi() {
                if (!toggle) return;
                const mode = currentTheme();
                const nextLabel = mode === 'dark' ? 'Terang' : 'Gelap';
                toggle.setAttribute('aria-label', 'Ganti ke tema ' + nextLabel.toLowerCase());
                toggle.setAttribute('aria-pressed', mode === 'dark' ? 'true' : 'false');
                if (label) label.textContent = nextLabel;
            }

            if (toggle) {
                toggle.addEventListener('click', function() {
                    const next = currentTheme() === 'dark' ? 'light' : 'dark';
                    root.setAttribute('data-theme', next);
                    try {
                        localStorage.setItem('erd2lrs-theme', next);
                    } catch (e) {}
                    syncThemeUi();
                });
                syncThemeUi();
            }

            const menu = document.querySelector('.menu');
            if (menu) {
                document.addEventListener('click', function(e) {
                    if (!menu.contains(e.target) || e.target.closest('button, a')) menu.open = false;
                });
                document.addEventListener('change', function(e) {
                    if (e.target.type === 'file') menu.open = false;
                });
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && menu.open) {
                        menu.open = false;
                        const summary = menu.querySelector('summary');
                        if (summary) summary.focus();
                    }
                });
            }

            const workspace = document.querySelector('.workspace');
            const switchBar = document.querySelector('.mobile-switch');
            if (workspace && switchBar) {
                const buttons = switchBar.querySelectorAll('button[data-pane]');
                buttons.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const pane = btn.getAttribute('data-pane');
                        workspace.setAttribute('data-pane', pane);
                        buttons.forEach(function(b) {
                            b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
                        });
                        if (pane === 'canvas') {
                            window.dispatchEvent(new Event('erd2lrs:canvas-visible'));
                        }
                    });
                });
            }
        })();
    </script>
</body>

</html>