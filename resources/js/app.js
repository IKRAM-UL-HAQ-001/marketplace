const API = '/api/v1';
const FALLBACK_IMAGE = '/images/products/fallback.png';
const CITIES = [
    { name: 'Karachi', area: 'DHA', lat: 24.8607, lng: 67.0011 },
    { name: 'Lahore', area: 'Gulberg', lat: 31.5204, lng: 74.3587 },
    { name: 'Islamabad', area: 'F-7', lat: 33.6844, lng: 73.0479 },
    { name: 'Rawalpindi', area: 'Saddar', lat: 33.5651, lng: 73.0169 },
    { name: 'Faisalabad', area: 'D Ground', lat: 31.4504, lng: 73.135 },
    { name: 'Peshawar', area: 'Hayatabad', lat: 34.0151, lng: 71.5249 },
    { name: 'Quetta', area: 'Jinnah Town', lat: 30.1798, lng: 66.975 },
    { name: 'Multan', area: 'Cantt', lat: 30.1575, lng: 71.5249 },
];
const CONDITIONS = [
    ['new', 'New'], ['like_new', 'Like new'], ['good', 'Good'], ['fair', 'Fair'], ['for_parts', 'For parts'],
];
const STATUS_LABELS = { active: 'Active', pending: 'In review', sold: 'Sold', draft: 'Draft', rejected: 'Needs changes' };
const state = {
    user: null,
    categories: [], favorites: new Set(), location: JSON.parse(localStorage.getItem('remarket_location') || 'null') || CITIES[0],
    unreadMessages: 0, unreadNotifications: 0, chatTimer: null, installPrompt: null,
    realtimeConversation: null, realtimeChannel: null, firebaseMessaging: null,
    sellStep: 1, sellData: {}, sellFiles: [],
};

const app = document.querySelector('#app');
const toastRegion = document.querySelector('#toast-region');
const runtimeConfig = window.__REMARKET_CONFIG__ || {};
const esc = (value = '') => String(value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
const money = (value) => new Intl.NumberFormat('en-PK', { style: 'currency', currency: 'PKR', maximumFractionDigits: 0 }).format(Number(value || 0));
const dateLabel = (value) => value ? new Intl.DateTimeFormat('en-PK', { dateStyle: 'medium' }).format(new Date(value)) : '';
const timeLabel = (value) => value ? new Intl.DateTimeFormat('en-PK', { hour: 'numeric', minute: '2-digit' }).format(new Date(value)) : '';
const icon = (symbol, extra = '') => `<span class="icon ${extra}" aria-hidden="true">${symbol}</span>`;
const categoryById = (id) => state.categories.find((category) => String(category.id) === String(id));
const categoryLabel = (product) => categoryById(product.categoryId)?.name || 'Marketplace find';
const avatar = (person, size = '') => `<span class="avatar ${size}">${person?.avatar ? `<img src="${esc(person.avatar)}" alt="">` : esc((person?.name || 'R').slice(0, 1).toUpperCase())}</span>`;
const getImage = (product) => product?.images?.[0] || product?.image || FALLBACK_IMAGE;
const csrfToken = () => {
    const entry = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='));
    return entry ? decodeURIComponent(entry.slice('XSRF-TOKEN='.length)) : '';
};

function imageSource(src) {
    if (!src) return FALLBACK_IMAGE;
    if (/^(?:https?:|blob:|\/)/i.test(src)) return src;
    return `${String(runtimeConfig.imageBaseUrl || '/storage/').replace(/\/$/, '')}/${src}`;
}

function toast(message, kind = 'success') {
    const node = document.createElement('div');
    node.className = `toast toast-${kind}`;
    node.textContent = message;
    toastRegion.append(node);
    setTimeout(() => node.remove(), 3600);
}

async function api(path, options = {}) {
    const method = String(options.method || 'GET').toUpperCase();
    const headers = { Accept: 'application/json', ...(options.headers || {}) };
    let body = options.body;
    if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
        if (!csrfToken()) {
            await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
        }
        const token = csrfToken();
        if (token) headers['X-XSRF-TOKEN'] = token;
    }
    if (body && !(body instanceof FormData) && typeof body !== 'string') {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify(body);
    }
    const response = await fetch(`${API}${path}`, { ...options, method, credentials: 'same-origin', headers, body });
    if (response.status === 204) return null;
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) {
        if (response.status === 401 && state.user && path !== '/login') signOut(false);
        const firstError = payload.errors ? Object.values(payload.errors).flat()[0] : null;
        throw new Error(firstError || payload.message || 'Something went wrong. Please try again.');
    }
    return payload;
}

function unwrap(value) {
    if (value?.data && !Array.isArray(value.data) && value.data.data) return value.data.data;
    if (value?.data && !Array.isArray(value.data) && value.data.id) return value.data;
    return value?.data ?? value;
}

function requireAuth() {
    if (state.user) return true;
    toast('Sign in to use this feature.', 'info');
    navigate('/login');
    return false;
}

function saveLocation(location) {
    state.location = location;
    localStorage.setItem('remarket_location', JSON.stringify(location));
}

function setSession(payload) {
    state.user = payload.user;
    loadBadges();
}

function signOut(notify = true) {
    const wasAuthenticated = Boolean(state.user);
    state.user = null;
    if (wasAuthenticated) {
        const deviceToken = localStorage.getItem('remarket_fcm_token');
        if (deviceToken) api('/devices/token', { method: 'DELETE', body: { token: deviceToken } }).catch(() => {});
        api('/logout', { method: 'POST' }).catch(() => {});
    }
    state.favorites.clear();
    localStorage.removeItem('remarket_token');
    localStorage.removeItem('remarket_user');
    if (notify) toast('You have signed out.');
    navigate('/home');
}

async function loadBadges() {
    if (!state.user) return;
    try {
        const [chats, notifications] = await Promise.all([api('/conversations'), api('/notifications')]);
        state.unreadMessages = (chats.data || []).reduce((total, chat) => total + Number(chat.unreadCount || 0), 0);
        state.unreadNotifications = (notifications.data || []).filter((item) => !item.isRead).length;
        updateBadgeNodes();
    } catch { /* The page remains usable if a badge request is temporarily unavailable. */ }
}

function updateBadgeNodes() {
    document.querySelectorAll('[data-badge="messages"]').forEach((node) => node.textContent = state.unreadMessages ? String(state.unreadMessages) : '');
    document.querySelectorAll('[data-badge="notifications"]').forEach((node) => node.textContent = state.unreadNotifications ? String(state.unreadNotifications) : '');
}

function navigate(path, replace = false) {
    clearInterval(state.chatTimer);
    if (state.realtimeConversation && window.Echo) window.Echo.leave(`conversation.${state.realtimeConversation}`);
    state.realtimeConversation = null;
    state.realtimeChannel = null;
    if (replace) history.replaceState({}, '', path);
    else history.pushState({}, '', path);
    window.scrollTo({ top: 0, behavior: 'instant' });
    render();
}

function routeLink(path, label, klass = '') {
    return `<a class="${klass}" href="${esc(path)}" data-route="${esc(path)}">${label}</a>`;
}

function imageMarkup(src, alt = '', klass = '') {
    return `<img class="${klass}" src="${esc(imageSource(src))}" alt="${esc(alt)}" loading="lazy">`;
}

function renderHeader(path) {
    const active = (name) => path.startsWith(name) ? 'is-active' : '';
    const location = `${esc(state.location.city)}, ${esc(state.location.area || '')}`;
    return `<header class="site-header">
      <div class="header-main container">
        ${routeLink('/home', `<span class="brand-mark">R</span><span class="brand-copy"><strong>ReMarket</strong><small>Buy smart. Sell easy.</small></span>`, 'brand')}
        <button class="location-pill" data-route="/location" aria-label="Choose location">${icon('⌖')}<span><small>Delivering around</small><strong>${location}</strong></span><span class="chevron">⌄</span></button>
        <form class="header-search" data-form="search"><label class="sr-only" for="header-search">Search marketplace</label>${icon('⌕')}<input id="header-search" name="q" placeholder="Search for anything" autocomplete="off"><button aria-label="Search">Search</button></form>
        <div class="header-actions">
          ${routeLink('/favorites', `${icon('♡')}<span>Saved</span>`, `header-icon ${active('/favorites')}`)}
          ${routeLink('/chats', `${icon('▤')}<span>Messages</span><b class="count-badge" data-badge="messages"></b>`, `header-icon ${active('/chats')}`)}
          ${routeLink('/notifications', `${icon('♧')}<span>Alerts</span><b class="count-badge" data-badge="notifications"></b>`, `header-icon ${active('/notifications')}`)}
          ${state.user ? routeLink('/profile', `${avatar(state.user)}<span>${esc(state.user.name.split(' ')[0])}</span>`, 'profile-shortcut') : routeLink('/login', 'Sign in', 'signin-link')}
          <button class="button button-primary sell-header" data-route="/sell">${icon('+')} Sell an item</button>
        </div>
      </div>
      <nav class="subnav"><div class="container subnav-inner">
        ${routeLink('/home', 'Home', active('/home'))}${routeLink('/explore', 'Explore', active('/explore') || active('/search'))}${routeLink('/categories', 'Categories', active('/categories') || active('/category'))}${routeLink('/my-listings', 'My listings', active('/my-listings'))}
        <span class="subnav-spacer"></span>${routeLink('/settings', 'Help & settings', active('/settings'))}
      </div></nav>
    </header>`;
}

function renderMobileNav(path) {
    const tabs = [['/home', '⌂', 'Home'], ['/explore', '⌕', 'Explore'], ['/sell', '+', 'Sell'], ['/chats', '▤', 'Chats'], ['/profile', '◉', 'You']];
    return `<nav class="mobile-nav">${tabs.map(([url, symbol, label]) => `<a href="${url}" data-route="${url}" class="${path.startsWith(url) ? 'is-active' : ''}"><span>${symbol}${label === 'Chats' && state.unreadMessages ? `<b class="mobile-badge">${state.unreadMessages}</b>` : ''}</span><small>${label}</small></a>`).join('')}</nav>`;
}

function renderShell(content, path = location.pathname) {
    app.innerHTML = `${renderHeader(path)}<main class="page-content">${content}</main>${renderMobileNav(path)}<footer class="site-footer"><div class="container footer-inner"><span>© ${new Date().getFullYear()} ReMarket</span><span>A better second life for good things.</span>${routeLink('/settings', 'Safety tips & support')}</div></footer>`;
    updateBadgeNodes();
}

function pageHeading(eyebrow, title, description = '', action = '') {
    return `<div class="page-heading"><div><span class="eyebrow">${esc(eyebrow)}</span><h1>${esc(title)}</h1>${description ? `<p>${esc(description)}</p>` : ''}</div>${action}</div>`;
}

function emptyState(symbol, title, text, button = '') {
    return `<div class="empty-state"><div class="empty-art">${symbol}</div><h3>${esc(title)}</h3><p>${esc(text)}</p>${button}</div>`;
}

function renderProductCard(product, showLocation = true) {
    const isSaved = state.favorites.has(String(product.id));
    return `<article class="product-card">
      <div class="product-photo" data-route="/product/${esc(product.id)}">${imageMarkup(getImage(product), product.title)}<span class="condition-chip">${esc((CONDITIONS.find(([key]) => key === product.condition) || [null, product.condition])[1] || '')}</span><button class="save-button ${isSaved ? 'saved' : ''}" data-action="favorite" data-id="${esc(product.id)}" aria-label="${isSaved ? 'Remove saved listing' : 'Save listing'}">${isSaved ? '♥' : '♡'}</button></div>
      <div class="product-info">${routeLink(`/product/${esc(product.id)}`, `<span class="product-category">${esc(categoryLabel(product))}</span><h3>${esc(product.title)}</h3>`, 'product-title')}
        <div class="price-row"><strong>${money(product.price)}</strong>${product.originalPrice ? `<del>${money(product.originalPrice)}</del>` : ''}</div>
        <div class="product-meta">${showLocation ? `${icon('⌖')} ${esc(product.area)}, ${esc(product.city)}` : `${icon('◷')} ${dateLabel(product.createdAt)}`}<span>${product.isNegotiable ? 'Negotiable' : ''}</span></div>
      </div>
    </article>`;
}

function productGrid(products, showLocation = true, layout = 'grid') {
    if (!products.length) return emptyState('⌕', 'Nothing here yet', 'Try a different search or check back soon.', `<button class="button button-outline" data-route="/explore">Explore all listings</button>`);
    return `<div class="product-grid ${layout === 'list' ? 'list-layout' : ''}">${products.map((product) => renderProductCard(product, showLocation)).join('')}</div>`;
}

function renderWelcome() {
    return `<section class="welcome-page"><div class="welcome-panel container"><div class="welcome-copy"><span class="eyebrow">THE LOCAL MARKETPLACE</span><h1>Good finds.<br><em>Closer to home.</em></h1><p>Discover pre-loved pieces from people in your neighborhood. Sell what you no longer need and make room for something new.</p><div class="welcome-actions"><button class="button button-primary button-large" data-route="/home">Explore the marketplace <span>→</span></button><button class="button button-quiet" data-route="/register">Create an account</button><button class="welcome-how" data-route="/onboarding">See how ReMarket works</button></div><div class="welcome-proof"><span class="proof-dot">✓</span><span>Local listings</span><span class="proof-dot">✓</span><span>Talk directly with sellers</span></div></div><div class="welcome-art"><div class="welcome-image-card">${imageMarkup('/images/onboarding/slide_1.png', 'A new life for things you love')}<span class="art-caption"><b>Find your next favorite</b><small>Thoughtful finds, right nearby</small></span></div><div class="floating-note note-top">↗ &nbsp; One person’s extra<br><b>is your next favorite.</b></div><div class="floating-note note-bottom">✦ &nbsp; Better finds, less waste</div><div class="art-orbit orbit-one"></div><div class="art-orbit orbit-two"></div></div></div></section>
      <section class="welcome-bottom container"><span>BUY WITH CONFIDENCE</span><strong>Meet your neighbors</strong><strong>Ask questions directly</strong><strong>Shop close to home</strong></section>`;
}

function renderHome(products) {
    const roots = state.categories.filter((category) => !category.parentId).slice(0, 8);
    return `<section class="home-hero"><div class="container hero-layout"><div class="hero-copy"><span class="eyebrow">A SECOND LIFE STARTS HERE</span><h1>Find a little<br><em>something good.</em></h1><p>Shop the things your neighbors are ready to pass on.</p><form class="hero-search" data-form="search"><span>⌕</span><input name="q" placeholder="What are you looking for?" aria-label="Search listings"><button class="button button-primary">Search</button></form><div class="popular-search">Popular: ${['Phones', 'Furniture', 'Bikes'].map((term) => `<button data-search="${term}">${term}</button>`).join(' · ')}</div></div><div class="hero-visual"><div class="hero-blob"></div>${imageMarkup('/images/onboarding/slide_2.png', 'Find pre-loved items in your city', 'hero-image')}<div class="hero-sticker"><b>Good stuff.</b><br>Good neighbors.</div><span class="hero-spark spark-one">✳</span><span class="hero-spark spark-two">✦</span></div></div></section>
      <section class="container section-block"><div class="section-heading"><div><span class="eyebrow">BROWSE BY DEPARTMENT</span><h2>What are you looking for?</h2></div>${routeLink('/categories', 'See all categories →', 'text-link')}</div><div class="category-strip">${roots.length ? roots.map((category, index) => `<a class="category-tile tile-${index % 6}" href="/category/${esc(category.slug)}" data-route="/category/${esc(category.slug)}"><span>${categoryIcon(category.icon)}</span><b>${esc(category.name)}</b></a>`).join('') : `<span class="muted">Categories will appear here once the catalog is set up.</span>`}</div></section>
      <section class="container section-block"><div class="section-heading"><div><span class="eyebrow">FRESH FROM YOUR NEIGHBORHOOD</span><h2>Recently listed</h2></div>${routeLink('/explore', 'Browse everything →', 'text-link')}</div>${productGrid(products)}</section>
      <section class="sell-banner container"><div><span class="eyebrow">READY TO PASS IT ON?</span><h2>Your next sale starts<br>with one good photo.</h2><p>It’s free to list. Your buyer is probably closer than you think.</p><button class="button button-light" data-route="/sell">List an item <span>→</span></button></div><div class="sell-banner-art">${imageMarkup('/images/onboarding/slide_3.png', 'Give something useful a new home')}</div></section>`;
}

function categoryIcon(iconName = '') {
    const icons = { devices: '▣', smartphone: '▯', laptop_mac: '▱', directions_car: '◇', chair: '▤', kitchen: '⌂', checkroom: '♙', hiking: '△', menu_book: '▥', sports_cricket: '◉', toys: '✿', home_work: '⌂', yard: '✾', handyman: '⚒', music_note: '♫' };
    return icons[iconName] || '✳';
}

function renderCategories() {
    const parents = state.categories.filter((category) => !category.parentId);
    return `${pageHeading('EXPLORE THE MARKET', 'Browse categories', 'Find something useful, delightful, or a little bit unexpected.')}
      <div class="category-directory">${parents.map((parent, index) => {
        const children = state.categories.filter((category) => String(category.parentId) === String(parent.id));
        return `<section class="category-group"><a class="category-group-main tile-${index % 6}" href="/category/${esc(parent.slug)}" data-route="/category/${esc(parent.slug)}"><span>${categoryIcon(parent.icon)}</span><div><h2>${esc(parent.name)}</h2><small>Browse ${children.length || 'all'} collections</small></div><b>→</b></a>${children.length ? `<div class="subcategory-links">${children.map((child) => routeLink(`/category/${esc(child.slug)}`, esc(child.name))).join('')}</div>` : ''}</section>`;
      }).join('') || emptyState('✳', 'Categories are on their way', 'The marketplace categories will be ready shortly.')}</div>`;
}

function renderCatalogPage(title, products, extra = '') {
    return `<div class="container narrow-container">${pageHeading('THE MARKETPLACE', title, `${products.length} ${products.length === 1 ? 'listing' : 'listings'} to explore.`)}${extra}${productGrid(products)}</div>`;
}

function renderExplore(products, params = new URLSearchParams(location.search)) {
    const selectedCategory = params.get('categoryId') || '';
    return `<div class="container catalog-page"><div class="catalog-intro">${pageHeading('FIND SOMETHING GOOD', 'Explore listings', 'Search and filter local listings to find the right fit.')}</div><div class="catalog-layout"><aside class="filter-panel"><div class="filter-title"><h2>Filters</h2><button type="button" class="text-link" data-route="/explore">Clear all</button></div>
      <form data-form="filters"><label>Category<select name="categoryId"><option value="">All categories</option>${state.categories.filter((cat) => !cat.parentId).map((cat) => `<option value="${esc(cat.id)}" ${selectedCategory === String(cat.id) ? 'selected' : ''}>${esc(cat.name)}</option>`).join('')}</select></label>
      <label>Subcategory<select name="subcategoryId"><option value="">All subcategories</option>${state.categories.filter((cat) => cat.parentId).map((cat) => `<option value="${esc(cat.id)}" ${params.get('subcategoryId') === String(cat.id) ? 'selected' : ''}>${esc(cat.name)}</option>`).join('')}</select></label>
      <div class="filter-fields"><label>Min price<input type="number" name="minPrice" min="0" value="${esc(params.get('minPrice') || '')}" placeholder="0"></label><label>Max price<input type="number" name="maxPrice" min="0" value="${esc(params.get('maxPrice') || '')}" placeholder="Any"></label></div>
      <label>Condition<select name="condition"><option value="">Any condition</option>${CONDITIONS.map(([key, name]) => `<option value="${key}" ${params.get('condition') === key ? 'selected' : ''}>${name}</option>`).join('')}</select></label>
      <label>City<select name="city"><option value="">All cities</option>${CITIES.map((city) => `<option value="${esc(city.name)}" ${params.get('city') === city.name ? 'selected' : ''}>${esc(city.name)}</option>`).join('')}</select></label>
      <label>Area<input name="area" value="${esc(params.get('area') || '')}" placeholder="Any neighborhood"></label>
      <label>Distance<select name="radiusKm"><option value="">Any distance</option>${[5, 10, 25, 50, 100, 250].map((km) => `<option value="${km}" ${params.get('radiusKm') === String(km) ? 'selected' : ''}>Within ${km} km</option>`).join('')}</select></label>
      <label>Sort by<select name="sortBy"><option value="recent" ${!params.get('sortBy') || params.get('sortBy') === 'recent' ? 'selected' : ''}>Most recent</option><option value="price_asc" ${params.get('sortBy') === 'price_asc' ? 'selected' : ''}>Price: low to high</option><option value="price_desc" ${params.get('sortBy') === 'price_desc' ? 'selected' : ''}>Price: high to low</option><option value="distance" ${params.get('sortBy') === 'distance' ? 'selected' : ''}>Nearest to me</option></select></label>
      <label class="check-row"><input type="checkbox" name="nearby" ${params.get('nearby') === 'on' ? 'checked' : ''}> Only around ${esc(state.location.city)}</label><button class="button button-primary button-block">Show listings</button></form></aside>
      <div class="catalog-results"><div class="catalog-search-summary"><span>${products.length} results${params.get('q') ? ` for “${esc(params.get('q'))}”` : ''}</span><div><button class="layout-toggle" data-action="toggle-layout" aria-label="Switch list layout">${localStorage.getItem('catalog_layout') === 'list' ? '▦ Grid view' : '☷ List view'}</button><button class="filter-mobile" data-action="mobile-filters">☷ Filters</button></div></div>${productGrid(products, true, localStorage.getItem('catalog_layout') || 'grid')}</div></div></div>`;
}

function renderAuthPage(mode) {
    const login = mode === 'login';
    const register = mode === 'register';
    const reset = mode === 'forgot-password';
    const title = login ? 'Welcome back' : register ? 'Join your neighborhood market' : 'Reset your password';
    const subtitle = login ? 'Sign in and pick up where you left off.' : register ? 'One account to find good things and pass them on.' : 'We’ll email a link to help you get back in.';
    return `<section class="auth-layout"><div class="auth-visual"><span class="brand-mark">R</span><span class="eyebrow">A MARKETPLACE WITH A HUMAN SIDE</span><h2>Good things<br>find good homes.</h2><p>Buy and sell pre-loved finds right here in your community.</p>${imageMarkup('/images/onboarding/slide_1.png', 'A friendly local marketplace')}</div><div class="auth-card"><div class="auth-card-heading"><span class="eyebrow">${register ? 'GET STARTED' : login ? 'SIGN IN' : 'ACCOUNT HELP'}</span><h1>${title}</h1><p>${subtitle}</p></div>
      <form data-form="${mode}" class="stack-form">
        ${register ? `<label>Full name<input name="name" required autocomplete="name" placeholder="Your name"></label>` : ''}
        ${register ? `<label>Phone number <span class="optional">Optional</span><input name="phone" autocomplete="tel" placeholder="+92 300 1234567"></label>` : ''}
        <label>Email address<input name="email${login ? 'OrPhone' : ''}" type="${login ? 'text' : 'email'}" required autocomplete="${login ? 'username' : 'email'}" placeholder="${login ? 'Email or phone number' : 'you@example.com'}"></label>
        ${!reset ? `<label>Password<input name="password" type="password" required minlength="8" autocomplete="${register ? 'new-password' : 'current-password'}" placeholder="At least 8 characters"></label>` : ''}
        ${register ? `<label>City<select name="city">${CITIES.map((city) => `<option value="${esc(city.name)}" ${city.name === state.location.city ? 'selected' : ''}>${esc(city.name)}</option>`).join('')}</select></label><label>Area <span class="optional">Optional</span><input name="area" placeholder="Neighborhood or area"></label><label class="check-row"><input type="checkbox" name="terms" required> I agree to the marketplace guidelines.</label>` : ''}
        <div class="form-error" data-error></div><button class="button button-primary button-block button-large">${reset ? 'Send reset link' : login ? 'Sign in' : 'Create account'}</button>
      </form>
      <div class="auth-switch">${login ? `${routeLink('/forgot-password', 'Forgot password?')}<p>New to ReMarket? ${routeLink('/register', 'Create an account')}</p>` : register ? `<p>Already have an account? ${routeLink('/login', 'Sign in')}</p>` : `<p>Remembered it? ${routeLink('/login', 'Back to sign in')}</p>`}</div>
      ${login ? `<button class="button button-quiet guest-continue" data-route="/home">Continue browsing as a guest →</button>` : ''}
      <div class="auth-back">${routeLink('/home', '← Back to ReMarket')}</div></div></section>`;
}

function renderResetPassword(pathToken = '') {
    const params = new URLSearchParams(location.search);
    return `<section class="simple-form-page">${routeLink('/login', '← Back to sign in', 'back-link')}<div class="simple-form-card"><span class="eyebrow">ACCOUNT SECURITY</span><h1>Choose a new password</h1><p>Use at least 8 characters. Your reset link can only be used once.</p><form data-form="reset-password" class="stack-form"><input type="hidden" name="token" value="${esc(params.get('token') || pathToken)}"><label>Email address<input name="email" type="email" required value="${esc(params.get('email') || '')}"></label><label>New password<input name="password" type="password" minlength="8" required autocomplete="new-password"></label><label>Confirm new password<input name="password_confirmation" type="password" minlength="8" required autocomplete="new-password"></label><div class="form-error" data-error></div><button class="button button-primary button-block">Reset password</button></form></div></section>`;
}

function renderLocation() {
    return `<div class="container narrow-container">${pageHeading('YOUR NEIGHBORHOOD', 'Choose your location', 'See listings near you and discover what’s around the corner.')}
      <div class="location-card"><div class="location-card-top"><span class="location-art">⌖</span><div><h2>Where are you shopping?</h2><p>Your exact address is never shown on a listing.</p></div></div><button class="button button-outline" data-action="use-location">◎ Use my current location</button><div class="city-list">${CITIES.map((city) => `<button class="city-option ${state.location.city === city.name ? 'selected' : ''}" data-city="${esc(city.name)}"><span class="city-pin">⌖</span><span><b>${esc(city.name)}</b><small>${esc(city.area)} and nearby</small></span>${state.location.city === city.name ? '<strong>✓</strong>' : '<span class="muted">→</span>'}</button>`).join('')}</div><form data-form="location-area" class="area-form"><label>Area or neighborhood<input name="area" value="${esc(state.location.area || '')}" placeholder="e.g. Clifton"></label><button class="button button-primary">Save location</button></form></div></div>`;
}

function renderProductDetail(product) {
    const seller = product.seller || {};
    const photos = product.images?.length ? product.images : [FALLBACK_IMAGE];
    const saved = state.favorites.has(String(product.id));
    return `<div class="container product-detail-page"><div class="breadcrumbs">${routeLink('/home', 'Home')} <span>›</span> ${routeLink('/categories', esc(categoryLabel(product)))} <span>›</span> <span>${esc(product.title)}</span></div><div class="detail-layout"><section class="detail-gallery"><button class="gallery-main" data-action="open-gallery" data-images="${esc(JSON.stringify(photos))}" data-index="0">${imageMarkup(photos[0], product.title)}<span class="gallery-count">▣ &nbsp; 1 / ${photos.length}</span></button>${photos.length > 1 ? `<div class="gallery-thumbs">${photos.map((image, index) => `<button data-action="open-gallery" data-images="${esc(JSON.stringify(photos))}" data-index="${index}">${imageMarkup(image, `${product.title} photo ${index + 1}`)}</button>`).join('')}</div>` : ''}</section>
      <section class="detail-info"><span class="eyebrow">${esc(categoryLabel(product))} · ${esc((CONDITIONS.find(([key]) => key === product.condition) || [null, product.condition])[1] || '')}</span><h1>${esc(product.title)}</h1><div class="detail-price">${money(product.price)}${product.originalPrice ? `<del>${money(product.originalPrice)}</del>` : ''}</div><p class="detail-negotiable">${product.isNegotiable ? 'Price is negotiable' : 'Listed at a firm price'} <span>·</span> Listed ${dateLabel(product.createdAt)}</p>
       <div class="detail-location">${icon('⌖')} <span><b>${esc(product.area)}, ${esc(product.city)}</b><small>Approximate seller location</small></span></div>
       <div class="detail-actions"><button class="button button-primary button-large" data-action="message-seller" data-id="${esc(product.id)}">${icon('▤')} Message seller</button><button class="button button-outline save-detail ${saved ? 'saved' : ''}" data-action="favorite" data-id="${esc(product.id)}">${saved ? '♥ Saved' : '♡ Save'}</button><button class="button button-outline share-detail" data-action="share-product" data-id="${esc(product.id)}" data-title="${esc(product.title)}">↗ Share</button></div>
       <article class="seller-card">${avatar(seller, 'avatar-large')}<div class="seller-info"><div class="seller-name">${routeLink(`/user/${esc(seller.id)}`, `<strong>${esc(seller.name || 'Local seller')}</strong>`)}${seller.isVerified ? '<span class="verified">✓ Verified</span>' : ''}</div><span class="rating-line">★ ${Number(seller.rating || 0).toFixed(1)} <span>(${seller.totalReviews || 0} reviews)</span></span><small>Member since ${dateLabel(seller.memberSince)}</small></div><button class="button button-outline button-small" data-route="/user/${esc(seller.id)}">View profile</button></article>
       <div class="detail-description"><h2>About this item</h2><p>${esc(product.description).replace(/\n/g, '<br>')}</p></div>
       <div class="detail-safety"><span>♡</span><p><b>Keep every conversation on ReMarket.</b><br>Meet in a public place and check an item before you pay.</p><button data-action="report-product" data-id="${esc(product.id)}">Report listing</button></div>
      </section></div></div>`;
}

function statusTabs(selected) {
    return `<div class="status-tabs">${[['all', 'All'], ['active', 'Active'], ['pending', 'In review'], ['sold', 'Sold'], ['draft', 'Drafts'], ['rejected', 'Needs changes']].map(([key, label]) => `<button class="${selected === key ? 'selected' : ''}" data-status="${key}">${label}</button>`).join('')}</div>`;
}

function renderMyListings(products, selected = new URLSearchParams(location.search).get('status') || 'all') {
    const filtered = selected === 'all' ? products : products.filter((item) => item.status === selected);
    return `<div class="container narrow-container">${pageHeading('YOUR SELLING SPACE', 'My listings', 'Manage what you’ve posted and keep buyers in the loop.', `<button class="button button-primary" data-route="/sell">${icon('+')} Create a listing</button>`)}${statusTabs(selected)}
      ${filtered.length ? `<div class="listing-list">${filtered.map((product) => `<article class="listing-row">${imageMarkup(getImage(product), product.title, 'listing-thumb')}<div class="listing-main">${routeLink(`/product/${esc(product.id)}`, `<h3>${esc(product.title)}</h3>`)}<span>${money(product.price)} <span class="dot-separator">·</span> ${dateLabel(product.createdAt)}</span><small>${esc(product.city)}, ${esc(product.area)}</small></div><span class="status-pill status-${esc(product.status)}">${STATUS_LABELS[product.status] || product.status}</span><div class="listing-actions">${product.status === 'active' ? `<button data-action="mark-sold" data-id="${esc(product.id)}">Mark sold</button>` : ''}${['active', 'pending', 'draft', 'rejected'].includes(product.status) ? `<button data-route="/edit-listing/${esc(product.id)}">Edit</button>` : ''}${['draft', 'rejected'].includes(product.status) ? `<button data-action="publish" data-id="${esc(product.id)}">Submit</button>` : ''}<button class="danger-link" data-action="delete-listing" data-id="${esc(product.id)}">Delete</button></div></article>`).join('')}</div>` : emptyState('▤', selected === 'all' ? 'Your selling space is ready' : `No ${STATUS_LABELS[selected]?.toLowerCase() || ''} listings`, 'Start with one item you’re ready to pass on.', `<button class="button button-primary" data-route="/sell">Create your first listing</button>`)}</div>`;
}

function renderFavorites(products) {
    return `<div class="container narrow-container">${pageHeading('YOUR SAVED FINDS', 'Favorites', 'Keep the listings you love close at hand.')}${products.length ? productGrid(products) : emptyState('♡', 'Your saved listings live here', 'Tap the heart on a listing to save it for later.', `<button class="button button-primary" data-route="/explore">Explore listings</button>`)}</div>`;
}

function renderProfile(user, productCount = 0) {
    return `<div class="container profile-page">${pageHeading('YOUR ACCOUNT', 'My profile', 'Your ReMarket account, all in one place.', `<button class="button button-outline" data-route="/edit-profile">Edit profile</button>`)}<section class="profile-hero">${avatar(user, 'avatar-xl')}<div><span class="eyebrow">${user.isVerified ? 'VERIFIED MEMBER' : 'REMARKET MEMBER'}</span><h2>${esc(user.name)}</h2><p>${esc([user.area, user.city].filter(Boolean).join(', ') || 'Add your location')}</p><div class="rating-line">★ ${Number(user.rating || 0).toFixed(1)} <span>· ${user.totalReviews || 0} reviews · Joined ${dateLabel(user.memberSince)}</span></div></div><div class="profile-stat"><b>${productCount}</b><small>Listings</small></div></section>
      <div class="profile-shortcuts"><button data-route="/my-listings"><span>▤</span><b>My listings</b><small>Manage items you’re selling</small><i>→</i></button><button data-route="/favorites"><span>♡</span><b>Favorites</b><small>Your saved finds</small><i>→</i></button><button data-route="/chats"><span>▣</span><b>Messages</b><small>Chat with buyers and sellers</small><i>→</i></button><button data-route="/notifications"><span>♧</span><b>Notifications</b><small>Listing and message updates</small><i>→</i></button><button data-route="/settings"><span>⚙</span><b>Settings</b><small>Privacy and preferences</small><i>→</i></button></div></div>`;
}

function renderEditProfile(user) {
    return `<div class="container narrow-container">${pageHeading('YOUR ACCOUNT', 'Edit profile', 'Keep your contact and location details up to date.')}<section class="form-card"><form data-form="edit-profile" class="stack-form"><div class="avatar-edit-preview">${avatar(user, 'avatar-large')}<label>Change profile photo<input name="avatarFile" type="file" accept="image/jpeg,image/png,image/webp"></label></div><label>Full name<input name="name" required maxlength="255" value="${esc(user.name)}"></label><label>Email address<input name="email" type="email" required value="${esc(user.email)}"></label><label>Phone number<input name="phone" value="${esc(user.phone || '')}" placeholder="+92 300 1234567"></label><label>City<select name="city"><option value="">Choose your city</option>${CITIES.map((city) => `<option ${user.city === city.name ? 'selected' : ''}>${esc(city.name)}</option>`).join('')}</select></label><label>Area<input name="area" value="${esc(user.area || '')}" placeholder="Neighborhood or area"></label><div class="form-error" data-error></div><div class="form-actions"><button class="button button-outline" type="button" data-route="/profile">Cancel</button><button class="button button-primary">Save changes</button></div></form></section></div>`;
}

function renderPublicProfile(user, products, reviews = [], reviewable = []) {
    const isSelf = state.user && String(state.user.id) === String(user.id);
    return `<div class="container public-profile-page"><div class="breadcrumbs">${routeLink('/home', 'Home')} <span>›</span> Seller profile</div><section class="public-profile-hero">${avatar(user, 'avatar-xl')}<div><span class="eyebrow">${user.isVerified ? 'VERIFIED SELLER' : 'LOCAL SELLER'}</span><h1>${esc(user.name)}</h1><p>${esc([user.area, user.city].filter(Boolean).join(', ') || 'ReMarket member')}</p><div class="rating-line">★ ${Number(user.rating || 0).toFixed(1)} <span>(${user.totalReviews || 0} reviews)</span></div></div><div class="public-profile-actions">${!isSelf && state.user ? `<button class="button button-outline" data-action="report-user" data-id="${esc(user.id)}">Report</button><button class="button button-outline danger-outline" data-action="block-user" data-id="${esc(user.id)}">Block</button>` : ''}<span>Member since ${dateLabel(user.memberSince)}</span></div></section>
      <section class="section-block"><div class="section-heading"><div><span class="eyebrow">FROM THIS SELLER</span><h2>Current listings</h2></div><span class="muted">${products.length} items</span></div>${products.length ? productGrid(products) : emptyState('▤', 'No current listings', 'This seller has no active items right now.')}</section>
      <section class="reviews-section"><div class="section-heading"><div><span class="eyebrow">COMMUNITY FEEDBACK</span><h2>Reviews <small>(${user.totalReviews || 0})</small></h2></div></div>${reviews.length ? `<div class="review-list">${reviews.map((review) => `<article class="review-row">${avatar({ name: review.reviewerName, avatar: review.reviewerAvatar })}<div><b>${esc(review.reviewerName)}</b><span class="stars">${'★'.repeat(Number(review.rating))}${'☆'.repeat(5 - Number(review.rating))}</span><p>${esc(review.comment || 'A smooth and friendly exchange.')}</p><small>${dateLabel(review.createdAt)}</small></div></article>`).join('')}</div>` : `<p class="muted">No reviews yet. Reviews appear after a completed sale.</p>`}
      ${!isSelf && state.user && reviewable.length ? `<form data-form="review" class="review-form"><h3>Share your experience</h3><input type="hidden" name="userId" value="${esc(user.id)}"><label>Completed purchase<select name="productId" required><option value="">Choose a sold listing</option>${reviewable.map((product) => `<option value="${esc(product.id)}">${esc(product.product?.title || product.title || `Listing #${product.productId}`)}</option>`).join('')}</select></label><label>Your rating<select name="rating"><option value="5">★★★★★ — Excellent</option><option value="4">★★★★☆ — Good</option><option value="3">★★★☆☆ — Okay</option><option value="2">★★☆☆☆ — Not great</option><option value="1">★☆☆☆☆ — Poor</option></select></label><label>Your review<textarea name="comment" rows="3" maxlength="2000" placeholder="How did it go?"></textarea></label><div class="form-error" data-error></div><button class="button button-primary">Post review</button></form>` : ''}</section></div>`;
}

function renderChatList(conversations) {
    const selected = conversations[0];
    return `<div class="container narrow-container">${pageHeading('YOUR INBOX', 'Messages', 'Talk directly with your local buyers and sellers.')}${conversations.length ? `<div class="conversation-list">${conversations.map((chat) => `<a class="conversation-row ${Number(chat.unreadCount) ? 'unread' : ''}" href="/chat/${esc(chat.id)}" data-route="/chat/${esc(chat.id)}">${avatar(chat.otherUser, 'avatar-large')}<div class="conversation-copy"><div><strong>${esc(chat.otherUser?.name || 'ReMarket member')}</strong><time>${timeLabel(chat.lastMessageAt)}</time></div><small>${esc(chat.product?.title || 'Listing conversation')}</small><p>${esc(chat.lastMessage || 'Start the conversation')}</p></div>${chat.unreadCount ? `<span class="unread-pill">${chat.unreadCount}</span>` : ''}</a>`).join('')}</div>` : emptyState('▤', 'Your conversations will show up here', 'Ask a seller about a listing to get the conversation started.', `<button class="button button-primary" data-route="/explore">Browse listings</button>`)}</div>`;
}

function renderChatDetail(chat, messages) {
    const user = chat.otherUser || {};
    return `<div class="container chat-page"><div class="chat-shell"><aside class="chat-sidebar"><div class="chat-sidebar-heading"><h1>Messages</h1><span>${chat.unreadCount ? `${chat.unreadCount} unread` : 'Your inbox'}</span></div>${state.chatConversations?.map((item) => `<a class="chat-preview ${String(item.id) === String(chat.id) ? 'selected' : ''}" href="/chat/${esc(item.id)}" data-route="/chat/${esc(item.id)}">${avatar(item.otherUser)}<span><b>${esc(item.otherUser?.name || 'ReMarket member')}</b><small>${esc(item.lastMessage || item.product?.title || '')}</small></span>${item.unreadCount ? '<i></i>' : ''}</a>`).join('') || ''}</aside><section class="chat-thread"><header class="chat-thread-head">${routeLink('/chats', '←', 'chat-back')}${avatar(user)}<div><b>${esc(user.name || 'Conversation')}</b><small>${esc(chat.product?.title || 'Listing conversation')}</small></div><button data-route="/chat-user/${esc(user.id)}" aria-label="View seller profile">⋯</button></header>${chat.product ? `<a class="chat-product-link" href="/product/${esc(chat.product.id)}" data-route="/product/${esc(chat.product.id)}">${imageMarkup(chat.product.image, chat.product.title)}<span><small>ABOUT THIS LISTING</small><b>${esc(chat.product.title)}</b></span><span>→</span></a>` : ''}<div class="message-list" data-conversation="${esc(chat.id)}">${messages.map((message) => renderMessage(message)).join('') || `<div class="chat-empty"><span>✉</span><b>Say hello</b><small>Ask a question or suggest a time to meet.</small></div>`}</div><form class="chat-compose" data-form="chat" data-id="${esc(chat.id)}"><label class="attach-button" aria-label="Send a photo">＋<input name="image" type="file" accept="image/png,image/jpeg,image/webp" hidden></label><textarea name="content" rows="1" maxlength="4000" placeholder="Write a message…" aria-label="Message"></textarea><button aria-label="Send message">➤</button></form></section><aside class="chat-user-card"><div class="chat-user-profile">${avatar(user, 'avatar-xl')}<h3>${esc(user.name || 'ReMarket member')}</h3><span>★ ${Number(user.rating || 0).toFixed(1)} · ${user.totalReviews || 0} reviews</span><small>${esc([user.area, user.city].filter(Boolean).join(', '))}</small><button class="button button-outline button-block" data-route="/chat-user/${esc(user.id)}">View profile</button></div><div class="chat-tips"><b>Stay safe</b><p>Meet in a public place. Check your item before you pay.</p></div></aside></div></div>`;
}

function renderMessage(message) {
    const own = String(message.senderId) === String(state.user?.id);
    return `<div class="message-row ${own ? 'own' : ''}"><div class="message-bubble">${message.messageType === 'image' ? imageMarkup(message.imageUrl, 'Shared photo', 'message-photo') : `<p>${esc(message.content).replace(/\n/g, '<br>')}</p>`}<small>${timeLabel(message.createdAt)}${own ? ` · ${message.readAt ? 'Seen' : message.deliveredAt ? 'Delivered' : 'Sent'}` : ''}</small></div></div>`;
}

function renderNotifications(items) {
    return `<div class="container narrow-container">${pageHeading('YOUR UPDATES', 'Notifications', 'A quick look at what’s new in your ReMarket account.')}${items.length ? `<div class="notification-list">${items.map((item) => `<article class="notification-row ${item.isRead ? '' : 'unread'}"><span class="notification-symbol">${item.type === 'message' ? '▤' : '✳'}</span><div><b>${esc(item.title || 'Update')}</b><p>${esc(item.description)}</p><small>${dateLabel(item.createdAt)}</small></div>${!item.isRead ? `<button data-action="read-notification" data-id="${esc(item.id)}">Mark read</button>` : '<span class="read-mark">✓</span>'}</article>`).join('')}</div>` : emptyState('♧', 'You’re all caught up', 'New conversations and account updates will appear here.')}</div>`;
}

function renderSettings(blockedIds = []) {
    const dark = localStorage.getItem('remarket_theme') === 'dark';
    return `<div class="container narrow-container">${pageHeading('YOUR PREFERENCES', 'Settings', 'Make ReMarket feel right for you.')}
      <div class="settings-card"><div class="settings-row"><span class="settings-icon">⌖</span><div><b>Shopping location</b><small>${esc(state.location.city)}, ${esc(state.location.area || '')}</small></div><button data-route="/location">Change</button></div><div class="settings-row"><span class="settings-icon">◐</span><div><b>Appearance</b><small>Choose a comfortable look</small></div><label class="toggle"><input type="checkbox" data-action="theme-toggle" ${dark ? 'checked' : ''}><span></span><em>${dark ? 'Dark' : 'Light'}</em></label></div><div class="settings-row"><span class="settings-icon">♧</span><div><b>Push notifications</b><small>Message and listing updates on this device</small></div><label class="toggle"><input type="checkbox" data-action="notification-toggle" ${localStorage.getItem('remarket_notifications') === 'on' ? 'checked' : ''}><span></span><em>${localStorage.getItem('remarket_notifications') === 'on' ? 'On' : 'Off'}</em></label></div>
      <div class="settings-row"><span class="settings-icon">♧</span><div><b>Blocked accounts</b><small>${blockedIds.length ? `${blockedIds.length} account${blockedIds.length === 1 ? '' : 's'} blocked` : 'You haven’t blocked anyone'}</small></div>${blockedIds.length ? `<button data-action="show-blocked" data-ids="${esc(JSON.stringify(blockedIds))}">Manage</button>` : ''}</div>
      <div class="settings-row"><span class="settings-icon">♡</span><div><b>Safe meetups</b><small>Meet in a public place and inspect before paying.</small></div><button data-action="show-policy" data-policy="safety">Read</button></div><div class="settings-row"><span class="settings-icon">◈</span><div><b>Privacy</b><small>How we protect location and account details.</small></div><button data-action="show-policy" data-policy="privacy">Read</button></div><div class="settings-row"><span class="settings-icon">≡</span><div><b>Terms of service</b><small>Marketplace rules for buyers and sellers.</small></div><button data-action="show-policy" data-policy="terms">Read</button></div><div class="settings-row"><span class="settings-icon">↓</span><div><b>Install ReMarket</b><small>Add the marketplace to your home screen.</small></div><button data-action="install-app">Install</button></div>
      ${state.user ? `<div class="settings-row signout-row"><span class="settings-icon">↪</span><div><b>Sign out</b><small>Sign out from this device.</small></div><button class="danger-link" data-action="signout">Sign out</button></div>` : `<div class="settings-row"><span class="settings-icon">◉</span><div><b>Have an account?</b><small>Sign in to sync your listings and messages.</small></div><button data-route="/login">Sign in</button></div>`}</div><p class="settings-help">Need help? <a href="mailto:support@remarket.pk">Contact ReMarket support</a></p></div>`;
}

function renderSellPage(step, product = null) {
    const data = state.sellData;
    const categories = state.categories.filter((category) => !category.parentId);
    const children = state.categories.filter((category) => String(category.parentId) === String(data.categoryId || product?.categoryId));
    const pageTitles = ['Choose a category', 'Tell us about it', 'Set your price', 'Add a location', 'Add photos'];
    const images = data.images || product?.images || [];
    const progress = Math.round((step / 5) * 100);
    return `<div class="container sell-page"><div class="sell-topline">${routeLink('/my-listings', '← My listings')}<span>${product ? 'EDIT LISTING' : 'CREATE A LISTING'}</span></div><div class="sell-layout"><aside class="sell-sidebar"><span class="eyebrow">SELL WITH RE-MARKET</span><h1>${pageTitles[step - 1]}</h1><p>Make your listing easy to find and helpful to buyers.</p><div class="wizard-progress"><div><span>Step ${step} of 5</span><b>${progress}%</b></div><span class="progress-track"><i style="width:${progress}%"></i></span></div><ol class="wizard-steps">${['Category', 'Details', 'Price', 'Location', 'Photos'].map((label, index) => `<li class="${step === index + 1 ? 'current' : ''} ${step > index + 1 ? 'done' : ''}"><span>${step > index + 1 ? '✓' : index + 1}</span>${label}</li>`).join('')}</ol><div class="sell-tip"><span>✦</span><b>A clear listing sells faster.</b><small>Good light and honest details help buyers feel confident.</small></div></aside>
      <section class="wizard-card"><form data-form="listing-step" data-step="${step}" data-product="${product ? esc(product.id) : ''}">
      ${step === 1 ? `<div class="wizard-heading"><span class="eyebrow">01 · CATEGORY</span><h2>What are you selling?</h2><p>Pick the closest fit. This helps the right people find it.</p></div><label>Category<select name="categoryId" required><option value="">Choose a category</option>${categories.map((category) => `<option value="${esc(category.id)}" ${(data.categoryId || product?.categoryId) == category.id ? 'selected' : ''}>${esc(category.name)}</option>`).join('')}</select></label><label>Subcategory <span class="optional">Optional</span><select name="subcategoryId"><option value="">Choose a subcategory</option>${children.map((category) => `<option value="${esc(category.id)}" ${(data.subcategoryId || product?.subcategoryId) == category.id ? 'selected' : ''}>${esc(category.name)}</option>`).join('')}</select></label>` : ''}
      ${step === 2 ? `<div class="wizard-heading"><span class="eyebrow">02 · ITEM DETAILS</span><h2>Help buyers picture it.</h2><p>A clear title and a few honest details go a long way.</p></div><label>Listing title<input name="title" required maxlength="160" value="${esc(data.title || product?.title || '')}" placeholder="e.g. barely used espresso machine"></label><label>Description<textarea name="description" rows="7" required maxlength="10000" placeholder="What should a buyer know? Include condition, age, and anything included.">${esc(data.description || product?.description || '')}</textarea></label>` : ''}
      ${step === 3 ? `<div class="wizard-heading"><span class="eyebrow">03 · PRICE</span><h2>Name your price.</h2><p>Set a fair price and let buyers know if you’re open to offers.</p></div><div class="price-inputs"><label>Asking price (PKR)<input name="price" type="number" min="0" max="9999999999" step="1" required value="${esc(data.price || product?.price || '')}" placeholder="0"></label><label>Original price <span class="optional">Optional</span><input name="originalPrice" type="number" min="0" step="1" value="${esc(data.originalPrice || product?.originalPrice || '')}" placeholder="0"></label></div><label>Item condition<select name="condition" required>${CONDITIONS.map(([key, label]) => `<option value="${key}" ${(data.condition || product?.condition || 'good') === key ? 'selected' : ''}>${label}</option>`).join('')}</select></label><label class="check-row"><input type="checkbox" name="isNegotiable" ${(data.isNegotiable || product?.isNegotiable) ? 'checked' : ''}> I’m open to reasonable offers</label>` : ''}
      ${step === 4 ? `<div class="wizard-heading"><span class="eyebrow">04 · LOCATION</span><h2>Where can buyers find you?</h2><p>We show your area to buyers, not your exact address.</p></div><label>City<select name="city" required>${CITIES.map((city) => `<option value="${esc(city.name)}" ${(data.city || product?.city || state.location.city) === city.name ? 'selected' : ''}>${esc(city.name)}</option>`).join('')}</select></label><label>Area or neighborhood<input name="area" required maxlength="120" value="${esc(data.area || product?.area || state.location.area || '')}" placeholder="e.g. Gulberg"></label><input type="hidden" name="latitude" value="${esc(data.latitude || product?.latitude || state.location.lat)}"><input type="hidden" name="longitude" value="${esc(data.longitude || product?.longitude || state.location.lng)}"><p class="privacy-note">⌖ &nbsp; Your listing shows an approximate area only.</p>` : ''}
      ${step === 5 ? `<div class="wizard-heading"><span class="eyebrow">05 · PHOTOS</span><h2>Show it at its best.</h2><p>Add up to 10 clear photos. The first one is your cover image.</p></div><label class="upload-drop"><input name="images" type="file" accept="image/jpeg,image/png,image/webp" multiple><span class="upload-symbol">＋</span><b>Choose photos from your device</b><small>JPEG, PNG or WebP · Up to 10 MB each</small></label><div class="image-preview-grid" data-preview>${[...images.map((src) => ({ src, existing: true })), ...state.sellFiles.map((file, index) => ({ src: URL.createObjectURL(file), index }))].map((item) => `<div>${imageMarkup(item.src, 'Listing photo')}<button type="button" data-remove-image="${item.existing ? `existing:${esc(item.src)}` : item.index}">×</button></div>`).join('')}</div><p class="privacy-note">A minimum of one photo is required before submission.</p>` : ''}
      <div class="form-error" data-error></div><div class="wizard-actions">${step > 1 ? `<button type="button" class="button button-outline" data-action="sell-back">← Back</button>` : `<button type="button" class="button button-quiet" data-route="/my-listings">Cancel</button>`}${step < 5 ? `<button class="button button-primary" type="submit">Continue →</button>` : `<button class="button button-primary" type="submit">${product ? 'Save changes' : 'Review listing'} →</button>`}</div>
      </form></section></div></div>`;
}

function renderReviewListing(product = null) {
    const item = { ...product, ...state.sellData };
    const photos = [...(item.images || []), ...state.sellFiles.map((file) => URL.createObjectURL(file))];
    return `<div class="container narrow-container">${pageHeading('FINAL CHECK', 'Review your listing', 'Everything look right? You can still go back and make a change.')}
      <article class="listing-review-card"><div class="review-photo">${imageMarkup(photos[0] || FALLBACK_IMAGE, item.title)}<span>${photos.length} photo${photos.length === 1 ? '' : 's'}</span></div><div class="listing-review-info"><span class="eyebrow">${esc(categoryById(item.categoryId)?.name || '')} · ${esc((CONDITIONS.find(([key]) => key === item.condition) || [null, item.condition])[1] || '')}</span><h2>${esc(item.title)}</h2><div class="detail-price">${money(item.price)}</div><p>${esc(item.description)}</p><span>${esc(item.area)}, ${esc(item.city)}</span><p class="review-note">${item.isNegotiable ? 'Open to offers' : 'Firm price'} · Your exact address stays private.</p></div></article>
      <div class="moderation-note"><span>✦</span><p><b>One last step: review.</b><br>New listings go through a quick review before they appear to buyers.</p></div><div class="form-actions review-actions"><button class="button button-outline" data-action="sell-back">← Edit listing</button>${!product ? `<button class="button button-quiet" data-action="save-draft">Save draft</button>` : ''}<button class="button button-primary button-large" data-action="submit-listing">${product ? 'Save changes' : 'Submit for review'} →</button></div><div class="form-error" data-submit-error></div></div>`;
}

function renderErrorPage(error) {
    return `<div class="container error-page">${emptyState('↻', 'We couldn’t load that just now', esc(error?.message || 'Please check your connection and try again.'), `<button class="button button-primary" data-action="retry">Try again</button>`)}</div>`;
}

async function getProducts(query = '') {
    const result = await api(`/products${query ? `?${query}` : ''}`);
    return result.data || [];
}

async function getProduct(id) {
    return unwrap(await api(`/products/${encodeURIComponent(id)}`));
}

async function renderRoute() {
    const path = location.pathname.replace(/\/$/, '') || '/';
    const query = new URLSearchParams(location.search);
    let content;

    if (path === '/' || path === '/welcome') {
        content = renderWelcome();
    } else if (path === '/onboarding') {
        content = `<section class="onboarding-page"><div class="container"><span class="eyebrow">A BETTER WAY TO PASS THINGS ON</span><h1>Good things deserve<br><em>another chapter.</em></h1><p>Find what you need nearby. Sell what you no longer use. Keep good things in good hands.</p><div class="onboarding-cards">${[['slide_1.png', 'Discover nearby', 'Find useful, pre-loved things from people around you.'], ['slide_2.png', 'Talk directly', 'Ask questions and make plans with a seller.'], ['slide_3.png', 'Pass it on', 'Give the things you love a new home.']].map(([image, title, copy], index) => `<article><span>0${index + 1}</span>${imageMarkup(`/images/onboarding/${image}`, title)}<h2>${title}</h2><p>${copy}</p></article>`).join('')}</div><button class="button button-primary button-large" data-action="finish-onboarding">Let’s get started →</button></div></section>`;
    } else if (path === '/login' || path === '/register' || path === '/forgot-password') {
        content = renderAuthPage(path.slice(1));
    } else if (path === '/reset-password' || path.startsWith('/reset-password/')) {
        content = renderResetPassword(path.split('/')[2] || '');
    } else if (path === '/home') {
        const products = await getProducts(`perPage=24&sortBy=recent&city=${encodeURIComponent(state.location.city)}`);
        content = renderHome(products);
    } else if (path === '/explore' || path === '/search') {
        const filters = new URLSearchParams(location.search);
        const params = new URLSearchParams();
        for (const key of ['q', 'categoryId', 'subcategoryId', 'minPrice', 'maxPrice', 'condition', 'city', 'area', 'radiusKm', 'sortBy']) {
            if (filters.get(key)) params.set(key, filters.get(key));
        }
        if (filters.get('nearby') === 'on' || filters.get('sortBy') === 'distance' || filters.get('radiusKm')) {
            if (!params.get('city') && filters.get('nearby') === 'on') params.set('city', state.location.city);
            if (state.location.lat) params.set('latitude', state.location.lat);
            if (state.location.lng) params.set('longitude', state.location.lng);
        }
        params.set('perPage', '50');
        const products = await getProducts(params.toString());
        content = renderExplore(products, filters);
    } else if (path === '/categories') {
        content = renderCategories();
    } else if (path.startsWith('/category/')) {
        const slug = decodeURIComponent(path.split('/')[2] || '');
        const category = state.categories.find((item) => item.slug === slug);
        if (!category) throw new Error('We couldn’t find that category.');
        const filters = new URLSearchParams(location.search);
        filters.set('perPage', '50');
        const result = await api(`/categories/${encodeURIComponent(slug)}/products?${filters}`);
        content = `<div class="container narrow-container">${pageHeading('CATEGORY', category.name, `Find a good deal in ${category.name.toLowerCase()}.`)}${productGrid(result.data || [])}</div>`;
    } else if (path.startsWith('/product/')) {
        const product = await getProduct(path.split('/')[2]);
        content = renderProductDetail(product);
    } else if (path === '/location') {
        content = renderLocation();
    } else if (path === '/my-listings') {
        if (!requireAuth()) return;
        const result = await api('/my-products?perPage=50');
        content = renderMyListings(result.data || []);
    } else if (path === '/favorites') {
        if (!requireAuth()) return;
        const result = await api('/favorites');
        const products = (result.data || []).map((item) => item.product).filter(Boolean);
        state.favorites = new Set(products.map((product) => String(product.id)));
        content = renderFavorites(products);
    } else if (path === '/sell' || path.startsWith('/edit-listing/')) {
        if (!requireAuth()) return;
        const editId = path.startsWith('/edit-listing/') ? path.split('/')[2] : null;
        let product = null;
        if (editId) {
            if (state.sellEditId !== editId) {
                state.sellEditId = editId;
                state.sellStep = 1;
                state.sellFiles = [];
                state.sellData = {};
            }
            const listings = await api('/my-products?perPage=50');
            product = (listings.data || []).find((item) => String(item.id) === String(editId));
            if (!product) throw new Error('This listing is no longer available to edit.');
            if (!state.sellData.categoryId) {
                state.sellData = {
                    categoryId: product.categoryId, subcategoryId: product.subcategoryId || '', title: product.title,
                    description: product.description, price: product.price, originalPrice: product.originalPrice || '',
                    isNegotiable: product.isNegotiable, condition: product.condition, city: product.city,
                    area: product.area, latitude: product.latitude, longitude: product.longitude, images: [...(product.imagePaths || [])],
                };
            }
        } else if (state.sellEditId) {
            state.sellEditId = null;
            state.sellStep = 1;
            state.sellFiles = [];
            state.sellData = {};
        }
        content = state.sellStep === 6 ? renderReviewListing(product) : renderSellPage(state.sellStep, product);
    } else if (path === '/profile') {
        if (!requireAuth()) return;
        const result = await api('/user');
        state.user = result.user;
        const listingResult = await api('/my-products?perPage=50');
        content = renderProfile(state.user, listingResult.meta?.total || listingResult.data?.length || 0);
    } else if (path === '/edit-profile') {
        if (!requireAuth()) return;
        const result = await api('/user');
        state.user = result.user;
        content = renderEditProfile(state.user);
    } else if (path.startsWith('/user/') || path.startsWith('/chat-user/')) {
        if (!path.startsWith('/user/') && !state.user) {
            toast('Sign in to view member profiles.', 'info');
            navigate('/login');
            return;
        }
        const userId = path.split('/')[2];
        const [profile, reviewResult] = await Promise.all([
            api(`/users/${encodeURIComponent(userId)}`), api(`/users/${encodeURIComponent(userId)}/reviews`).catch(() => ({ data: [] })),
        ]);
        let reviewable = [];
        if (state.user && String(state.user.id) !== String(userId)) {
            const chatResult = await api('/conversations').catch(() => ({ data: [] }));
            reviewable = (chatResult.data || []).filter((chat) => String(chat.otherUser?.id) === String(userId));
        }
        content = renderPublicProfile(profile.user, profile.products?.data || [], reviewResult.data || [], reviewable);
    } else if (path === '/chats') {
        if (!requireAuth()) return;
        const result = await api('/conversations');
        state.chatConversations = result.data || [];
        content = renderChatList(state.chatConversations);
    } else if (path.startsWith('/chat/')) {
        if (!requireAuth()) return;
        const id = path.split('/')[2];
        const result = await api('/conversations');
        state.chatConversations = result.data || [];
        const chat = state.chatConversations.find((item) => String(item.id) === String(id));
        if (!chat) throw new Error('This conversation is no longer available.');
        const messageResult = await api(`/conversations/${encodeURIComponent(id)}/messages`);
        const messages = messageResult.data || [];
        await api(`/conversations/${encodeURIComponent(id)}/read`, { method: 'POST' }).catch(() => {});
        markDelivered(id, messages);
        state.unreadMessages = Math.max(0, state.unreadMessages - Number(chat.unreadCount || 0));
        content = renderChatDetail(chat, messages);
        state.chatTimer = setInterval(() => refreshChatMessages(id), 8000);
    } else if (path === '/notifications') {
        if (!requireAuth()) return;
        const result = await api('/notifications');
        const items = result.data || [];
        state.unreadNotifications = items.filter((item) => !item.isRead).length;
        content = renderNotifications(items);
    } else if (path === '/settings') {
        let blocked = [];
        if (state.user) {
            const result = await api('/blocked-users');
            blocked = (result.data || []).map((item) => item.userId);
        }
        content = renderSettings(blocked);
    } else {
        content = `<div class="container error-page">${emptyState('⌂', 'That page moved', 'Head back to the marketplace and find your way from there.', `<button class="button button-primary" data-route="/home">Back to home</button>`)}</div>`;
    }
    renderShell(content, path);
    if (path === '/settings') document.documentElement.dataset.theme = localStorage.getItem('remarket_theme') || 'light';
    if (path.startsWith('/chat/')) attachRealtime(path.split('/')[2]);
}

async function render() {
    clearInterval(state.chatTimer);
    const chatMatch = location.pathname.match(/^\/chat\/([^/]+)/);
    const nextConversation = chatMatch?.[1] || null;
    if (state.realtimeConversation && state.realtimeConversation !== nextConversation && window.Echo) {
        window.Echo.leave(`conversation.${state.realtimeConversation}`);
        state.realtimeConversation = null;
        state.realtimeChannel = null;
    }
    app.innerHTML = '<div class="boot-screen"><span class="brand-mark">R</span><span>Loading ReMarket…</span></div>';
    try {
        await renderRoute();
    } catch (error) {
        renderShell(renderErrorPage(error));
    }
}

async function attachRealtime(conversationId) {
    if (!state.user || !window.__REMARKET_REVERB__?.key || !window.__REMARKET_REVERB__?.host) return;
    try {
        if (!window.Echo) await import('./echo.js');
        if (!window.Echo || state.realtimeConversation === String(conversationId)) return;
        if (state.realtimeConversation) window.Echo.leave(`conversation.${state.realtimeConversation}`);
        state.realtimeConversation = String(conversationId);
        state.realtimeChannel = window.Echo.private(`conversation.${conversationId}`)
            .listen('.message.sent', () => refreshChatMessages(conversationId))
            .listen('.messages.read', () => refreshChatMessages(conversationId))
            .listen('.messages.delivered', () => refreshChatMessages(conversationId))
            .listen('.conversation.access_revoked', () => {
                toast('This conversation is no longer available.', 'error');
                navigate('/chats');
            });
    } catch { /* REST polling remains available when Reverb is not configured. */ }
}

async function refreshChatMessages(id) {
    try {
        const result = await api(`/conversations/${encodeURIComponent(id)}/messages`);
        const list = document.querySelector(`[data-conversation="${CSS.escape(String(id))}"]`);
        if (!list) return;
        const messages = result.data || [];
        list.innerHTML = messages.map(renderMessage).join('') || `<div class="chat-empty"><span>✉</span><b>Say hello</b><small>Ask a question or suggest a time to meet.</small></div>`;
        list.scrollTop = list.scrollHeight;
        markDelivered(id, messages);
        api(`/conversations/${encodeURIComponent(id)}/read`, { method: 'POST' }).catch(() => {});
    } catch { /* Keep the existing conversation visible while offline. */ }
}

function markDelivered(id, messages) {
    const ids = messages.filter((message) => String(message.senderId) !== String(state.user?.id) && !message.deliveredAt).map((message) => Number(message.id)).filter(Number.isFinite).slice(0, 50);
    if (ids.length) api(`/conversations/${encodeURIComponent(id)}/delivered`, { method: 'POST', body: { messageIds: ids } }).catch(() => {});
}

function setError(form, message) {
    const node = form.querySelector('[data-error]');
    if (node) node.textContent = message;
}

function formValues(form) {
    return Object.fromEntries(new FormData(form).entries());
}

function toProductPayload(data, images, status) {
    const city = CITIES.find((item) => item.name === data.city) || state.location;
    return {
        categoryId: Number(data.categoryId), subcategoryId: data.subcategoryId ? Number(data.subcategoryId) : null,
        title: data.title, description: data.description, price: Number(data.price),
        originalPrice: data.originalPrice ? Number(data.originalPrice) : null,
        isNegotiable: Boolean(data.isNegotiable), condition: data.condition, images,
        city: data.city || city.name, area: data.area || city.area,
        latitude: Number(data.latitude || city.lat), longitude: Number(data.longitude || city.lng),
        ...(status ? { status } : {}),
    };
}

async function uploadImage(file) {
    const form = new FormData();
    form.append('image', file);
    const result = await api('/uploads/images', { method: 'POST', body: form });
    return result.path;
}

async function uploadAvatar(file) {
    const form = new FormData();
    form.append('image', file);
    const result = await api('/uploads/avatar', { method: 'POST', body: form });
    return result.path;
}

async function publishListing(status = 'pending') {
    const errorNode = document.querySelector('[data-submit-error]');
    if (errorNode) errorNode.textContent = '';
    const editId = state.sellEditId;
    try {
        const existing = state.sellData.images || [];
        if (existing.length + state.sellFiles.length < 1) throw new Error('Add at least one photo before submitting.');
        if (existing.length + state.sellFiles.length > 10) throw new Error('Choose no more than 10 photos.');
        toast('Uploading your photos…', 'info');
        const uploaded = await Promise.all(state.sellFiles.map(uploadImage));
        const images = [...existing, ...uploaded];
        const payload = toProductPayload(state.sellData, images, editId ? null : status);
        await api(editId ? `/products/${encodeURIComponent(editId)}` : '/products', { method: editId ? 'PUT' : 'POST', body: payload });
        state.sellStep = 1;
        state.sellData = {};
        state.sellFiles = [];
        state.sellEditId = null;
        toast(editId ? 'Your listing has been updated.' : status === 'draft' ? 'Draft saved.' : 'Your listing is in review.');
        navigate('/my-listings');
    } catch (error) {
        if (errorNode) errorNode.textContent = error.message;
        else toast(error.message, 'error');
    }
}

async function openConversation(productId) {
    if (!requireAuth()) return;
    try {
        const result = await api('/conversations', { method: 'POST', body: { productId: Number(productId) } });
        const conversation = unwrap(result);
        navigate(`/chat/${conversation.id}`);
    } catch (error) { toast(error.message, 'error'); }
}

function openDialog(content, klass = '') {
    document.querySelector('#action-dialog')?.remove();
    const dialog = document.createElement('dialog');
    dialog.id = 'action-dialog';
    dialog.className = `action-dialog ${klass}`;
    dialog.innerHTML = `<button class="dialog-close" aria-label="Close dialog" data-action="close-dialog">×</button>${content}`;
    document.body.append(dialog);
    dialog.showModal();
}

function reportDialog(type, id) {
    if (!requireAuth()) return;
    openDialog(`<span class="eyebrow">HELP KEEP THE MARKET SAFE</span><h2>Report this ${type}</h2><p>Tell us what’s wrong. Our team will review your report.</p><form data-form="report" data-type="${type}" data-id="${esc(id)}" class="stack-form"><label>Reason<select name="reason" required><option value="">Choose a reason</option>${['Misleading or inaccurate', 'Prohibited item', 'Scam or suspicious behavior', 'Harassment or unsafe behavior', 'Other'].map((reason) => `<option>${reason}</option>`).join('')}</select></label><label>Details <span class="optional">Optional</span><textarea name="details" rows="4" maxlength="2000" placeholder="Anything else we should know?"></textarea></label><div class="form-error" data-error></div><button class="button button-primary button-block">Send report</button></form>`);
}

function openGallery(images, start = 0) {
    const current = Math.max(0, Math.min(start, images.length - 1));
    openDialog(`<div class="gallery-dialog-content"><button class="gallery-step" data-action="gallery-prev" data-index="${current}" data-images="${esc(JSON.stringify(images))}">←</button>${imageMarkup(images[current], 'Listing photo', 'gallery-dialog-image')}<button class="gallery-step" data-action="gallery-next" data-index="${current}" data-images="${esc(JSON.stringify(images))}">→</button><span>${current + 1} / ${images.length}</span></div>`, 'gallery-dialog');
}

async function handleClick(event) {
    const route = event.target.closest('[data-route]');
    if (route) {
        event.preventDefault();
        navigate(route.dataset.route);
        return;
    }
    const search = event.target.closest('[data-search]');
    if (search) { navigate(`/search?q=${encodeURIComponent(search.dataset.search)}`); return; }
    const city = event.target.closest('[data-city]');
    if (city) {
        const next = CITIES.find((item) => item.name === city.dataset.city);
        if (next) { saveLocation(next); toast(`Location set to ${next.name}.`); render(); }
        return;
    }
    const removeImage = event.target.closest('[data-remove-image]');
    if (removeImage) {
        const key = removeImage.dataset.removeImage;
        if (key.startsWith('existing:')) state.sellData.images = (state.sellData.images || []).filter((image) => image !== key.slice(9));
        else state.sellFiles.splice(Number(key), 1);
        render();
        return;
    }
    const status = event.target.closest('[data-status]');
    if (status) { navigate(`/my-listings?status=${encodeURIComponent(status.dataset.status)}`); return; }
    const action = event.target.closest('[data-action]');
    if (!action) return;
    switch (action.dataset.action) {
        case 'favorite': {
            if (!requireAuth()) break;
            const id = action.dataset.id;
            const favorite = state.favorites.has(String(id));
            try {
                await api(`/favorites/${encodeURIComponent(id)}`, { method: favorite ? 'DELETE' : 'PUT' });
                favorite ? state.favorites.delete(String(id)) : state.favorites.add(String(id));
                render();
            } catch (error) { toast(error.message, 'error'); }
            break;
        }
        case 'message-seller': await openConversation(action.dataset.id); break;
        case 'share-product': {
            const shareData = { title: action.dataset.title || 'ReMarket listing', url: `${location.origin}/product/${encodeURIComponent(action.dataset.id)}` };
            try {
                if (navigator.share) await navigator.share(shareData);
                else { await navigator.clipboard.writeText(shareData.url); toast('Listing link copied.'); }
            } catch (error) { if (error.name !== 'AbortError') toast('Unable to share this listing.', 'error'); }
            break;
        }
        case 'report-product': reportDialog('product', action.dataset.id); break;
        case 'report-user': reportDialog('user', action.dataset.id); break;
        case 'block-user':
            if (requireAuth() && confirm('Block this member? You won’t be able to message each other.')) {
                try { await api(`/users/${encodeURIComponent(action.dataset.id)}/block`, { method: 'POST' }); toast('Member blocked.'); navigate('/settings'); }
                catch (error) { toast(error.message, 'error'); }
            }
            break;
        case 'mark-sold':
            if (confirm('Mark this listing as sold?')) { try { await api(`/products/${encodeURIComponent(action.dataset.id)}/sold`, { method: 'POST' }); toast('Listing marked as sold.'); render(); } catch (error) { toast(error.message, 'error'); } }
            break;
        case 'publish':
            try { await api(`/products/${encodeURIComponent(action.dataset.id)}/publish`, { method: 'POST' }); toast('Listing submitted for review.'); render(); }
            catch (error) { toast(error.message, 'error'); }
            break;
        case 'delete-listing':
            if (confirm('Delete this listing? This can’t be undone.')) { try { await api(`/products/${encodeURIComponent(action.dataset.id)}`, { method: 'DELETE' }); toast('Listing deleted.'); render(); } catch (error) { toast(error.message, 'error'); } }
            break;
        case 'read-notification':
            try { await api(`/notifications/${encodeURIComponent(action.dataset.id)}/read`, { method: 'POST' }); state.unreadNotifications = Math.max(0, state.unreadNotifications - 1); render(); }
            catch (error) { toast(error.message, 'error'); }
            break;
        case 'use-location': useCurrentLocation(); break;
        case 'open-gallery':
            try { openGallery(JSON.parse(action.dataset.images), Number(action.dataset.index || 0)); } catch { /* Invalid gallery data */ }
            break;
        case 'gallery-prev': case 'gallery-next': {
            const images = JSON.parse(action.dataset.images);
            const index = Number(action.dataset.index) + (action.dataset.action === 'gallery-next' ? 1 : -1);
            openGallery(images, (index + images.length) % images.length);
            break;
        }
        case 'close-dialog': action.closest('dialog')?.close(); break;
        case 'sell-back':
            if (state.sellStep === 6) state.sellStep = 5;
            else state.sellStep = Math.max(1, state.sellStep - 1);
            render();
            break;
        case 'save-draft': publishListing('draft'); break;
        case 'submit-listing': publishListing('pending'); break;
        case 'signout': signOut(); break;
        case 'retry': render(); break;
        case 'finish-onboarding': localStorage.setItem('remarket_onboarded', '1'); navigate('/home'); break;
        case 'mobile-filters': document.querySelector('.filter-panel')?.classList.toggle('show-mobile'); break;
        case 'toggle-layout':
            localStorage.setItem('catalog_layout', localStorage.getItem('catalog_layout') === 'list' ? 'grid' : 'list');
            render();
            break;
        case 'show-blocked': {
            const ids = JSON.parse(action.dataset.ids || '[]');
            openDialog(`<span class="eyebrow">YOUR PRIVACY</span><h2>Blocked accounts</h2>${ids.map((id) => `<div class="blocked-row"><span>Member #${esc(id)}</span><button class="button button-outline button-small" data-action="unblock-user" data-id="${esc(id)}">Unblock</button></div>`).join('') || '<p>You have no blocked accounts.</p>'}`);
            break;
        }
        case 'unblock-user':
            try { await api(`/users/${encodeURIComponent(action.dataset.id)}/block`, { method: 'DELETE' }); toast('Member unblocked.'); document.querySelector('#action-dialog')?.close(); render(); }
            catch (error) { toast(error.message, 'error'); }
            break;
        case 'install-app': if (state.installPrompt) { state.installPrompt.prompt(); state.installPrompt = null; } else toast('Use your browser menu to install ReMarket.', 'info'); break;
        case 'show-policy': {
            const policies = {
                safety: ['Safe meetups', 'Meet in a public place, tell someone where you are going, inspect an item before paying, and keep the conversation on ReMarket. Never share bank codes or one-time passwords.'],
                privacy: ['Privacy', 'Public listings show a city and approximate area. Exact coordinates are rounded by the API and are never displayed. Profile details are visible only as needed to support a marketplace conversation. Contact support@remarket.pk for account privacy questions.'],
                terms: ['Marketplace rules', 'Sellers should post truthful descriptions, genuine photos, and accurate condition details. Do not list illegal, restricted, counterfeit, or unsafe items. Buyers and sellers arrange payment and pickup directly; report suspicious behavior from a listing or member profile.'],
            };
            const [title, body] = policies[action.dataset.policy] || policies.safety;
            openDialog(`<span class="eyebrow">REMARKET GUIDELINES</span><h2>${title}</h2><p>${body}</p><a href="mailto:support@remarket.pk" class="text-link">Contact support →</a>`);
            break;
        }
        default: break;
    }
}

async function handleSubmit(event) {
    const form = event.target.closest('form[data-form]');
    if (!form) return;
    event.preventDefault();
    const type = form.dataset.form;
    const values = formValues(form);
    setError(form, '');
    const button = form.querySelector('button[type="submit"], button:not([type])');
    if (button) { button.disabled = true; button.dataset.label = button.textContent; button.textContent = 'Please wait…'; }
    try {
        if (type === 'search') {
            const term = values.q?.trim() || '';
            navigate(`/search${term ? `?q=${encodeURIComponent(term)}` : ''}`);
        } else if (type === 'filters') {
            const params = new URLSearchParams();
            for (const key of ['categoryId', 'subcategoryId', 'minPrice', 'maxPrice', 'condition', 'city', 'area', 'radiusKm', 'sortBy']) if (values[key]) params.set(key, values[key]);
            if (form.querySelector('[name="nearby"]')?.checked) params.set('nearby', 'on');
            if (new URLSearchParams(location.search).get('q')) params.set('q', new URLSearchParams(location.search).get('q'));
            navigate(`/explore${params.size ? `?${params}` : ''}`);
        } else if (type === 'login') {
            const result = await api('/login', { method: 'POST', body: { emailOrPhone: values.emailOrPhone, password: values.password } });
            setSession(result); toast(`Welcome back, ${result.user.name.split(' ')[0]}.`); navigate('/home');
        } else if (type === 'register') {
            const result = await api('/register', { method: 'POST', body: { name: values.name, email: values.email, phone: values.phone || null, password: values.password, password_confirmation: values.password, city: values.city || null, area: values.area || null, role: 'both' } });
            setSession(result); toast('Your account is ready. Welcome to ReMarket!'); navigate('/home');
        } else if (type === 'forgot-password') {
            const result = await api('/forgot-password', { method: 'POST', body: { email: values.email } });
            toast(result.message || 'If an account matches that email, a reset link has been sent.', 'info'); navigate('/login');
        } else if (type === 'reset-password') {
            await api('/reset-password', { method: 'POST', body: values });
            toast('Your password has been reset. Sign in with your new password.'); navigate('/login');
        } else if (type === 'edit-profile') {
            const avatarFile = form.querySelector('[name="avatarFile"]')?.files?.[0];
            const avatarPath = avatarFile ? await uploadAvatar(avatarFile) : undefined;
            const result = await api('/user', { method: 'PUT', body: { name: values.name, email: values.email, phone: values.phone || null, ...(avatarPath ? { avatar: avatarPath } : {}), city: values.city || null, area: values.area || null } });
            state.user = result.user; toast('Profile updated.'); navigate('/profile');
        } else if (type === 'location-area') {
            saveLocation({ ...state.location, area: values.area.trim() }); toast('Your location has been saved.'); navigate('/home');
        } else if (type === 'listing-step') {
            const step = Number(form.dataset.step);
            delete values.images;
            Object.assign(state.sellData, values);
            state.sellData.isNegotiable = Boolean(form.querySelector('[name="isNegotiable"]')?.checked);
            if (step === 4) {
                const city = CITIES.find((item) => item.name === values.city) || CITIES[0];
                state.sellData.latitude = city.lat; state.sellData.longitude = city.lng;
                state.sellData.area = values.area || city.area;
            }
            if (step === 5) {
                if ((state.sellData.images || []).length + state.sellFiles.length < 1) throw new Error('Add at least one photo before continuing.');
                state.sellStep = 6;
            } else state.sellStep = step + 1;
            render();
        } else if (type === 'review') {
            await api(`/users/${encodeURIComponent(values.userId)}/reviews`, { method: 'POST', body: { productId: Number(values.productId), rating: Number(values.rating), comment: values.comment || null } });
            toast('Thanks for sharing your experience.'); render();
        } else if (type === 'report') {
            const payload = { reason: values.reason, details: values.details || null };
            if (form.dataset.type === 'product') payload.productId = Number(form.dataset.id);
            else payload.reportedUserId = Number(form.dataset.id);
            await api('/reports', { method: 'POST', body: payload });
            document.querySelector('#action-dialog')?.close(); toast('Report sent. Thank you for helping keep ReMarket safe.');
        } else if (type === 'chat') {
            const image = form.querySelector('[name="image"]')?.files?.[0];
            let body;
            if (image) {
                const imageUrl = await uploadImage(image);
                body = { messageType: 'image', imageUrl, content: values.content || '' };
            } else {
                if (!values.content?.trim()) throw new Error('Write a message before sending.');
                body = { messageType: 'text', content: values.content.trim() };
            }
            await api(`/conversations/${encodeURIComponent(form.dataset.id)}/messages`, { method: 'POST', body });
            const input = form.querySelector('[name="content"]'); if (input) input.value = '';
            const imageInput = form.querySelector('[name="image"]'); if (imageInput) imageInput.value = '';
            await refreshChatMessages(form.dataset.id);
        }
    } catch (error) {
        setError(form, error.message);
        if (!form.querySelector('[data-error]')) toast(error.message, 'error');
    } finally {
        if (button?.isConnected) { button.disabled = false; button.textContent = button.dataset.label || 'Continue'; }
    }
}

async function useCurrentLocation() {
    if (!navigator.geolocation) { toast('This browser does not support location access.', 'error'); return; }
    toast('Finding your nearest city…', 'info');
    navigator.geolocation.getCurrentPosition((position) => {
        const { latitude: lat, longitude: lng } = position.coords;
        const radians = (degrees) => degrees * Math.PI / 180;
        const nearest = CITIES.map((city) => {
            const deltaLat = radians(city.lat - lat);
            const deltaLng = radians(city.lng - lng);
            const term = Math.sin(deltaLat / 2) ** 2 + Math.cos(radians(lat)) * Math.cos(radians(city.lat)) * Math.sin(deltaLng / 2) ** 2;
            return { ...city, distance: 6371 * 2 * Math.atan2(Math.sqrt(term), Math.sqrt(1 - term)) };
        }).sort((a, b) => a.distance - b.distance)[0];
        saveLocation({ ...nearest, lat, lng });
        toast(`Location set near ${nearest.name}.`);
        render();
    }, () => toast('Location access wasn’t available. Choose a city instead.', 'error'), { enableHighAccuracy: false, timeout: 8000 });
}

function loadScript(src) {
    return new Promise((resolve, reject) => {
        const existing = [...document.scripts].find((script) => script.src === src);
        if (existing) { resolve(); return; }
        const script = document.createElement('script');
        script.src = src;
        script.onload = resolve;
        script.onerror = () => reject(new Error('Firebase messaging could not be loaded.'));
        document.head.append(script);
    });
}

async function enablePushNotifications() {
    if (!requireAuth()) throw new Error('Sign in before enabling notifications.');
    const config = window.__REMARKET_FIREBASE__ || {};
    if (!config.apiKey || !config.projectId || !config.messagingSenderId || !config.appId || !config.vapidKey) {
        throw new Error('Push notifications need Firebase web settings from your administrator.');
    }
    if (!('Notification' in window) || !('serviceWorker' in navigator)) throw new Error('This browser does not support push notifications.');
    const permission = await Notification.requestPermission();
    if (permission !== 'granted') throw new Error('Allow notifications in your browser settings to turn this on.');
    await loadScript('https://www.gstatic.com/firebasejs/13.3.0/firebase-app-compat.js');
    await loadScript('https://www.gstatic.com/firebasejs/13.3.0/firebase-messaging-compat.js');
    if (!firebase.apps.length) {
        const { vapidKey, ...firebaseConfig } = config;
        firebase.initializeApp(firebaseConfig);
    }
    const registration = await navigator.serviceWorker.register('/push/firebase-messaging-sw.js', { scope: '/push/' });
    const messaging = firebase.messaging();
    const token = await messaging.getToken({ vapidKey: config.vapidKey, serviceWorkerRegistration: registration });
    if (!token) throw new Error('Firebase did not provide a notification token for this device.');
    await api('/devices/token', { method: 'POST', body: { token, platform: 'web' } });
    localStorage.setItem('remarket_fcm_token', token);
    localStorage.setItem('remarket_notifications', 'on');
    if (!state.firebaseMessaging) {
        state.firebaseMessaging = messaging;
        messaging.onMessage((payload) => {
            const title = payload.notification?.title || 'ReMarket';
            toast(`${title}${payload.notification?.body ? ` — ${payload.notification.body}` : ''}`, 'info');
            loadBadges();
        });
    }
}

async function disablePushNotifications() {
    const token = localStorage.getItem('remarket_fcm_token');
    if (token && state.user) await api('/devices/token', { method: 'DELETE', body: { token } });
    localStorage.removeItem('remarket_fcm_token');
    localStorage.setItem('remarket_notifications', 'off');
}

document.addEventListener('click', handleClick);
document.addEventListener('submit', handleSubmit);
document.addEventListener('change', async (event) => {
    if (event.target.matches('[data-action="theme-toggle"]')) {
        const theme = event.target.checked ? 'dark' : 'light';
        localStorage.setItem('remarket_theme', theme);
        document.documentElement.dataset.theme = theme;
        render();
    }
    if (event.target.matches('[data-action="notification-toggle"]')) {
        event.target.disabled = true;
        try {
            if (event.target.checked) await enablePushNotifications();
            else await disablePushNotifications();
            render();
            toast(event.target.checked ? 'Push notifications are on for this device.' : 'Push notifications are off.');
        } catch (error) {
            localStorage.setItem('remarket_notifications', 'off');
            toast(error.message, 'error');
            render();
        }
    }
    if (event.target.matches('input[name="images"]')) {
        const previews = document.querySelector('[data-preview]');
        if (!previews) return;
        const chosen = Array.from(event.target.files || []);
        if ((state.sellData.images || []).length + state.sellFiles.length + chosen.length > 10) {
            toast('Choose no more than 10 photos.', 'error');
            event.target.value = '';
            return;
        }
        state.sellFiles.push(...chosen);
        event.target.value = '';
        const existing = state.sellData.images || [];
        previews.innerHTML = [...existing.map((src) => ({ src, key: `existing:${src}` })), ...state.sellFiles.map((file, index) => ({ src: URL.createObjectURL(file), key: index }))].map((item) => `<div>${imageMarkup(item.src, 'Listing photo')}<button type="button" data-remove-image="${esc(item.key)}">×</button></div>`).join('');
    }
    if (event.target.matches('select[name="city"]') && event.target.form?.dataset.form === 'listing-step') {
        const city = CITIES.find((item) => item.name === event.target.value);
        if (city) {
            event.target.form.querySelector('[name="latitude"]').value = city.lat;
            event.target.form.querySelector('[name="longitude"]').value = city.lng;
        }
    }
    if (event.target.matches('select[name="categoryId"]') && ['listing-step', 'filters'].includes(event.target.form?.dataset.form)) {
        const subcategory = event.target.form.querySelector('select[name="subcategoryId"]');
        const children = state.categories.filter((item) => item.parentId && (!event.target.value || String(item.parentId) === String(event.target.value)));
        if (subcategory) subcategory.innerHTML = `<option value="">Choose a subcategory</option>${children.map((item) => `<option value="${esc(item.id)}">${esc(item.name)}</option>`).join('')}`;
    }
    if (event.target.matches('input[name="avatarFile"]')) {
        const image = event.target.files?.[0];
        if (image) {
            const preview = event.target.closest('.avatar-edit-preview')?.querySelector('.avatar');
            if (preview) preview.innerHTML = imageMarkup(URL.createObjectURL(image), 'Profile photo');
        }
    }
});
document.addEventListener('input', (event) => {
    if (event.target.matches('.chat-compose textarea')) {
        event.target.style.height = 'auto';
        event.target.style.height = `${Math.min(event.target.scrollHeight, 120)}px`;
    }
});
document.addEventListener('error', (event) => {
    const image = event.target;
    if (image instanceof HTMLImageElement && !image.dataset.fallback) {
        image.dataset.fallback = 'true';
        image.src = FALLBACK_IMAGE;
    }
}, true);
window.addEventListener('popstate', render);
window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    state.installPrompt = event;
    document.body.classList.add('install-available');
});
window.addEventListener('appinstalled', () => toast('ReMarket is installed on your device.'));

async function start() {
    document.documentElement.dataset.theme = localStorage.getItem('remarket_theme') || 'light';
    localStorage.removeItem('remarket_token');
    localStorage.removeItem('remarket_user');
    try {
        const result = await api('/user');
        state.user = result.user;
        const favorites = await api('/favorites');
        state.favorites = new Set((favorites.data || []).map((item) => String(item.productId)));
        loadBadges();
    } catch { state.user = null; }
    try { state.categories = await api('/categories').then((result) => result.data || []); } catch { state.categories = []; }
    if ('serviceWorker' in navigator) navigator.serviceWorker.register('/service-worker.js').catch(() => {});
    await render();
}

start();
