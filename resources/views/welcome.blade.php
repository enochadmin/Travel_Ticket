<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'EEC Travel') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/eec-logo.png') }}">

    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --primary: #0ea5e9;
            --accent: #facc15;
            --eec-cyan: #22c1d6;
            --eec-teal: #084c57;

            --bg-page: #060b10;
            --bg-surface: #0b131b;
            --bg-card: #101a24;
            --bg-card-hover: #14212e;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --text-soft: #cbd5e1;
            --border-subtle: rgba(148, 163, 184, 0.16);
            --border-strong: rgba(34, 193, 214, 0.35);

            --stage-bg: radial-gradient(circle at 50% 45%, rgba(34, 193, 214, 0.22) 0%, #05161f 58%, #020b10 100%);
            --stage-border: rgba(34, 193, 214, 0.28);
            --stage-grid-opacity: 0.14;
            --stage-shadow: 0 32px 72px rgba(0, 0, 0, 0.6), inset 0 1px 0 rgba(34, 193, 214, 0.14);

            --eec-word-stop-1: #f0fdff;
            --eec-word-stop-2: #a5f3fc;
            --eec-word-stop-3: #22c1d6;
        }

        body {
            font-family: 'Instrument Sans', sans-serif;
            background: var(--bg-page);
            color: var(--text-main);
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        body.light-mode {
            --bg-page: #f4fbfb;
            --bg-surface: #edf8f9;
            --bg-card: #ffffff;
            --bg-card-hover: #f8feff;
            --text-main: #08333b;
            --text-muted: #476268;
            --text-soft: #1e4249;
            --border-subtle: rgba(8, 76, 87, 0.14);
            --border-strong: rgba(0, 168, 198, 0.4);

            --stage-bg: linear-gradient(135deg, #f4fbfb 0%, #edf8f9 55%, rgba(211, 238, 240, 0.85) 100%);
            --stage-border: rgba(13, 151, 161, 0.26);
            --stage-grid-opacity: 0.2;
            --stage-shadow: 0 24px 60px rgba(8, 76, 87, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.9);

            --eec-word-stop-1: #0b6270;
            --eec-word-stop-2: #084c57;
            --eec-word-stop-3: #053841;
        }

        /* ============ Hero & Navigation ============ */
        .hero-bg {
            position: relative;
            background:
                radial-gradient(ellipse 80% 55% at 50% 35%, rgba(0, 168, 198, 0.14), transparent 65%),
                linear-gradient(180deg, #030a0f 0%, #06131c 65%, var(--bg-page) 100%);
        }

        .light-mode .hero-bg {
            background:
                radial-gradient(ellipse 80% 60% at 75% 40%, rgba(34, 193, 214, 0.16), transparent 65%),
                linear-gradient(180deg, rgba(244, 251, 251, 0.82) 0%, rgba(237, 248, 249, 0.92) 70%, var(--bg-page) 100%),
                url('{{ asset('images/landing-bg.jpg') }}');
            background-size: cover;
            background-position: center;
        }

        .nav-blur {
            backdrop-filter: blur(14px);
            background: rgba(6, 11, 16, 0.78);
            border-bottom: 1px solid var(--border-subtle);
        }

        .light-mode .nav-blur {
            background: rgba(244, 251, 251, 0.85);
        }

        .surface-band {
            background: var(--bg-surface);
            border-top: 1px solid var(--border-subtle);
            border-bottom: 1px solid var(--border-subtle);
        }

        .surface-card {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.28s ease, background-color 0.28s ease, box-shadow 0.28s ease;
        }

        .surface-card:hover {
            transform: translateY(-6px);
            background: var(--bg-card-hover);
            border-color: var(--border-strong);
            box-shadow: 0 20px 40px rgba(0, 168, 198, 0.08);
        }

        .text-muted-theme { color: var(--text-muted); }
        .text-soft-theme { color: var(--text-soft); }

        .btn-secondary {
            border: 1px solid var(--border-subtle);
            color: var(--text-main);
            background: rgba(255, 255, 255, 0.03);
            transition: border-color 0.2s ease, background-color 0.2s ease, transform 0.2s ease;
        }

        .btn-secondary:hover {
            border-color: var(--border-strong);
            background: rgba(34, 193, 214, 0.08);
            transform: translateY(-1px);
        }

        .light-mode .btn-secondary {
            background: rgba(255, 255, 255, 0.7);
        }

        /* ============ Scroll Reveal ============ */
        .fade-in {
            opacity: 0;
            transform: translateY(18px);
            transition: opacity 0.7s cubic-bezier(0.22, 1, 0.36, 1), transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .fade-in.show {
            opacity: 1;
            transform: translateY(0);
        }

        /* ============ Theme Toggle (Integrated into 3D Stage) ============ */
        .stage-theme-pill {
            position: absolute;
            top: 16px;
            right: 16px;
            z-index: 20;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 9999px;
            border: 1px solid rgba(34, 193, 214, 0.32);
            background: rgba(5, 22, 31, 0.72);
            color: #cffafe;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            backdrop-filter: blur(10px);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .stage-theme-pill:hover {
            border-color: #22c1d6;
            transform: translateY(-1px);
        }

        .light-mode .stage-theme-pill {
            background: rgba(255, 255, 255, 0.86);
            border-color: rgba(8, 76, 87, 0.22);
            color: #084c57;
            box-shadow: 0 4px 14px rgba(8, 76, 87, 0.08);
        }

        .stage-theme-pill svg { width: 15px; height: 15px; }
        .stage-theme-pill .sun,
        .stage-theme-pill .label-light { display: none; }
        .light-mode .stage-theme-pill .sun,
        .light-mode .stage-theme-pill .label-light { display: inline; }
        .light-mode .stage-theme-pill .moon,
        .light-mode .stage-theme-pill .label-dark { display: none; }

        /* ============ Interactive Workflow Rail ============ */
        .workflow-step {
            cursor: pointer;
            text-align: left;
            transition: border-color 0.25s ease, background-color 0.25s ease, transform 0.25s ease;
        }

        .workflow-step.is-active {
            border-color: var(--eec-cyan);
            background: var(--bg-card-hover);
            box-shadow: 0 14px 34px rgba(0, 168, 198, 0.12);
        }

        .workflow-step .step-badge {
            transition: background-color 0.25s ease, color 0.25s ease, border-color 0.25s ease;
        }

        .workflow-step.is-active .step-badge {
            background: #00a8c6;
            color: #ffffff;
            border-color: #22c1d6;
        }

        /* ============ EEC 3D Brand Stage (eec-3d-brand) ============ */
        @keyframes eec-idle-orbit {
            0%, 100% { transform: rotateY(-12deg) rotateX(8deg) translateY(0px); }
            50% { transform: rotateY(10deg) rotateX(-6deg) translateY(-12px); }
        }
        @keyframes eec-shadow-breathe {
            0%, 100% { transform: translateX(-50%) scaleX(1) scaleY(1); opacity: 0.34; }
            50% { transform: translateX(-50%) scaleX(0.92) scaleY(0.9); opacity: 0.22; }
        }
        @keyframes eec-ring-spin {
            0% { transform: translate(-50%, -50%) rotateX(74deg) rotateZ(0deg); }
            100% { transform: translate(-50%, -50%) rotateX(74deg) rotateZ(360deg); }
        }
        @keyframes eec-ring-spin-reverse {
            0% { transform: translate(-50%, -50%) rotateX(68deg) rotateY(-18deg) rotateZ(360deg); }
            100% { transform: translate(-50%, -50%) rotateX(68deg) rotateY(-18deg) rotateZ(0deg); }
        }
        @keyframes eec-bar-pulse {
            0%, 100% { transform: translateZ(0px); }
            50% { transform: translateZ(14px); }
        }
        @keyframes eec-sheen {
            0%, 15% { transform: translateX(-140%) skewX(-22deg); opacity: 0; }
            35% { opacity: 0.55; }
            55%, 100% { transform: translateX(240%) skewX(-22deg); opacity: 0; }
        }

        .eec-stage-frame {
            position: relative;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 28px;
            background: var(--stage-bg);
            border: 1px solid var(--stage-border);
            box-shadow: var(--stage-shadow);
            perspective: 1200px;
            min-height: clamp(320px, 50vh, 440px);
            user-select: none;
        }

        @media (hover: hover) and (pointer: fine) {
            .eec-stage-frame {
                cursor: none;
            }

            .eec-stage-frame .stage-theme-pill {
                cursor: pointer;
            }
        }

        .eec-plane-cursor {
            position: absolute;
            left: 0;
            top: 0;
            width: 28px;
            height: 28px;
            margin-left: -14px;
            margin-top: -14px;
            pointer-events: none;
            z-index: 40;
            color: #22c1d6;
            filter: drop-shadow(0 4px 10px rgba(2, 12, 20, 0.5));
            opacity: 0;
            will-change: transform, opacity;
            transition: opacity 0.14s ease;
        }

        .light-mode .eec-plane-cursor {
            color: #084c57;
            filter: drop-shadow(0 4px 8px rgba(8, 76, 87, 0.28));
        }

        .eec-plane-cursor svg {
            width: 100%;
            height: 100%;
            display: block;
            transition: transform 0.12s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .eec-3d-scene {
            position: relative;
            width: 540px;
            max-width: 92%;
            height: 300px;
            transform-style: preserve-3d;
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .eec-3d-idle {
            width: 100%;
            height: 100%;
            position: relative;
            transform-style: preserve-3d;
            animation: eec-idle-orbit 7.5s ease-in-out infinite;
        }

        .eec-extrude-layer {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            backface-visibility: visible;
            pointer-events: none;
        }

        .eec-front-face {
            transform: translateZ(18px);
            filter: drop-shadow(0 12px 24px rgba(5, 45, 49, 0.22));
            overflow: hidden;
            border-radius: 16px;
        }

        .eec-bar-wave-1 { animation: eec-bar-pulse 4.2s ease-in-out 0.0s infinite; transform-style: preserve-3d; }
        .eec-bar-wave-2 { animation: eec-bar-pulse 4.2s ease-in-out 0.35s infinite; transform-style: preserve-3d; }
        .eec-bar-wave-3 { animation: eec-bar-pulse 4.2s ease-in-out 0.7s infinite; transform-style: preserve-3d; }
        .eec-bar-wave-4 { animation: eec-bar-pulse 4.2s ease-in-out 1.05s infinite; transform-style: preserve-3d; }
        .eec-bar-wave-5 { animation: eec-bar-pulse 4.2s ease-in-out 1.4s infinite; transform-style: preserve-3d; }
        .eec-bar-wave-6 { animation: eec-bar-pulse 4.2s ease-in-out 1.75s infinite; transform-style: preserve-3d; }

        .eec-orbit-ring-1 {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 760px;
            height: 760px;
            border-radius: 9999px;
            border: 1.5px dashed rgba(34, 193, 214, 0.28);
            transform-style: preserve-3d;
            animation: eec-ring-spin 22s linear infinite;
            pointer-events: none;
        }

        .eec-orbit-ring-2 {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 630px;
            height: 630px;
            border-radius: 9999px;
            border: 1.5px solid rgba(40, 174, 184, 0.24);
            transform-style: preserve-3d;
            animation: eec-ring-spin-reverse 16s linear infinite;
            pointer-events: none;
        }

        .eec-orbit-node {
            position: absolute;
            top: -5px;
            left: 50%;
            width: 10px;
            height: 10px;
            margin-left: -5px;
            border-radius: 9999px;
            background: #28aeb8;
            box-shadow: 0 0 14px rgba(40, 174, 184, 0.85);
        }

        .eec-orbit-plane {
            position: absolute;
            top: 0;
            left: 50%;
            width: 18px;
            height: 18px;
            color: #22c1d6;
            transform: translate(-50%, -50%) rotateX(-52deg);
            filter: drop-shadow(0 0 8px rgba(34, 193, 214, 0.78));
            opacity: 0.9;
        }

        .light-mode .eec-orbit-plane {
            color: #088a9e;
            filter: drop-shadow(0 0 6px rgba(8, 138, 158, 0.45));
        }

        .eec-orbit-plane--reverse {
            width: 15px;
            height: 15px;
            color: #0d97a1;
            transform: translate(-50%, -50%) rotateX(-48deg) scaleX(-1);
            filter: drop-shadow(0 0 6px rgba(13, 151, 161, 0.65));
        }

        .light-mode .eec-orbit-plane--reverse {
            color: #084c57;
            filter: drop-shadow(0 0 5px rgba(8, 76, 87, 0.4));
        }

        .eec-floor-shadow {
            position: absolute;
            left: 50%;
            bottom: 13%;
            width: 320px;
            height: 40px;
            border-radius: 9999px;
            background: radial-gradient(ellipse at center, rgba(5, 45, 49, 0.42) 0%, rgba(8, 85, 92, 0.14) 55%, rgba(8, 85, 92, 0) 75%);
            filter: blur(8px);
            animation: eec-shadow-breathe 7.5s ease-in-out infinite;
            pointer-events: none;
        }

        .eec-sheen-bar {
            position: absolute;
            top: 0;
            left: 0;
            width: 38%;
            height: 100%;
            background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.45) 50%, rgba(255,255,255,0) 100%);
            animation: eec-sheen 6.5s ease-in-out infinite;
            pointer-events: none;
        }

        @media (max-width: 640px) {
            .eec-stage-frame { min-height: 340px; }
            .eec-3d-scene { height: 220px; }
            .eec-orbit-ring-1 { width: 460px; height: 460px; }
            .eec-orbit-ring-2 { width: 390px; height: 390px; }
            .eec-floor-shadow { width: 220px; }
        }

        /* ============ New visitor guide (spotlight on Register) ============ */
        .nv-guide {
            position: fixed;
            inset: 0;
            z-index: 60;
            pointer-events: none;
        }

        .nv-guide[hidden] { display: none; }

        .nv-guide.nv-hide .nv-spotlight,
        .nv-guide.nv-hide .nv-ring,
        .nv-guide.nv-hide .nv-bubble {
            opacity: 0;
            transition: opacity .2s ease;
        }

        .nv-spotlight {
            position: fixed;
            border-radius: 14px;
            box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.66);
            transition: left .35s cubic-bezier(.4, 0, .2, 1),
                        top .35s cubic-bezier(.4, 0, .2, 1),
                        width .35s cubic-bezier(.4, 0, .2, 1),
                        height .35s cubic-bezier(.4, 0, .2, 1);
            pointer-events: none;
        }

        .nv-ring {
            position: fixed;
            overflow: visible;
            pointer-events: none;
            filter: drop-shadow(0 0 3px rgba(250, 204, 21, .5));
        }

        .nv-ring ellipse {
            fill: none;
            stroke: #facc15;
            stroke-width: 2.6;
            stroke-linecap: round;
        }

        .nv-ring.nv-pulse {
            animation: nv-ring-pulse 2.4s ease-in-out infinite;
        }

        @keyframes nv-ring-pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50%      { transform: scale(1.05); opacity: .72; }
        }

        .nv-bubble {
            position: fixed;
            width: 292px;
            max-width: calc(100vw - 24px);
            pointer-events: auto;
            border-radius: 16px;
            padding: 15px 16px 14px;
            background: #0b1220;
            border: 1px solid rgba(250, 204, 21, .38);
            box-shadow: 0 20px 48px rgba(2, 6, 23, .55), inset 0 1px 0 rgba(255, 255, 255, .05);
            animation: nv-bubble-in .32s cubic-bezier(.34, 1.4, .64, 1) both;
        }

        @keyframes nv-bubble-in {
            from { opacity: 0; transform: translateY(-8px) scale(.96); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        .nv-arrow {
            position: absolute;
            top: -7px;
            width: 13px;
            height: 13px;
            background: #0b1220;
            border-left: 1px solid rgba(250, 204, 21, .38);
            border-top: 1px solid rgba(250, 204, 21, .38);
            transform: translateX(-50%) rotate(45deg);
            border-top-left-radius: 3px;
        }

        .nv-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: #facc15;
        }

        .nv-eyebrow .nv-dot {
            width: 6px;
            height: 6px;
            border-radius: 9999px;
            background: #facc15;
            animation: nv-dot 1.8s ease-in-out infinite;
        }

        @keyframes nv-dot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50%      { opacity: .35; transform: scale(.75); }
        }

        .nv-title {
            margin-top: 6px;
            font-size: 15px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: -.01em;
        }

        .nv-copy {
            margin-top: 4px;
            font-size: 12.5px;
            line-height: 1.5;
            color: #94a3b8;
        }

        .nv-actions {
            margin-top: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nv-cta {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #0ea5e9;
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 9px;
            transition: background .18s ease, transform .18s ease;
        }

        .nv-cta:hover { background: #0284c7; transform: translateY(-1px); }

        .nv-dismiss {
            background: none;
            border: 0;
            padding: 4px 2px;
            font-size: 12px;
            font-weight: 600;
            color: #94a3b8;
            cursor: pointer;
        }

        .nv-dismiss:hover { color: #e2e8f0; }

        .nv-close {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: #64748b;
            font-size: 16px;
            line-height: 1;
            cursor: pointer;
        }

        .nv-close:hover { background: rgba(148, 163, 184, .15); color: #e2e8f0; }

        .nv-shimmer::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(100deg, transparent 32%, rgba(255, 255, 255, .5) 50%, transparent 68%);
            transform: translateX(-130%);
            animation: nv-sweep 3.4s ease-in-out 3;
            pointer-events: none;
        }

        @keyframes nv-sweep {
            0%        { transform: translateX(-130%); }
            55%, 100% { transform: translateX(130%); }
        }

        @media (prefers-reduced-motion: reduce) {
            .nv-ring.nv-pulse,
            .nv-eyebrow .nv-dot,
            .nv-shimmer::after,
            .nv-bubble,
            .eec-3d-idle,
            .eec-orbit-ring-1,
            .eec-orbit-ring-2,
            .eec-floor-shadow,
            .eec-sheen-bar,
            .eec-bar-wave-1,
            .eec-bar-wave-2,
            .eec-bar-wave-3,
            .eec-bar-wave-4,
            .eec-bar-wave-5,
            .eec-bar-wave-6 { animation: none !important; }
            .fade-in { opacity: 1; transform: none; transition: none; }
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav id="navbar" class="fixed w-full z-50 nav-blur transition-all shadow-lg shadow-black/20">
    <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center gap-4">
        <a href="/" class="flex items-center gap-3 min-w-0">
            <img src="{{ asset('images/eec-logo.png') }}" alt="EEC Logo" class="h-9 flex-shrink-0">
            <span class="font-extrabold text-base sm:text-xl tracking-tight truncate">Ethiopian Engineering Corporation</span>
        </a>

        <!-- Desktop Auth Actions (Bold & Focused) -->
        <div class="hidden md:flex gap-3 items-center text-sm font-bold tracking-wide flex-shrink-0">
            @auth
                <a href="/dashboard"
                   class="inline-flex items-center justify-center text-white rounded-xl font-bold shadow-lg shadow-cyan-500/20 transition-all hover:opacity-95"
                   style="padding: 0.65rem 1.5rem; background: linear-gradient(135deg, #084c57 0%, #00a8c6 100%);">
                    Dashboard
                </a>
            @else
                <a href="/login"
                   class="inline-flex items-center justify-center rounded-xl border-2 font-bold transition-all hover:border-cyan-400 hover:text-cyan-400"
                   style="padding: 0.55rem 1.35rem; border-color: var(--border-strong);">
                    Login
                </a>
                <a href="/register" id="navRegister"
                   class="relative overflow-hidden inline-flex items-center justify-center text-white rounded-xl font-bold shadow-lg shadow-cyan-500/25 transition-all hover:-translate-y-0.5"
                   style="padding: 0.65rem 1.5rem; background: linear-gradient(135deg, #084c57 0%, #00a8c6 100%);">
                    Register
                </a>
            @endauth
        </div>

        <!-- Mobile Menu Toggle -->
        <button id="navMenuToggle" type="button" onclick="toggleMenu()" class="md:hidden text-2xl font-bold leading-none px-2 py-1 rounded-lg border flex-shrink-0" style="border-color: var(--border-subtle);"
            aria-label="Open navigation menu" aria-controls="mobileMenu" aria-expanded="false">☰</button>
    </div>

    <!-- Mobile menu -->
    <div id="mobileMenu" class="hidden flex-col gap-2.5 px-6 pb-5 pt-3 md:hidden nav-blur border-t font-bold" style="border-color: var(--border-subtle);">
        @auth
            <a href="/dashboard" class="w-full text-center py-2.5 rounded-xl text-white" style="background: linear-gradient(135deg, #084c57 0%, #00a8c6 100%);">Dashboard</a>
        @else
            <a href="/login" class="w-full text-center py-2.5 rounded-xl border-2" style="border-color: var(--border-strong);">Login</a>
            <a href="/register" class="w-full text-center py-2.5 rounded-xl text-white" style="background: linear-gradient(135deg, #084c57 0%, #00a8c6 100%);">Register</a>
        @endauth
    </div>
</nav>

<!-- HERO: Full-Width Floating 3D EEC Logo -> Actions -->
<section class="hero-bg min-h-screen flex items-center" style="padding: 6.5rem 1.5rem 3.5rem;">
    <div class="max-w-7xl mx-auto w-full text-center">

        <!-- Full-Width Floating 3D EEC Logo Stage -->
        <div id="eec-hero-stage" class="eec-stage-frame w-full">
            <!-- Integrated Theme Toggle Pill -->
            <button id="themeToggle" type="button" class="stage-theme-pill" aria-label="Toggle color theme">
                <svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"></path>
                </svg>
                <svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                </svg>
                <span class="label-dark">Dark</span>
                <span class="label-light">Light</span>
            </button>
            <!-- Blueprint Grid & Radial Aura -->
            <div style="position:absolute; inset:0; pointer-events:none; background: radial-gradient(circle at 50% 48%, rgba(40, 174, 184, 0.16) 0%, rgba(237, 248, 249, 0) 64%);"></div>
            <svg style="position:absolute; inset:0; width:100%; height:100%; opacity:var(--stage-grid-opacity); pointer-events:none;" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <pattern id="eec-blueprint-grid" width="44" height="44" patternUnits="userSpaceOnUse">
                        <path d="M 44 0 L 0 0 0 44" fill="none" stroke="#0d97a1" stroke-width="0.75"/>
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#eec-blueprint-grid)"/>
            </svg>

            <!-- 3D Orbital Rings & Floor Shadow -->
            <div class="eec-orbit-ring-1">
                <span class="eec-orbit-plane" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="w-full h-full">
                        <path d="M21.5 12c0-.9-.95-1.55-2.15-1.55h-4.7l-4.2-6.85a.85.85 0 0 0-.72-.4H8.15a.55.55 0 0 0-.52.73l2.15 6.52H5.6L3.95 8.2a.65.65 0 0 0-.52-.25H2.4a.45.45 0 0 0-.43.58L3.1 12l-1.13 3.47a.45.45 0 0 0 .43.58h1.03a.65.65 0 0 0 .52-.25L5.6 13.55h4.18l-2.15 6.52a.55.55 0 0 0 .52.73h1.58a.85.85 0 0 0 .72-.4l4.2-6.85h4.7c1.2 0 2.15-.65 2.15-1.55z"/>
                    </svg>
                </span>
            </div>
            <div class="eec-orbit-ring-2">
                <span class="eec-orbit-plane eec-orbit-plane--reverse" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="w-full h-full">
                        <path d="M21.5 12c0-.9-.95-1.55-2.15-1.55h-4.7l-4.2-6.85a.85.85 0 0 0-.72-.4H8.15a.55.55 0 0 0-.52.73l2.15 6.52H5.6L3.95 8.2a.65.65 0 0 0-.52-.25H2.4a.45.45 0 0 0-.43.58L3.1 12l-1.13 3.47a.45.45 0 0 0 .43.58h1.03a.65.65 0 0 0 .52-.25L5.6 13.55h4.18l-2.15 6.52a.55.55 0 0 0 .52.73h1.58a.85.85 0 0 0 .72-.4l4.2-6.85h4.7c1.2 0 2.15-.65 2.15-1.55z"/>
                    </svg>
                </span>
            </div>
            <div class="eec-floor-shadow"></div>

            <!-- Extruded 3D Logo Rig -->
            <div id="eec-3d-rig" class="eec-3d-scene">
                <div class="eec-3d-idle" id="eec-3d-idle-stack"></div>
            </div>

            <!-- Custom Airplane Cursor (follows mouse 1:1 inside stage) -->
            <div id="eecPlaneCursor" class="eec-plane-cursor" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <path d="M21.5 12c0-.9-.95-1.55-2.15-1.55h-4.7l-4.2-6.85a.85.85 0 0 0-.72-.4H8.15a.55.55 0 0 0-.52.73l2.15 6.52H5.6L3.95 8.2a.65.65 0 0 0-.52-.25H2.4a.45.45 0 0 0-.43.58L3.1 12l-1.13 3.47a.45.45 0 0 0 .43.58h1.03a.65.65 0 0 0 .52-.25L5.6 13.55h4.18l-2.15 6.52a.55.55 0 0 0 .52.73h1.58a.85.85 0 0 0 .72-.4l4.2-6.85h4.7c1.2 0 2.15-.65 2.15-1.55z"/>
                </svg>
            </div>
        </div>

        <!-- Primary Actions directly below the 3D Logo -->
        <div class="mt-8 flex flex-col sm:flex-row gap-4 justify-center items-center">
            <a href="/login"
               class="inline-flex items-center justify-center bg-sky-500 hover:bg-sky-400 text-white rounded-xl font-bold transition-all hover:-translate-y-0.5 shadow-lg shadow-sky-500/25"
               style="padding: 1rem 2.25rem;">
                Get Started
            </a>
            <a href="#how"
               class="inline-flex items-center justify-center btn-secondary rounded-xl font-bold"
               style="padding: 1rem 2.25rem;">
                Learn More
            </a>
        </div>

    </div>
</section>

<!-- STATS -->
<section class="surface-band py-16 px-6">
    <div class="max-w-6xl mx-auto grid md:grid-cols-3 gap-6 text-center">
        <div class="surface-card rounded-2xl p-8 fade-in">
            <h2 class="text-4xl font-extrabold text-sky-400 tabular-nums">
                <span class="stat-count" data-target="{{ $employeeCount }}" data-suffix="+">0</span>
            </h2>
            <p class="text-muted-theme mt-2 font-medium">Employees</p>
        </div>
        <div class="surface-card rounded-2xl p-8 fade-in" style="transition-delay: 80ms;">
            <h2 class="text-4xl font-extrabold text-amber-400 tabular-nums">
                <span class="stat-count" data-target="{{ $requestCount }}" data-suffix="+">0</span>
            </h2>
            <p class="text-muted-theme mt-2 font-medium">Requests Processed</p>
        </div>
        <div class="surface-card rounded-2xl p-8 fade-in" style="transition-delay: 160ms;">
            <h2 class="text-4xl font-extrabold text-emerald-400 tabular-nums">
                <span class="stat-count" data-target="99" data-suffix="%">0</span>
            </h2>
            <p class="text-muted-theme mt-2 font-medium">Approval Accuracy</p>
        </div>
    </div>
</section>

<!-- HOW IT WORKS (Interactive 3-Stage Workflow Rail) -->
<section id="how" class="surface-band py-24 px-6">
    <div class="max-w-6xl mx-auto">
        <div class="text-center max-w-2xl mx-auto mb-14 fade-in">
            <span class="text-xs font-bold uppercase tracking-[0.18em] text-cyan-400">Workflow</span>
            <h2 class="text-3xl sm:text-4xl font-bold mt-2">How It Works</h2>
        </div>

        <div class="grid md:grid-cols-3 gap-6 relative">
            <button type="button" class="workflow-step surface-card rounded-2xl p-7 is-active fade-in" data-step="0">
                <div class="flex items-center justify-between mb-5">
                    <span class="step-badge inline-flex items-center justify-center w-9 h-9 rounded-full text-sm font-bold border" style="border-color: var(--border-subtle);">01</span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-cyan-400">Stage 1</span>
                </div>
                <h3 class="text-xl font-semibold">1. Submit</h3>
                <p class="text-muted-theme mt-2">Create travel request</p>
            </button>

            <button type="button" class="workflow-step surface-card rounded-2xl p-7 fade-in" data-step="1" style="transition-delay: 90ms;">
                <div class="flex items-center justify-between mb-5">
                    <span class="step-badge inline-flex items-center justify-center w-9 h-9 rounded-full text-sm font-bold border" style="border-color: var(--border-subtle);">02</span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-cyan-400">Stage 2</span>
                </div>
                <h3 class="text-xl font-semibold">2. Approve</h3>
                <p class="text-muted-theme mt-2">Managers review instantly</p>
            </button>

            <button type="button" class="workflow-step surface-card rounded-2xl p-7 fade-in" data-step="2" style="transition-delay: 180ms;">
                <div class="flex items-center justify-between mb-5">
                    <span class="step-badge inline-flex items-center justify-center w-9 h-9 rounded-full text-sm font-bold border" style="border-color: var(--border-subtle);">03</span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-cyan-400">Stage 3</span>
                </div>
                <h3 class="text-xl font-semibold">3. Travel</h3>
                <p class="text-muted-theme mt-2">Get tickets &amp; go</p>
            </button>
        </div>

        <!-- Live Stage Status Bar -->
        <div class="mt-6 surface-card rounded-xl px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-4 fade-in">
            <div class="flex items-center gap-3 text-sm">
                <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                <span id="workflowStatusText" class="font-medium text-soft-theme">
                    Step 01 — Enter destination, travel dates, and project details in one clean form.
                </span>
            </div>
            <div class="w-full sm:w-44 h-1.5 rounded-full overflow-hidden" style="background: var(--border-subtle);">
                <div id="workflowProgressBar" class="h-full bg-cyan-400 rounded-full transition-all duration-300" style="width: 33.33%;"></div>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="text-center" style="padding: 5.5rem 1.5rem;">
    <div class="max-w-3xl mx-auto surface-card fade-in" style="padding: 3.5rem 2rem; border-radius: 1.5rem;">
        <h2 class="text-3xl sm:text-4xl font-bold">Start your journey today</h2>
        <p class="text-muted-theme mt-3">Submit, track, and approve travel requests seamlessly across EEC.</p>

        <div class="mt-8">
            <a href="/register"
               class="inline-flex items-center justify-center text-white rounded-xl text-lg font-bold transition-all hover:-translate-y-0.5 shadow-lg shadow-cyan-500/25"
               style="padding: 1rem 2.5rem; background: linear-gradient(135deg, #084c57 0%, #00a8c6 100%);">
                Create Account
            </a>
        </div>
    </div>
</section>

<!-- FOOTER -->
@php
    $hasAndroidApk = file_exists(public_path('downloads/eec-travelpass.apk'));
    $hasIosIpa = file_exists(public_path('downloads/eec-travelpass.ipa'));
    $iosStoreUrl = config('travel.ios_app_url');
    $hasMobileDownloads = $hasAndroidApk || $hasIosIpa || filled($iosStoreUrl);
@endphp
<footer class="py-8 px-6 text-center text-muted-theme text-sm border-t flex flex-col items-center gap-3" style="border-color: var(--border-subtle);">
    @if($hasMobileDownloads)
        <button type="button" id="openDownloadModalBtn"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-soft-theme hover:opacity-90 transition cursor-pointer"
                style="border: 1px solid var(--border-subtle); background: rgba(0, 168, 198, 0.08);">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" style="color: var(--eec-cyan);" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Download Mobile App
        </button>
    @endif
    <span>© {{ date('Y') }} EEC Travel System</span>
</footer>

@guest
{{-- First-look guide: dims the page and circles the Register button once per visitor --}}
<div id="nvGuide" class="nv-guide" hidden aria-hidden="true">
    <div id="nvSpot" class="nv-spotlight"></div>

    <svg id="nvRing" class="nv-ring" aria-hidden="true">
        <ellipse id="nvRingPath" cx="0" cy="0" rx="0" ry="0"></ellipse>
    </svg>

    <div id="nvBubble" class="nv-bubble" role="status" aria-live="polite">
        <span class="nv-arrow" id="nvArrow"></span>
        <button type="button" class="nv-close" id="nvClose" aria-label="Dismiss registration hint">&times;</button>

        <span class="nv-eyebrow"><span class="nv-dot"></span>New here?</span>
        <p class="nv-title">Create your account</p>
        <p class="nv-copy">Registration takes under a minute — then submit and track your travel requests from anywhere.</p>

        <div class="nv-actions">
            <a href="/register" class="nv-cta">
                Register now
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14M13 6l6 6-6 6"></path>
                </svg>
            </a>
            <button type="button" class="nv-dismiss" id="nvLater">Maybe later</button>
        </div>
    </div>
</div>
@endguest

<!-- JS -->
<script>
    function toggleMenu() {
        const menu = document.getElementById('mobileMenu');
        const toggle = document.getElementById('navMenuToggle');
        const isOpen = menu.classList.toggle('hidden') === false;

        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
    }

    function setTheme(isLight) {
        document.body.classList.toggle('light-mode', isLight);
        localStorage.setItem('theme', isLight ? 'light' : 'dark');
    }

    document.addEventListener('DOMContentLoaded', () => {
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'light') setTheme(true);

        const themeToggle = document.getElementById('themeToggle');
        themeToggle.addEventListener('click', () => {
            const isLight = document.body.classList.contains('light-mode');
            setTheme(!isLight);
        });
    });

    // Enhance navbar shadow on scroll while keeping it bold & visible
    window.addEventListener('scroll', function () {
        const nav = document.getElementById('navbar');
        if (window.scrollY > 50) {
            nav.classList.add('shadow-xl');
        } else {
            nav.classList.remove('shadow-xl');
        }
    });

    // Scroll reveal with IntersectionObserver (triggers immediately for visible elements too)
    const fadeElements = document.querySelectorAll('.fade-in');
    const fadeObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('show');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });
    fadeElements.forEach(el => fadeObserver.observe(el));

    // Animated stat counters
    function animateCount(el) {
        const target = parseInt(el.dataset.target, 10) || 0;
        const suffix = el.dataset.suffix || '';
        const duration = 1600;
        const startTime = performance.now();

        function update(now) {
            const progress = Math.min((now - startTime) / duration, 1);
            const current = Math.floor(progress * target);
            el.textContent = current.toLocaleString() + suffix;
            if (progress < 1) requestAnimationFrame(update);
        }

        requestAnimationFrame(update);
    }

    const statCounters = document.querySelectorAll('.stat-count');
    const statObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCount(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });
    statCounters.forEach(counter => statObserver.observe(counter));

    // Floating 3D EEC Logo (eec-3d-brand)
    (() => {
        const stack = document.getElementById('eec-3d-idle-stack');
        const stage = document.getElementById('eec-hero-stage');
        const rig = document.getElementById('eec-3d-rig');
        if (!stack || !stage || !rig) return;

        const layers = [
            { z: -14, emblem: '#04353d', text: '#032329' },
            { z: -10, emblem: '#054852', text: '#042c33' },
            { z: -6,  emblem: '#065c68', text: '#05343c' },
            { z: -2,  emblem: '#07707e', text: '#063d46' },
            { z: 2,   emblem: '#098494', text: '#07434d' },
            { z: 6,   emblem: '#0a94a6', text: '#074752' },
            { z: 10,  emblem: '#0ba0b5', text: '#084b56' },
            { z: 14,  emblem: '#12acc2', text: '#084c57' },
        ];

        layers.forEach(l => {
            const div = document.createElement('div');
            div.className = 'eec-extrude-layer';
            div.style.transform = `translateZ(${l.z}px)`;
            div.innerHTML = `<svg style="width:100%;height:auto;" viewBox="0 0 460 200" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><g fill="${l.emblem}"><rect x="64" y="24" width="66" height="20" rx="4.5"/><rect x="20" y="46" width="66" height="20" rx="4.5"/><rect x="64" y="68" width="66" height="20" rx="4.5"/><rect x="20" y="90" width="66" height="20" rx="4.5"/><rect x="64" y="112" width="66" height="20" rx="4.5"/><rect x="20" y="134" width="66" height="20" rx="4.5"/><rect x="64" y="24" width="22" height="130" rx="4"/></g><text x="158" y="136" fill="${l.text}" font-family="'Instrument Sans', system-ui, sans-serif" font-weight="800" font-size="132" letter-spacing="-4">EEC</text><text x="164" y="176" fill="${l.emblem}" font-family="'Instrument Sans', system-ui, sans-serif" font-weight="700" font-size="34" letter-spacing="6">Travel</text></svg>`;
            stack.appendChild(div);
        });

        const front = document.createElement('div');
        front.className = 'eec-extrude-layer eec-front-face';
        front.innerHTML = `<svg style="width:100%;height:auto;" viewBox="0 0 460 200" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="EEC Travel — Ethiopian Engineering Corporation 3D Logo"><defs><linearGradient id="eec-cyan-front" x1="20" y1="24" x2="130" y2="154" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="#22c1d6"/><stop offset="55%" stop-color="#00a8c6"/><stop offset="100%" stop-color="#088a9e"/></linearGradient><linearGradient id="eec-word-front" x1="160" y1="30" x2="430" y2="145" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="var(--eec-word-stop-1)"/><stop offset="55%" stop-color="var(--eec-word-stop-2)"/><stop offset="100%" stop-color="var(--eec-word-stop-3)"/></linearGradient></defs><rect x="64" y="24" width="22" height="130" rx="4" fill="url(#eec-cyan-front)"/><g class="eec-bar-wave-1"><rect x="64" y="24" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/></g><g class="eec-bar-wave-2"><rect x="20" y="46" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/></g><g class="eec-bar-wave-3"><rect x="64" y="68" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/></g><g class="eec-bar-wave-4"><rect x="20" y="90" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/></g><g class="eec-bar-wave-5"><rect x="64" y="112" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/></g><g class="eec-bar-wave-6"><rect x="20" y="134" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/></g><text x="158" y="136" fill="url(#eec-word-front)" font-family="'Instrument Sans', system-ui, sans-serif" font-weight="800" font-size="132" letter-spacing="-4">EEC</text><text x="164" y="176" fill="url(#eec-cyan-front)" font-family="'Instrument Sans', system-ui, sans-serif" font-weight="700" font-size="34" letter-spacing="6">Travel</text></svg><div class="eec-sheen-bar"></div>`;
        stack.appendChild(front);

        const planeCursor = document.getElementById('eecPlaneCursor');
        const planeCursorSvg = planeCursor ? planeCursor.querySelector('svg') : null;
        let lastX = null;
        let lastY = null;
        let planeAngle = -35;

        stage.addEventListener('mousemove', (e) => {
            const rect = stage.getBoundingClientRect();
            const px = e.clientX - rect.left;
            const py = e.clientY - rect.top;
            const x = px / rect.width - 0.5;
            const y = py / rect.height - 0.5;
            rig.style.transform = `rotateY(${(x * 26).toFixed(2)}deg) rotateX(${(-y * 20).toFixed(2)}deg) scale(1.03)`;

            if (!planeCursor || !planeCursorSvg) return;
            if (e.target.closest('#themeToggle')) {
                planeCursor.style.opacity = '0';
                return;
            }

            if (lastX !== null && lastY !== null) {
                const dx = px - lastX;
                const dy = py - lastY;
                if (Math.hypot(dx, dy) > 2) {
                    const target = Math.atan2(dy, dx) * (180 / Math.PI);
                    const delta = ((target - planeAngle + 540) % 360) - 180;
                    planeAngle += delta;
                }
            }
            lastX = px;
            lastY = py;

            const flipY = Math.cos((planeAngle * Math.PI) / 180) < 0 ? -1 : 1;
            planeCursor.style.opacity = '1';
            planeCursor.style.transform = `translate3d(${px}px, ${py}px, 0)`;
            planeCursorSvg.style.transform = `rotate(${planeAngle.toFixed(1)}deg) scaleY(${flipY})`;
        });

        stage.addEventListener('mouseleave', () => {
            rig.style.transform = 'rotateY(0deg) rotateX(0deg) scale(1)';
            lastX = null;
            lastY = null;
            if (planeCursor) planeCursor.style.opacity = '0';
        });
    })();

    // Interactive How It Works rail
    (() => {
        const steps = document.querySelectorAll('.workflow-step');
        const statusText = document.getElementById('workflowStatusText');
        const progressBar = document.getElementById('workflowProgressBar');
        if (!steps.length || !statusText || !progressBar) return;

        const details = [
            'Step 01 — Create your travel request with destination, dates, and project details in seconds.',
            'Step 02 — Managers receive instant visibility and approve or return requests in one click.',
            'Step 03 — Reception issues tickets and confirms your itinerary so you are ready to travel.'
        ];

        function activateStep(index) {
            steps.forEach((btn, idx) => {
                btn.classList.toggle('is-active', idx === index);
            });
            statusText.textContent = details[index];
            progressBar.style.width = ((index + 1) * 33.333).toFixed(2) + '%';
        }

        steps.forEach((btn, idx) => {
            btn.addEventListener('click', () => activateStep(idx));
            btn.addEventListener('mouseenter', () => activateStep(idx));
        });
    })();

    /* ------------------------------------------------------------------
       New visitor guide
       One-time spotlight that draws a hand-drawn circle around Register.
       Kept in a closure so nothing leaks into the global scope.
    ------------------------------------------------------------------ */
    (function () {
        const STORAGE_KEY = 'eec_register_guide_seen_at';
        const COOLDOWN_DAYS = 7;

        const guide = document.getElementById('nvGuide');
        if (!guide) return;

        const spot = document.getElementById('nvSpot');
        const ring = document.getElementById('nvRing');
        const path = document.getElementById('nvRingPath');
        const bubble = document.getElementById('nvBubble');
        const arrow = document.getElementById('nvArrow');
        const closeBtn = document.getElementById('nvClose');
        const laterBtn = document.getElementById('nvLater');
        const cta = bubble.querySelector('.nv-cta');

        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const desktopQuery = window.matchMedia('(min-width: 768px)');

        let open = false;
        let closed = false;

        function alreadySeen() {
            try {
                const stamp = localStorage.getItem(STORAGE_KEY);
                if (!stamp) return false;

                return Date.now() - Number(stamp) < COOLDOWN_DAYS * 24 * 60 * 60 * 1000;
            } catch (e) {
                return false;
            }
        }

        function remember() {
            try {
                localStorage.setItem(STORAGE_KEY, String(Date.now()));
            } catch (e) {
                /* storage blocked — the guide simply shows again next visit */
            }
        }

        function target() {
            const register = document.getElementById('navRegister');
            const toggle = document.getElementById('navMenuToggle');

            if (desktopQuery.matches && register) {
                return register;
            }

            return toggle;
        }

        function place() {
            const el = target();
            if (!el) return false;

            const rect = el.getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0) return false;

            const pad = 10;
            const boxWidth = rect.width + pad * 2;
            const boxHeight = rect.height + pad * 2;

            spot.style.left = (rect.left - pad) + 'px';
            spot.style.top = (rect.top - pad) + 'px';
            spot.style.width = boxWidth + 'px';
            spot.style.height = boxHeight + 'px';

            ring.style.left = (rect.left - pad) + 'px';
            ring.style.top = (rect.top - pad) + 'px';
            ring.setAttribute('width', boxWidth);
            ring.setAttribute('height', boxHeight);
            ring.setAttribute('viewBox', '0 0 ' + boxWidth + ' ' + boxHeight);

            path.setAttribute('cx', boxWidth / 2);
            path.setAttribute('cy', boxHeight / 2);
            path.setAttribute('rx', boxWidth / 2 - 2);
            path.setAttribute('ry', boxHeight / 2 - 2);

            const navbar = document.getElementById('navbar');
            const navBottom = navbar ? navbar.getBoundingClientRect().bottom : rect.bottom;
            const bubbleWidth = Math.min(292, window.innerWidth - 24);
            const left = Math.max(12, Math.min(rect.right - bubbleWidth, window.innerWidth - bubbleWidth - 12));
            const top = Math.max(rect.bottom + 12, navBottom + 10);

            bubble.style.width = bubbleWidth + 'px';
            bubble.style.left = left + 'px';
            bubble.style.top = top + 'px';

            const arrowX = Math.max(18, Math.min(rect.left + rect.width / 2 - left, bubbleWidth - 18));
            arrow.style.left = arrowX + 'px';

            return true;
        }

        function drawRing() {
            const length = typeof path.getTotalLength === 'function' ? path.getTotalLength() : 400;

            path.style.strokeDasharray = length;
            path.style.strokeDashoffset = length;

            if (reduceMotion) {
                path.style.strokeDashoffset = 0;
                return;
            }

            path.animate(
                [{ strokeDashoffset: length }, { strokeDashoffset: 0 }],
                { duration: 950, easing: 'ease-out', fill: 'forwards' }
            );

            window.setTimeout(() => ring.classList.add('nv-pulse'), 1000);
        }

        function show() {
            if (open || closed || alreadySeen()) return;

            guide.hidden = false;
            if (!place()) {
                guide.hidden = true;
                return;
            }

            open = true;
            guide.setAttribute('aria-hidden', 'false');
            drawRing();
        }

        function dismiss(rememberIt) {
            if (!open || closed) return;

            closed = true;
            open = false;

            if (rememberIt !== false) remember();

            guide.classList.add('nv-hide');
            window.setTimeout(() => {
                guide.hidden = true;
                guide.setAttribute('aria-hidden', 'true');
            }, 220);

            const el = target();
            if (!reduceMotion && el) {
                el.classList.add('nv-shimmer');
                window.setTimeout(() => el.classList.remove('nv-shimmer'), 11000);
            }
        }

        closeBtn.addEventListener('click', () => dismiss(true));
        laterBtn.addEventListener('click', () => dismiss(true));
        cta.addEventListener('click', () => dismiss(true));

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') dismiss(true);
        });

        document.addEventListener('click', (event) => {
            if (!open) return;
            if (bubble.contains(event.target)) return;
            if (target() && target().contains(event.target)) return;

            dismiss(true);
        });

        window.addEventListener('scroll', () => {
            if (open && window.scrollY > 60) dismiss(true);
        }, { passive: true });

        window.addEventListener('resize', () => {
            if (open) place();
        });

        window.setTimeout(show, 1100);
    })();
</script>

@if($hasMobileDownloads)
<!-- Mobile App Platform Picker Modal (Android / iOS) -->
<div id="downloadPlatformModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" style="background: rgba(2, 11, 16, 0.72); backdrop-filter: blur(6px);" role="dialog" aria-modal="true" aria-labelledby="downloadModalTitle">
    <div class="surface-card rounded-2xl max-w-lg w-full p-6 sm:p-7 relative shadow-2xl">
        <button type="button" id="closeDownloadModalBtn" aria-label="Close download modal"
                class="absolute top-4 right-4 w-9 h-9 rounded-xl inline-flex items-center justify-center text-muted-theme hover:opacity-80"
                style="border: 1px solid var(--border-subtle);">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <span class="text-xs font-bold uppercase tracking-[0.16em]" style="color: var(--eec-cyan);">Mobile App</span>
        <h3 id="downloadModalTitle" class="text-2xl font-bold mt-1">Download EEC TravelPass</h3>
        <p class="text-sm text-muted-theme mt-1">Choose your device platform to install the mobile app.</p>

        <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
            {{-- Android Option --}}
            <div class="rounded-xl p-4 flex flex-col justify-between gap-4" style="border: 1px solid var(--border-subtle); background: rgba(0, 168, 198, 0.05);">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-xl inline-flex items-center justify-center text-white" style="background: linear-gradient(135deg, #053841, #00a8c6);">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M17.6 9.48l1.84-3.18c.16-.31.04-.69-.26-.85a.637.637 0 00-.83.22l-1.88 3.24a11.43 11.43 0 00-8.94 0L5.65 5.67a.643.643 0 00-.87-.2c-.28.18-.37.54-.22.83L6.4 9.48A10.78 10.78 0 001 18h22a10.78 10.78 0 00-5.4-8.52zM7 15.25a1.25 1.25 0 110-2.5 1.25 1.25 0 010 2.5zm10 0a1.25 1.25 0 110-2.5 1.25 1.25 0 010 2.5z"/>
                            </svg>
                        </span>
                        <div>
                            <h4 class="font-bold text-base">Android</h4>
                            <p class="text-xs text-muted-theme">APK Installer</p>
                        </div>
                    </div>
                    <p class="text-xs text-muted-theme mt-3 leading-relaxed">
                        Direct APK download for Android phones &amp; tablets. Allow install from browser if prompted.
                    </p>
                </div>
                @if($hasAndroidApk)
                    <a href="{{ route('app.download', ['platform' => 'android']) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-white transition hover:opacity-95"
                       style="background: linear-gradient(135deg, #053841, #00a8c6);">
                        Download APK
                    </a>
                @else
                    <span class="text-xs text-muted-theme italic">APK not published yet</span>
                @endif
            </div>

            {{-- iOS Option --}}
            <div class="rounded-xl p-4 flex flex-col justify-between gap-4" style="border: 1px solid var(--border-subtle); background: rgba(14, 165, 233, 0.05);">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-xl inline-flex items-center justify-center text-white bg-slate-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.33c.64-.78 1.08-1.86.96-2.94-.93.04-2.05.62-2.71 1.4-.58.68-1.1 1.78-.96 2.84 1.04.08 2.07-.52 2.71-1.3z"/>
                            </svg>
                        </span>
                        <div>
                            <h4 class="font-bold text-base">iPhone / iPad</h4>
                            <p class="text-xs text-muted-theme">iOS App</p>
                        </div>
                    </div>
                    <p class="text-xs text-muted-theme mt-3 leading-relaxed">
                        @if(filled($iosStoreUrl))
                            Install the native iOS app on your iPhone or iPad via TestFlight / App Store.
                        @elseif($hasIosIpa)
                            Direct over-the-air (OTA) native iOS app installation for iPhone &amp; iPad (requires HTTPS).
                        @else
                            Native iOS build (<code>.ipa</code>) is not uploaded yet. Upload a signed <code>.ipa</code> or set <code>IOS_APP_URL</code>.
                        @endif
                    </p>
                </div>
                <div class="flex flex-col gap-2">
                    @if(filled($iosStoreUrl))
                        <a href="{{ $iosStoreUrl }}"
                           class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-white bg-sky-500 hover:bg-sky-400 transition">
                            Install iOS App
                        </a>
                    @elseif($hasIosIpa)
                        <a href="itms-services://?action=download-manifest&url={{ urlencode(route('app.ios-manifest')) }}"
                           class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-white bg-sky-500 hover:bg-sky-400 transition">
                            Install iOS App (.ipa)
                        </a>
                    @else
                        <span class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-xs font-semibold text-muted-theme"
                              style="border: 1px dashed var(--border-subtle);">
                            iOS (.ipa) Pending Mac Build
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    (function () {
        const modal = document.getElementById('downloadPlatformModal');
        const openBtn = document.getElementById('openDownloadModalBtn');
        const closeBtn = document.getElementById('closeDownloadModalBtn');
        if (!modal || !openBtn || !closeBtn) return;

        const openModal = () => {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };
        const closeModal = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        openBtn.addEventListener('click', openModal);
        closeBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
        });
    })();
</script>
@endif

</body>
</html>
