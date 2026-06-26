<?php
require "config.php";

/* User session */
$loggedUser = $_SESSION['user'] ?? null;

/* Featured products */
$featured = $conn->query("SELECT * FROM products WHERE quantity > 0 ORDER BY created_at DESC LIMIT 6");

/* Categories */
$categories = $conn->query("SELECT DISTINCT category FROM products WHERE quantity > 0");
$catList = [];
while ($c = $categories->fetch_assoc()) $catList[] = $c['category'];

/* Total products */
$total = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity > 0")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AndreiSport Romania — Premium Sports Equipment</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Barlow:ital,wght@0,300;0,400;0,600;0,700;1,300&display=swap" rel="stylesheet">
    <style>
        /* =====================
           VARIABLES & RESET
        ===================== */
        :root {
            --gold:    #c9a84c;
            --gold-lt: #e8c97a;
            --dark:    #0a0a0a;
            --dark2:   #111111;
            --dark3:   #181818;
            --dark4:   #242424;
            --white:   #f5f5f0;
            --gray:    #888880;
            --red:     #c0392b;
        }

        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

        html { scroll-behavior: smooth; }

        body {
            background: var(--dark);
            color: var(--white);
            font-family: 'Barlow', sans-serif;
            font-weight: 400;
            overflow-x: hidden;
        }

        /* =====================
           NOISE OVERLAY
        ===================== */
        body::before {
            content: '';
            position: fixed; inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E");
            pointer-events: none;
            z-index: 9999;
            opacity: 0.35;
        }

        /* =====================
           NAVBAR
        ===================== */
        nav {
            position: fixed; top: 0; left: 0; right: 0;
            z-index: 1000;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 60px;
            height: 72px;
            background: rgba(10,10,10,0.85);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(201,168,76,0.15);
            transition: all 0.3s;
        }

        nav.scrolled {
            background: rgba(10,10,10,0.97);
            border-bottom-color: rgba(201,168,76,0.3);
        }

        .nav-logo {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 28px;
            letter-spacing: 3px;
            color: var(--white);
            text-decoration: none;
        }

        .nav-logo span { color: var(--gold); }

        .nav-links {
            display: flex; align-items: center; gap: 36px;
            list-style: none;
        }

        .nav-links a {
            color: rgba(245,245,240,0.7);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            transition: color 0.2s;
            position: relative;
        }

        .nav-links a::after {
            content: '';
            position: absolute; bottom: -4px; left: 0; right: 0;
            height: 1px; background: var(--gold);
            transform: scaleX(0); transition: transform 0.2s;
        }

        .nav-links a:hover { color: var(--white); }
        .nav-links a:hover::after { transform: scaleX(1); }

        .nav-cta {
            padding: 10px 24px;
            background: var(--gold);
            color: var(--dark) !important;
            border-radius: 2px;
            font-weight: 700 !important;
            letter-spacing: 1px;
            transition: background 0.2s, transform 0.2s !important;
        }

        .nav-cta:hover {
            background: var(--gold-lt) !important;
            transform: translateY(-1px);
        }

        .nav-cta::after { display: none !important; }

        /* =====================
           HERO — FIX OVERLAP
        ===================== */
        .hero {
            position: relative;
            height: 100vh; min-height: 700px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            overflow: hidden;
            padding-top: 72px;      /* navbar height */
            padding-bottom: 110px;  /* space for stats bar */
        }

        .hero-bg {
            position: absolute; inset: 0;
            background:
                linear-gradient(105deg, rgba(10,10,10,0.97) 0%, rgba(10,10,10,0.75) 50%, rgba(10,10,10,0.4) 100%),
                url("assets/images/romania-sports-bg.png") center/cover no-repeat;
        }

        .hero-stripe {
            position: absolute;
            top: 0; right: 180px;
            width: 3px; height: 100%;
            background: linear-gradient(to bottom, transparent, var(--gold), transparent);
            opacity: 0.4;
        }

        .hero-stripe-2 {
            position: absolute;
            top: 0; right: 200px;
            width: 1px; height: 100%;
            background: linear-gradient(to bottom, transparent, rgba(201,168,76,0.3), transparent);
        }

        .hero-content {
            position: relative; z-index: 2;
            padding: 0 60px;
            max-width: 780px;
            animation: heroIn 1s ease both;
        }

        @keyframes heroIn {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .hero-label {
            display: inline-flex; align-items: center; gap: 12px;
            font-size: 11px; font-weight: 700;
            letter-spacing: 3px; text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 24px;
            animation: heroIn 1s ease 0.1s both;
        }

        .hero-label::before {
            content: '';
            display: block; width: 40px; height: 1px;
            background: var(--gold);
        }

        .hero-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(60px, 9vw, 120px);
            line-height: 0.9;
            letter-spacing: 2px;
            margin-bottom: 24px;
            animation: heroIn 1s ease 0.2s both;
        }

        .hero-title span {
            display: block;
            color: transparent;
            -webkit-text-stroke: 1px rgba(245,245,240,0.35);
        }

        .hero-title em {
            display: block;
            font-style: normal;
            color: var(--gold);
        }

        .hero-sub {
            font-size: 16px; font-weight: 300; line-height: 1.7;
            color: rgba(245,245,240,0.65);
            max-width: 420px;
            margin-bottom: 36px;
            animation: heroIn 1s ease 0.3s both;
        }

        .hero-actions {
            display: flex; align-items: center; gap: 24px;
            animation: heroIn 1s ease 0.4s both;
        }

        .btn-primary {
            display: inline-flex; align-items: center; gap: 10px;
            padding: 16px 36px;
            background: var(--gold);
            color: var(--dark);
            font-weight: 700; font-size: 13px;
            letter-spacing: 1.5px; text-transform: uppercase;
            text-decoration: none; border-radius: 2px;
            transition: background 0.2s, transform 0.2s, box-shadow 0.2s;
        }

        .btn-primary:hover {
            background: var(--gold-lt);
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(201,168,76,0.3);
        }

        .btn-primary svg { width: 16px; height: 16px; }

        .btn-ghost {
            display: inline-flex; align-items: center; gap: 10px;
            padding: 16px 36px;
            background: transparent;
            color: var(--white);
            font-weight: 600; font-size: 13px;
            letter-spacing: 1.5px; text-transform: uppercase;
            text-decoration: none;
            border: 1px solid rgba(245,245,240,0.25);
            border-radius: 2px;
            transition: border-color 0.2s, background 0.2s;
        }

        .btn-ghost:hover {
            border-color: var(--gold);
            background: rgba(201,168,76,0.06);
        }

        .hero-stats {
            position: absolute; bottom: 40px; left: 60px;
            display: flex; gap: 48px;
            z-index: 2;
            animation: heroIn 1s ease 0.5s both;
        }

        .hero-stat-num {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 36px; line-height: 1;
            color: var(--gold);
        }

        .hero-stat-lbl {
            font-size: 11px; font-weight: 600;
            letter-spacing: 2px; text-transform: uppercase;
            color: rgba(245,245,240,0.45);
            margin-top: 4px;
        }

        .scroll-hint {
            position: absolute; bottom: 40px; right: 60px;
            display: flex; flex-direction: column; align-items: center; gap: 10px;
            z-index: 2;
            animation: heroIn 1s ease 0.6s both;
        }

        .scroll-hint span {
            font-size: 10px; letter-spacing: 3px; text-transform: uppercase;
            color: rgba(245,245,240,0.4);
            writing-mode: vertical-rl;
        }

        .scroll-line {
            width: 1px; height: 60px;
            background: linear-gradient(to bottom, var(--gold), transparent);
            animation: scrollPulse 2s ease-in-out infinite;
        }

        @keyframes scrollPulse {
            0%, 100% { opacity: 0.4; transform: scaleY(1); }
            50%       { opacity: 1;   transform: scaleY(1.1); }
        }

        /* =====================
           SECTION COMMON
        ===================== */
        section { padding: 100px 60px; }

        .section-label {
            display: inline-flex; align-items: center; gap: 12px;
            font-size: 11px; font-weight: 700;
            letter-spacing: 3px; text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 16px;
        }

        .section-label::before {
            content: '';
            display: block; width: 30px; height: 1px;
            background: var(--gold);
        }

        .section-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(42px, 6vw, 72px);
            line-height: 0.95;
            letter-spacing: 1px;
            margin-bottom: 16px;
        }

        .section-sub {
            font-size: 15px; font-weight: 300;
            color: rgba(245,245,240,0.5);
            max-width: 480px;
            line-height: 1.7;
        }

        /* =====================
           MARQUEE STRIP
        ===================== */
        .marquee-strip {
            background: var(--gold);
            padding: 14px 0;
            overflow: hidden;
        }

        .marquee-inner {
            display: flex; gap: 0;
            animation: marquee 20s linear infinite;
            width: max-content;
        }

        .marquee-item {
            display: flex; align-items: center; gap: 20px;
            padding: 0 30px;
            font-family: 'Bebas Neue', sans-serif;
            font-size: 15px; letter-spacing: 3px;
            color: var(--dark);
            white-space: nowrap;
        }

        .marquee-dot {
            width: 5px; height: 5px;
            border-radius: 50%;
            background: rgba(10,10,10,0.4);
            flex-shrink: 0;
        }

        @keyframes marquee {
            from { transform: translateX(0); }
            to   { transform: translateX(-50%); }
        }

        /* =====================
           CATEGORIES
        ===================== */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
            margin-top: 48px;
        }

        .cat-card {
            position: relative;
            padding: 28px 20px;
            background: var(--dark3);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 4px;
            text-align: center;
            text-decoration: none;
            color: var(--white);
            cursor: pointer;
            transition: border-color 0.3s, background 0.3s, transform 0.3s;
            overflow: hidden;
        }

        .cat-card::before {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(135deg, rgba(201,168,76,0.08), transparent);
            opacity: 0; transition: opacity 0.3s;
        }

        .cat-card:hover {
            border-color: rgba(201,168,76,0.4);
            background: var(--dark4);
            transform: translateY(-4px);
        }

        .cat-card:hover::before { opacity: 1; }

        .cat-icon {
            font-size: 36px; margin-bottom: 12px;
            display: block;
            transition: transform 0.3s;
        }

        .cat-card:hover .cat-icon { transform: scale(1.15); }

        .cat-name {
            font-size: 12px; font-weight: 700;
            letter-spacing: 2px; text-transform: uppercase;
            color: rgba(245,245,240,0.8);
        }

        .cat-count {
            font-size: 11px; color: var(--gold);
            margin-top: 4px;
        }

        /* =====================
           PRODUCTS GRID
        ===================== */
        .products-header {
            display: flex; align-items: flex-end; justify-content: space-between;
            margin-bottom: 48px;
        }

        .view-all {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--gold); font-size: 12px; font-weight: 700;
            letter-spacing: 2px; text-transform: uppercase;
            text-decoration: none;
            transition: gap 0.2s;
        }

        .view-all:hover { gap: 14px; }
        .view-all svg { width: 16px; height: 16px; }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2px;
        }

        .product-card {
            position: relative;
            aspect-ratio: 3/4;
            overflow: hidden;
            background: var(--dark3);
            cursor: pointer;
            text-decoration: none;
            color: var(--white);
        }

        .product-card:first-child {
            grid-row: span 2;
            aspect-ratio: auto;
        }

        .product-card img {
            width: 100%; height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease, filter 0.4s;
            filter: brightness(0.75);
        }

        .product-card:hover img {
            transform: scale(1.06);
            filter: brightness(0.6);
        }

        .product-card-overlay {
            position: absolute; inset: 0;
            background: linear-gradient(to top, rgba(10,10,10,0.9) 0%, rgba(10,10,10,0.2) 50%, transparent 100%);
        }

        .product-card-body {
            position: absolute; bottom: 0; left: 0; right: 0;
            padding: 28px 24px;
            transform: translateY(8px);
            transition: transform 0.3s;
        }

        .product-card:hover .product-card-body { transform: translateY(0); }

        .product-card-cat {
            font-size: 10px; font-weight: 700;
            letter-spacing: 2.5px; text-transform: uppercase;
            color: var(--gold); margin-bottom: 6px;
        }

        .product-card-name {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 22px; letter-spacing: 1px;
            line-height: 1.1; margin-bottom: 10px;
        }

        .product-card:first-child .product-card-name { font-size: 32px; }

        .product-card-price {
            font-size: 18px; font-weight: 700;
            color: var(--gold-lt);
        }

        .product-card-btn {
            display: inline-flex; align-items: center; gap: 8px;
            margin-top: 14px;
            padding: 9px 18px;
            background: var(--gold);
            color: var(--dark);
            font-size: 11px; font-weight: 700;
            letter-spacing: 1.5px; text-transform: uppercase;
            border-radius: 2px;
            opacity: 0; transform: translateY(6px);
            transition: opacity 0.3s, transform 0.3s;
        }

        .product-card:hover .product-card-btn {
            opacity: 1; transform: translateY(0);
        }

        .product-badge {
            position: absolute; top: 16px; left: 16px;
            padding: 5px 12px;
            background: var(--red);
            color: #fff; font-size: 10px; font-weight: 700;
            letter-spacing: 2px; text-transform: uppercase;
            border-radius: 2px;
        }

        .product-badge.new { background: var(--gold); color: var(--dark); }

        /* =====================
           BANNER CTA
        ===================== */
        .banner-cta {
            margin: 0 60px;
            position: relative;
            overflow: hidden;
            border-radius: 4px;
            background:
                linear-gradient(105deg, rgba(10,10,10,0.92) 0%, rgba(10,10,10,0.7) 60%, transparent 100%),
                url("assets/images/romania-sports-bg.png") center/cover;
            padding: 80px 80px;
            display: flex; align-items: center; justify-content: space-between;
            gap: 40px;
        }

        .banner-cta::before {
            content: '';
            position: absolute; top: 0; left: 0; bottom: 0;
            width: 4px;
            background: linear-gradient(to bottom, var(--gold), var(--gold-lt));
        }

        .banner-text .section-title { margin-bottom: 12px; }

        .banner-text p {
            font-size: 15px; font-weight: 300; line-height: 1.7;
            color: rgba(245,245,240,0.6);
            max-width: 400px;
        }

        .banner-actions { display: flex; flex-direction: column; gap: 12px; flex-shrink: 0; }

        /* =====================
           FEATURES
        ===================== */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1px;
            margin-top: 60px;
            background: rgba(255,255,255,0.06);
        }

        .feature-item {
            padding: 40px 32px;
            background: var(--dark2);
            transition: background 0.3s;
        }

        .feature-item:hover { background: var(--dark3); }

        .feature-icon {
            width: 48px; height: 48px;
            background: rgba(201,168,76,0.1);
            border: 1px solid rgba(201,168,76,0.25);
            border-radius: 4px;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 20px;
            color: var(--gold);
            transition: background 0.3s, border-color 0.3s;
        }

        .feature-icon svg { width: 22px; height: 22px; }

        .feature-item:hover .feature-icon {
            background: rgba(201,168,76,0.15);
            border-color: var(--gold);
        }

        .feature-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 20px; letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .feature-desc {
            font-size: 13px; font-weight: 300; line-height: 1.7;
            color: rgba(245,245,240,0.5);
        }

        /* =====================
           FOOTER
        ===================== */
        footer {
            border-top: 1px solid rgba(255,255,255,0.06);
            padding: 60px 60px 40px;
        }

        .footer-top {
            display: flex; justify-content: space-between; align-items: flex-start;
            gap: 60px; margin-bottom: 48px;
        }

        .footer-brand .nav-logo { font-size: 32px; display: block; margin-bottom: 16px; }

        .footer-brand p {
            font-size: 13px; font-weight: 300; line-height: 1.8;
            color: rgba(245,245,240,0.45);
            max-width: 260px;
        }

        .footer-col h4 {
            font-size: 11px; font-weight: 700;
            letter-spacing: 2.5px; text-transform: uppercase;
            color: var(--gold); margin-bottom: 20px;
        }

        .footer-col ul { list-style: none; }
        .footer-col ul li { margin-bottom: 10px; }

        .footer-col ul a {
            font-size: 13px; font-weight: 300;
            color: rgba(245,245,240,0.5);
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer-col ul a:hover { color: var(--white); }

        .footer-bottom {
            display: flex; align-items: center; justify-content: space-between;
            padding-top: 28px;
            border-top: 1px solid rgba(255,255,255,0.06);
            font-size: 12px;
            color: rgba(245,245,240,0.3);
        }

        .footer-bottom a { color: var(--gold); text-decoration: none; }

        /* =====================
           REVEAL ANIMATION
        ===================== */
        .reveal {
            opacity: 0; transform: translateY(24px);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }

        .reveal.visible { opacity: 1; transform: translateY(0); }

        /* =====================
           RESPONSIVE
        ===================== */
        @media (max-width: 900px) {
            nav { padding: 0 24px; }
            .nav-links { display: none; }

            section { padding: 70px 24px; }
            .hero { padding-bottom: 100px; }
            .hero-content { padding: 0 24px; }
            .hero-stats { left: 24px; bottom: 28px; gap: 28px; }
            .scroll-hint { display: none; }

            .products-grid { grid-template-columns: repeat(2, 1fr); }
            .product-card:first-child { grid-row: span 1; }

            .features-grid { grid-template-columns: repeat(2, 1fr); }

            .banner-cta { margin: 0 24px; padding: 48px 32px; flex-direction: column; }

            footer { padding: 48px 24px 32px; }
            .footer-top { flex-direction: column; gap: 36px; }
            .footer-bottom { flex-direction: column; gap: 12px; text-align: center; }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav id="navbar">
    <a href="index.php" class="nav-logo">Andrei<span>Sport</span></a>
    <ul class="nav-links">
        <li><a href="#products">Products</a></li>
        <li><a href="#categories">Categories</a></li>
        <li><a href="#about">About</a></li>
        <?php if ($loggedUser): ?>
            <li><a href="user/profile.php">👤 <?= htmlspecialchars($loggedUser['first_name']) ?></a></li>
            <li><a href="user/orders.php">My Orders</a></li>
            <li>
                <a href="cart.php" style="color:var(--gold)!important;">
                    🛒 Cart
                    <?php
                    $cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;
                    if ($cartCount > 0): ?>
                        <span style="background:var(--gold);color:var(--dark);border-radius:50%;width:18px;height:18px;display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="user/logout.php">Logout</a></li>
        <?php else: ?>
            <li><a href="user/login.php">Login</a></li>
            <li><a href="user/register.php">Register</a></li>
        <?php endif; ?>
        <li><a href="admin/gate.php" class="nav-cta">Admin</a></li>
    </ul>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-bg"></div>
    <div class="hero-stripe"></div>
    <div class="hero-stripe-2"></div>

    <div class="hero-content">
        <div class="hero-label">Premium Sports Equipment</div>

        <h1 class="hero-title">
            Performance
            <span>without</span>
            <em>Limits</em>
        </h1>

        <p class="hero-sub">
            Discover our collection of high-quality sports products —
            from football and basketball to athletics and winter sports.
        </p>

        <div class="hero-actions">
            <a href="#products" class="btn-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <path d="M16 10a4 4 0 01-8 0"/>
                </svg>
                Shop Now
            </a>
            <a href="#categories" class="btn-ghost">Explore</a>
        </div>
    </div>

    <div class="hero-stats">
        <div>
            <div class="hero-stat-num"><?= $total ?>+</div>
            <div class="hero-stat-lbl">Products</div>
        </div>
        <div>
            <div class="hero-stat-num"><?= count($catList) ?></div>
            <div class="hero-stat-lbl">Categories</div>
        </div>
        <div>
            <div class="hero-stat-num">100%</div>
            <div class="hero-stat-lbl">Original</div>
        </div>
    </div>

    <div class="scroll-hint">
        <div class="scroll-line"></div>
        <span>Scroll</span>
    </div>
</section>

<!-- MARQUEE -->
<div class="marquee-strip">
    <div class="marquee-inner">
        <?php
        $items = ['Football', 'Basketball', 'Tennis', 'Running', 'Fitness', 'Swimming', 'Cycling', 'Martial Arts', 'Volleyball', 'Rugby'];
        $repeat = array_merge($items, $items, $items, $items);
        foreach ($repeat as $item): ?>
            <div class="marquee-item">
                <span class="marquee-dot"></span>
                <?= htmlspecialchars($item) ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- CATEGORIES -->
<section id="categories">
    <div class="reveal">
        <div class="section-label">Categories</div>
        <h2 class="section-title">Find Your<br>Sport</h2>
        <p class="section-sub">Every sport has its needs. We cover them all.</p>
    </div>

    <?php
    $icons = ['Football'=>'⚽','Basketball'=>'🏀','Tennis'=>'🎾','Running'=>'👟','Fitness'=>'🏋️','Swimming'=>'🏊','Cycling'=>'🚴','Martial Arts'=>'🥋','Volleyball'=>'🏐','Rugby'=>'🏉','Golf'=>'⛳','Boxing'=>'🥊',
              'Fotbal'=>'⚽','Baschet'=>'🏀','Tenis'=>'🎾','Alergare'=>'👟','Înot'=>'🏊','Ciclism'=>'🚴','Arte Marțiale'=>'🥋','Volei'=>'🏐','Box'=>'🥊'];
    ?>

    <div class="categories-grid reveal">
        <?php foreach ($catList as $cat):
            $icon = $icons[$cat] ?? '🏅';
            $count = $conn->query("SELECT COUNT(*) as c FROM products WHERE category='".addslashes($cat)."' AND quantity>0")->fetch_assoc()['c'];
        ?>
        <a href="shop.php?category=<?= urlencode($cat) ?>" class="cat-card">
            <span class="cat-icon"><?= $icon ?></span>
            <div class="cat-name"><?= htmlspecialchars($cat) ?></div>
            <div class="cat-count"><?= $count ?> products</div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- FEATURED PRODUCTS -->
<section id="products" style="padding-top:0;">
    <div class="products-header reveal">
        <div>
            <div class="section-label">Collection</div>
            <h2 class="section-title">Latest<br>Products</h2>
        </div>
        <a href="shop.php" class="view-all">
            View All
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="M5 12h14M12 5l7 7-7 7"/>
            </svg>
        </a>
    </div>

    <div class="products-grid reveal">
        <?php
        $featured->data_seek(0);
        $index = 0;
        while ($p = $featured->fetch_assoc()):
            $isNew = (strtotime($p['created_at']) > strtotime('-30 days'));
        ?>
        <a href="product.php?id=<?= $p['id'] ?>" class="product-card">
            <img src="uploads/products/<?= htmlspecialchars($p['main_image']) ?>" alt="<?= htmlspecialchars($p['title']) ?>">
            <div class="product-card-overlay"></div>

            <?php if ($isNew && $index < 2): ?>
                <div class="product-badge new">New</div>
            <?php elseif ($p['quantity'] <= 2): ?>
                <div class="product-badge">Limited Stock</div>
            <?php endif; ?>

            <div class="product-card-body">
                <div class="product-card-cat"><?= htmlspecialchars($p['category']) ?></div>
                <div class="product-card-name"><?= htmlspecialchars($p['title']) ?></div>
                <div class="product-card-price">€<?= number_format($p['price'], 2) ?></div>
                <div class="product-card-btn">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                    View Product
                </div>
            </div>
        </a>
        <?php $index++; endwhile; ?>
    </div>
</section>

<!-- BANNER CTA -->
<div class="banner-cta reveal" id="about">
    <div class="banner-text">
        <div class="section-label">Why Us</div>
        <h2 class="section-title">Guaranteed<br>Quality</h2>
        <p>All our products are 100% authentic, sourced directly from authorized manufacturers.
        Fast delivery across Romania and a full warranty on every product.</p>
    </div>
    <div class="banner-actions">
        <a href="shop.php" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/>
                <line x1="3" y1="6" x2="21" y2="6"/>
            </svg>
            Order Now
        </a>
        <a href="#" class="btn-ghost">Contact Us</a>
    </div>
</div>

<!-- FEATURES -->
<section style="padding-bottom: 0;">
    <div class="features-grid reveal">
        <div class="feature-item">
            <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="1" y="3" width="15" height="13" rx="2"/>
                    <path d="M16 8h4l3 5v3h-7V8zM5.5 21a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM18.5 21a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"/>
                </svg>
            </div>
            <div class="feature-title">Fast Delivery</div>
            <p class="feature-desc">Shipping within 24–48h across Romania. Free on orders over €100.</p>
        </div>
        <div class="feature-item">
            <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
            </div>
            <div class="feature-title">100% Authentic</div>
            <p class="feature-desc">Genuine products with a full warranty certificate from official manufacturers.</p>
        </div>
        <div class="feature-item">
            <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
                </svg>
            </div>
            <div class="feature-title">24/7 Support</div>
            <p class="feature-desc">Our team is available around the clock for any question or issue you may have.</p>
        </div>
        <div class="feature-item">
            <div class="feature-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/>
                    <polyline points="17 6 23 6 23 12"/>
                </svg>
            </div>
            <div class="feature-title">Best Prices</div>
            <p class="feature-desc">The most competitive prices on the market, with weekly deals and exclusive offers.</p>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer>
    <div class="footer-top">
        <div class="footer-brand">
            <a href="index.php" class="nav-logo">Andrei<span>Sport</span></a>
            <p>Premium sports equipment for maximum performance. Delivering the passion for sport across Romania.</p>
        </div>

        <div class="footer-col">
            <h4>Products</h4>
            <ul>
                <?php foreach (array_slice($catList, 0, 5) as $cat): ?>
                <li><a href="shop.php?category=<?= urlencode($cat) ?>"><?= htmlspecialchars($cat) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Company</h4>
            <ul>
                <li><a href="#">About Us</a></li>
                <li><a href="#">Contact</a></li>
                <li><a href="#">Terms & Conditions</a></li>
                <li><a href="#">Privacy Policy</a></li>
                <li><a href="admin/gate.php">Admin</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Contact</h4>
            <ul>
                <li><a href="mailto:razvanandreiflorea@yahoo.com">razvanandreiflorea@yahoo.com</a></li>
                <li><a href="tel:+40723525996">+40 723 525 996</a></li>
                <li><a href="#">Dobrogostea Village, Merisani, Arges County, Romania</a></li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <span>© <?= date('Y') ?> AndreiSport Romania. All rights reserved.</span>
        <span>Built with <span style="color:var(--gold)">♥</span> for athletes</span>
    </div>
</footer>

<script>
/* Navbar scroll */
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', function() {
    navbar.classList.toggle('scrolled', window.scrollY > 50);
});

/* Reveal on scroll */
const reveals = document.querySelectorAll('.reveal');
const observer = new IntersectionObserver(function(entries) {
    entries.forEach(function(entry, i) {
        if (entry.isIntersecting) {
            setTimeout(function() {
                entry.target.classList.add('visible');
            }, i * 80);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1 });

reveals.forEach(function(el) { observer.observe(el); });
</script>

</body>
</html>