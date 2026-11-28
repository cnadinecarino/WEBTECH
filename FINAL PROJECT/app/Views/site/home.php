<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= $menuOnly ? 'The menu' : 'Espresso, matcha & croffles' ?> · CAFE!N</title>
    <meta name="description" content="Espresso, matcha, croffles — made for the moment. Find CAFE!N on Visayan Avenue, Diliman, Quezon City.">
    <meta name="theme-color" content="#f7f4ee">
    <meta property="og:title" content="CAFE!N · Coffee, matcha &amp; croffles">
    <meta property="og:description" content="Espresso, matcha, croffles — made for the moment.">
    <meta property="og:image" content="<?= base_url('assets/media/user-cup-croffle.jpg') ?>">
    <link rel="icon" href="<?= base_url('assets/logo-cup.png') ?>" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,700;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/site.css') ?>?v=4">
    <script src="<?= base_url('assets/site.js') ?>?v=4" defer></script>
</head>
<body class="cafe-site <?= $menuOnly ? 'menu-page' : '' ?>">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
    <div class="header-inner wrap">
        <a class="wordmark" href="<?= site_url() ?>" aria-label="CAFE!N home">
            <img class="cup-logo" src="<?= base_url('assets/logo-cup.png') ?>" alt="" aria-hidden="true" width="40" height="40">
            <span class="wordmark-text">CAFE!N</span>
        </a>
        <button class="nav-toggle" aria-label="Open navigation" aria-expanded="false" aria-controls="site-nav"><?= icon('menu') ?></button>
        <nav id="site-nav" class="site-nav" aria-label="Main navigation">
            <a href="<?= site_url('/#menu') ?>">Menu</a>
            <a href="<?= site_url('/#inside') ?>">Inside</a>
            <a href="<?= site_url('/#visit') ?>">Find us</a>
            <a class="nav-admin" href="<?= site_url('login') ?>">Staff <?= icon('external') ?></a>
        </nav>
    </div>
</header>
<main id="main">
<?php if ($menuOnly): ?><h1 class="sr-only">CAFE!N full menu</h1><?php endif ?>
<?php if (!$menuOnly): ?>
    <section class="hero" aria-labelledby="hero-title">
        <div class="wrap hero-inner">
            <div class="hero-copy">
                <p class="location-line">ABCTech</p>
                <h1 id="hero-title">Coffee.<br>Matcha.<br>Croffles.<br><span>Made for<br>the moment.</span></h1>
                <div class="hero-actions">
                    <a class="button" href="#menu">Explore the menu <?= icon('arrow') ?></a>
                    <a class="text-link" href="<?= esc($cafe->maps) ?>" target="_blank" rel="noopener">Get directions <?= icon('external') ?></a>
                </div>
                <a class="hero-address" href="#visit"><?= icon('pin') ?><span><?= esc($cafe->address) ?><br>Quezon City</span></a>
            </div>
            <div class="film-mat" id="inside">
                <div class="film-screen">
                    <video id="cafe-film" autoplay muted loop playsinline preload="auto"
                        poster="<?= base_url('assets/media/barista-matcha.jpg') ?>"
                        aria-label="A look inside CAFE!N">
                        <source src="<?= base_url('assets/media/cafein-film.mp4') ?>" type="video/mp4">
                    </video>
                    <div class="film-controls">
                        <button class="film-btn" id="film-pause" aria-label="Pause video" type="button">
                            <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                        </button>
                        <button class="film-btn" id="film-mute" aria-label="Unmute video" type="button">
                            <svg id="icon-muted" viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><path d="M16.5 12A4.5 4.5 0 0014 7.97v2.21l2.45 2.45c.03-.2.05-.41.05-.63zm2.5 0c0 .94-.2 1.82-.54 2.64l1.51 1.51A8.796 8.796 0 0021 12c0-4.28-3-7.86-7-8.77v2.06c2.89.86 5 3.54 5 6.71zM4.27 3L3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25c-.67.52-1.42.93-2.25 1.18v2.06A8.99 8.99 0 0017.73 18l2 2 1.27-1.27L4.27 3zM12 4L9.91 6.09 12 8.18V4z"/></svg>
                            <svg id="icon-unmuted" viewBox="0 0 24 24" fill="currentColor" width="18" height="18" style="display:none"><path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3A4.5 4.5 0 0014 7.97v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z"/></svg>
                        </button>
                    </div>
                    <div class="film-label-overlay"><span>CAFE!N</span></div>
                </div>
            </div>
        </div>
    </section>
    <div class="hero-bottom wrap"><span>Coffee, matcha &amp; something sweet.</span><a href="#menu" aria-label="Scroll to the menu">Take your pick <?= icon('arrow') ?></a></div>
<?php endif ?>

    <section class="menu-section" id="menu" aria-labelledby="menu-title">
        <div class="wrap">
            <div class="menu-header">
                <div>
                    <h2 id="menu-title"><?= $menuOnly ? 'The whole menu.' : 'What are you<br>having?' ?></h2>
                    <p class="section-intro">Your usual, or something new.</p>
                </div>
                <?php if (!$menuOnly): ?>
                <a class="text-link" id="full-menu-link" href="<?= site_url('menu') ?>">Full menu <?= icon('external') ?></a>
                <?php endif ?>
            </div>
            <div class="menu-layout-new">
                <aside class="menu-sidebar">
                    <?php foreach ($catalog['categories'] as $index => $category): ?>
                    <button type="button" class="sidebar-cat" data-category="<?= esc($category) ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"><?= esc($category) ?></button>
                    <?php endforeach ?>
                </aside>
                <div class="menu-content-area">
                    <div class="menu-search-wrap">
                        <input type="search" id="menu-search" class="menu-search" placeholder="Search menu…" aria-label="Search menu items">
                    </div>
                    <div id="menu-list" class="menu-grid" aria-live="polite" data-full="<?= $menuOnly ? 'true' : 'false' ?>"></div>
                    <noscript><p><a class="text-link" href="<?= base_url('assets/media/official-menu.png') ?>">View our printed menu <?= icon('external') ?></a></p></noscript>
                    <div class="menu-footer-links">
                        <a class="quiet-link" href="<?= base_url('assets/media/official-menu.png') ?>" target="_blank" rel="noopener">Printed menu <?= icon('external') ?></a>
                        <p class="menu-note">Prices in Philippine pesos. Ask at the counter about customizations and allergens.</p>
                    </div>
                </div>
            </div>
        </div>
        <?php if ($menuOnly): ?>
        <div class="wrap customs">
            <h3>Make it yours.</h3>
            <div class="customs-list">
                <?php foreach ($catalog['customs'] as $custom): ?>
                <span><?= esc($custom['name']) ?> <strong>+<?= peso($custom['price']) ?></strong></span>
                <?php endforeach ?>
            </div>
        </div>
        <?php endif ?>
    </section>

<?php if (!$menuOnly): ?>
    <section class="reviews-section" id="reviews" aria-labelledby="reviews-title">
        <div class="wrap">
            <div class="reviews-header">
                <h2 id="reviews-title">A little word<br>of mouth.</h2>
                <div class="reviews-header-right">
                    <p>See what others are saying about their time at CAFE!N.</p>
                    <a class="text-link" href="<?= esc($cafe->reviews) ?>" target="_blank" rel="noopener">Read all reviews on Google <?= icon('external') ?></a>
                </div>
            </div>

            <div class="reviews-gallery">
                <figure class="reviews-photo reviews-photo-tall">
                    <img src="<?= base_url('assets/media/user-cafe-interior.jpg') ?>" alt="Warm woven pendant lights inside CAFE!N at night" width="1080" height="1920" loading="lazy">
                </figure>
                <div class="reviews-cards-col">
                    <?php if ($reviews): ?>
                    <?php foreach ($reviews as $review): ?>
                    <figure class="review-card">
                        <div class="review-card-top">
                            <div class="reviewer-avatar"><?= esc(mb_strtoupper(mb_substr($review['author'], 0, 1))) ?></div>
                            <div class="reviewer-info">
                                <strong><?= esc($review['author']) ?></strong>
                                <span><?= esc($review['author_detail'] ?? '') ?></span>
                            </div>
                            <div class="review-stars" aria-label="<?= (int)($review['rating'] ?? 5) ?> stars">
                                <?php for ($i = 0; $i < 5; $i++): ?><svg width="14" height="14" viewBox="0 0 24 24" fill="<?= $i < ($review['rating'] ?? 5) ? '#F4A023' : '#e0e0e0' ?>"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><?php endfor ?>
                            </div>
                        </div>
                        <blockquote class="review-text">"<?= esc($review['text']) ?>"</blockquote>
                        <?php if (!empty($review['meta'])): ?>
                        <p class="review-meta"><?= esc($review['meta']) ?></p>
                        <?php endif ?>
                        <figcaption class="review-footer">
                            <span><?= esc($review['time'] ?? '') ?></span>
                            <a href="<?= esc($review['source']) ?>" target="_blank" rel="noopener">Google review <?= icon('external') ?></a>
                        </figcaption>
                    </figure>
                    <?php endforeach ?>
                    <?php endif ?>
                    <figure class="reviews-photo reviews-photo-inline">
                        <img src="<?= base_url('assets/media/user-cafe-couch.jpg') ?>" alt="Cozy couch seating area inside CAFE!N" width="768" height="1024" loading="lazy">
                    </figure>
                </div>
            </div>

            <div class="gallery-footer">
                <span>Come find your corner.</span>
                <a class="quiet-link" href="<?= esc($cafe->facebook) ?>" target="_blank" rel="noopener">More on Facebook <?= icon('external') ?></a>
            </div>
        </div>
    </section>

    <section class="visit-section" id="visit" aria-labelledby="visit-title">
        <div class="wrap visit-layout">
            <div class="visit-image">
                <img src="<?= base_url('assets/media/user-flatlay.jpg') ?>" alt="Matcha, iced latte and an Oreo croffle at CAFE!N" width="768" height="768" loading="lazy">
            </div>
            <div class="visit-copy">
                <h2 id="visit-title">Drop in.<br>Stay a<br>while.</h2>
                <address><?= esc($cafe->address) ?><br><?= esc($cafe->city) ?></address>
                <?php if ($cafe->hours): ?><p><?= esc($cafe->hours) ?></p><?php endif ?>
                <div class="hero-actions">
                    <a class="button" href="<?= esc($cafe->maps) ?>" target="_blank" rel="noopener">Get directions <?= icon('external') ?></a>
                    <a class="text-link" href="<?= esc($cafe->facebook) ?>" target="_blank" rel="noopener">Facebook <?= icon('external') ?></a>
                </div>
                <a class="quiet-link phone-link" href="tel:+639165136582"><?= esc($cafe->phone) ?></a>
            </div>
        </div>
    </section>
<?php endif ?>
</main>

<footer class="site-footer">
    <div class="wrap footer-inner">
        <div class="footer-brand">
            <a class="wordmark footer-wordmark" href="<?= site_url() ?>">
                <img class="cup-logo cup-logo-footer" src="<?= base_url('assets/logo-cup.png') ?>" alt="" aria-hidden="true" width="36" height="36">
                <span class="wordmark-text">CAFE!N</span>
            </a>
            <p class="footer-tagline">Espresso, matcha &amp; croffles<br>made for the moment.</p>
            <address class="footer-address"><?= esc($cafe->address) ?><br><?= esc($cafe->city) ?></address>
            <a class="footer-phone" href="tel:+639165136582"><?= esc($cafe->phone) ?></a>
        </div>
        <div class="footer-links">
            <h3>Explore</h3>
            <nav aria-label="Footer navigation">
                <a href="<?= site_url('/#menu') ?>">Menu</a>
                <a href="<?= site_url('/#inside') ?>">Inside the cafe</a>
                <a href="<?= site_url('/#visit') ?>">Find us</a>
                <a href="<?= site_url('menu') ?>">Full menu</a>
            </nav>
        </div>
        <div class="footer-social">
            <h3>Connect</h3>
            <nav aria-label="Social links">
                <a href="<?= esc($cafe->facebook) ?>" target="_blank" rel="noopener">Facebook <?= icon('external') ?></a>
                <a href="<?= esc($cafe->maps) ?>" target="_blank" rel="noopener">Google Maps <?= icon('external') ?></a>
                <a href="<?= esc($cafe->reviews) ?>" target="_blank" rel="noopener">Reviews <?= icon('external') ?></a>
                <a href="<?= site_url('login') ?>">Staff sign in <?= icon('external') ?></a>
            </nav>
        </div>
    </div>
    <div class="footer-bar wrap">
        <span>© <?= date('Y') ?> CAFE!N · Quezon City</span>
        <span>All prices in Philippine pesos</span>
    </div>
</footer>

<script type="application/json" id="menu-data"><?= json_encode($catalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script>
(function(){
    var video = document.getElementById('cafe-film');
    var pauseBtn = document.getElementById('film-pause');
    var muteBtn = document.getElementById('film-mute');
    if (!video) return;
    var playIcon = '<svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><path d="M8 5v14l11-7z"/></svg>';
    var pauseIcon = '<svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>';
    pauseBtn?.addEventListener('click', function() {
        if (video.paused) { video.play(); pauseBtn.innerHTML = pauseIcon; pauseBtn.setAttribute('aria-label','Pause video'); }
        else { video.pause(); pauseBtn.innerHTML = playIcon; pauseBtn.setAttribute('aria-label','Play video'); }
    });
    muteBtn?.addEventListener('click', function() {
        video.muted = !video.muted;
        document.getElementById('icon-muted').style.display = video.muted ? '' : 'none';
        document.getElementById('icon-unmuted').style.display = video.muted ? 'none' : '';
        muteBtn.setAttribute('aria-label', video.muted ? 'Unmute video' : 'Mute video');
    });
})();
</script>
</body>
</html>
