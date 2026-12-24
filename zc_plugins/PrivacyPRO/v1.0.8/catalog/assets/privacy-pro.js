/* Copyright 2026 PRO-Webs, Inc. | SPDX-License-Identifier: GPL-2.0-only */
(() => {
    'use strict';

    const bootstrap = document.currentScript;
    const config = JSON.parse(bootstrap.dataset.config);
    const categories = Object.keys(config.categories);
    const optional = categories.filter(category => category !== 'essential');
    const gpc = navigator.globalPrivacyControl === true;
    const day = 86400000;
    const lifetime = Math.min(365, Math.max(1, Number(config.days) || 180)) * day;
    const allowed = new Map();
    const activated = new Set();
    const switches = new Map();
    const managedScripts = Array.from(document.querySelectorAll('script[type="text/plain"][data-privacy-pro]'));
    let current = readChoice();
    let googleTagRequest;

    function readChoice() {
        try {
            const saved = JSON.parse(localStorage.getItem(config.storageKey));
            if (saved?.revision === config.revision && Number.isFinite(saved.date)
                && saved.date <= Date.now() && Date.now() - saved.date < lifetime
                && optional.every(category => typeof saved[category] === 'boolean')) {
                return saved;
            }
        } catch {
            // Browsers can restrict access to local storage.
        }
        return null;
    }

    function storeChoice(choice) {
        try {
            localStorage.setItem(config.storageKey, JSON.stringify(choice));
        } catch {
            try {
                // Clear any older choice that could be restored after navigation.
                localStorage.removeItem(config.storageKey);
            } catch {
                // The choice still applies to this page.
            }
        }
    }

    function effective(choice, category) {
        return category === 'essential' || (choice?.[category] === true && !(gpc && category === 'advertising'));
    }

    function expireCookies(category) {
        const rules = [...config.categories[category].cookies];
        if (category === 'analytics' && config.ga4) {
            rules.push('_ga', '_ga_' + config.ga4.slice(2));
        }
        for (const rule of rules) {
            const [name, path, domain] = rule.split('|');
            if (!/^[A-Za-z0-9_.-]+$/.test(name)
                || (path && !/^\/[A-Za-z0-9_./%~-]*$/.test(path))
                || (domain && !/^\.?[A-Za-z0-9.-]+$/.test(domain))) {
                continue;
            }
            for (const cookiePath of new Set(path ? [path] : ['/', config.storePath])) {
                const cookie = name + '=; Max-Age=0; Path=' + cookiePath;
                const domains = domain ? [domain] : [''];
                if (!domain && category === 'analytics' && config.ga4 && (name === '_ga' || name === '_ga_' + config.ga4.slice(2))) {
                    const host = location.hostname.split('.');
                    while (host.length > 1) {
                        domains.push(host.join('.'));
                        host.shift();
                    }
                }
                for (const scope of domains) {
                    document.cookie = cookie + (scope ? '; Domain=' + scope : '');
                }
            }
        }
    }

    function safeScriptUrl(value) {
        if (!value || /[\u0000-\u0020\u007F\\]/.test(value)) {
            return null;
        }
        try {
            const url = new URL(value, location.origin);
            const localPath = value.startsWith('/') && !value.startsWith('//') && url.origin === location.origin;
            const absoluteHttps = /^https:\/\//i.test(value) && url.protocol === 'https:';
            return (localPath || absoluteHttps) && !url.username && !url.password ? url.href : null;
        } catch {
            return null;
        }
    }

    function insertScript(source, inline = '') {
        const url = safeScriptUrl(source);
        if (source && !url) {
            return Promise.resolve();
        }
        const script = document.createElement('script');
        if (!url) {
            script.text = inline;
            document.head.append(script);
            return Promise.resolve();
        }
        return new Promise(resolve => {
            script.src = url;
            script.async = false;
            script.addEventListener('load', resolve, {once: true});
            script.addEventListener('error', resolve, {once: true});
            document.head.append(script);
        });
    }

    function configureGoogleTag(id, options) {
        if (!googleTagRequest) {
            window.dataLayer = window.dataLayer || [];
            window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
            window.gtag('js', new Date());
            window.gtag(...(options ? ['config', id, options] : ['config', id]));
            googleTagRequest = insertScript('https://www.googletagmanager.com/gtag/js?id=' + id);
        } else {
            window.gtag(...(options ? ['config', id, options] : ['config', id]));
        }
        return googleTagRequest;
    }

    async function activate(category) {
        const tags = managedScripts.filter(tag => tag.dataset.privacyPro === category);
        const urls = config.categories[category].scripts;
        const useAnalytics = category === 'analytics' && /^G-[A-Z0-9]{4,20}$/.test(config.ga4);
        const useMerchant = category === 'advertising' && /^GT-[A-Z0-9]{4,20}$/.test(config.merchant_tag);
        if (activated.has(category) || (!urls.length && !tags.length && !useAnalytics && !useMerchant)) {
            return;
        }
        activated.add(category);
        if (useAnalytics) {
            window['ga-disable-' + config.ga4] = false;
            await configureGoogleTag(config.ga4, {
                allow_google_signals: false,
                allow_ad_personalization_signals: false,
            });
        }
        if (useMerchant) {
            await configureGoogleTag(config.merchant_tag);
        }
        for (const url of urls) {
            if (!allowed.get(category)) return;
            await insertScript(url);
        }
        for (const tag of tags) {
            if (!allowed.get(category)) return;
            await insertScript(tag.dataset.src || '', tag.textContent);
        }
    }

    function applyChoice(choice) {
        let reload = false;
        for (const category of optional) {
            const granted = effective(choice, category);
            if (!granted) {
                if (category === 'analytics' && config.ga4) {
                    window['ga-disable-' + config.ga4] = true;
                }
                expireCookies(category);
                reload ||= activated.has(category);
            }
            allowed.set(category, granted);
        }
        const consent = Object.freeze(Object.fromEntries(categories.map(category => [category, effective(choice, category)])));
        window.PrivacyPRO = Object.freeze({consent, open: openPanel});
        document.dispatchEvent(new CustomEvent('privacypro:change', {detail: consent}));

        if (reload) {
            // A new document stops scripts already running in the current document.
            // A fragment-only navigation would leave the old scripts alive.
            const destination = new URL(window.location.href);
            destination.hash = '';
            window.location.replace(destination.href);
            return;
        }
        for (const category of optional) {
            if (allowed.get(category)) void activate(category);
        }
    }

    function element(tag, className, label) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (label) node.textContent = label;
        return node;
    }

    function button(label, className, action) {
        const node = element('button', className, label);
        node.type = 'button';
        node.addEventListener('click', action);
        return node;
    }

    function saveChoice(mode) {
        current = {revision: config.revision, date: Date.now()};
        for (const category of optional) {
            current[category] = !(gpc && category === 'advertising')
                && (mode === 'all' || (mode === 'selected' && switches.get(category).checked));
        }
        storeChoice(current);
        dialog.close();
        applyChoice(current);
    }

    function openPanel() {
        if (config.hideUi || dialog.open) return;
        for (const [category, control] of switches) {
            control.checked = effective(current, category);
        }
        dialog.showModal();
    }

    function contrastingText(color) {
        const channels = color.slice(1).match(/../g).map(hex => parseInt(hex, 16) / 255);
        const linear = channels.map(channel => channel <= .04045 ? channel / 12.92 : ((channel + .055) / 1.055) ** 2.4);
        const luminance = linear[0] * .2126 + linear[1] * .7152 + linear[2] * .0722;
        return luminance > .179 ? '#000' : '#fff';
    }

    const root = element('div', 'privacy-pro');
    root.dataset.launcherStyle = config.launcher_style === 'tab' ? 'tab' : 'button';
    root.dataset.position = config.position === 'left' ? 'left' : 'right';
    const offset = Math.max(0, Math.min(240, Number(config.offset) || 0));
    root.style.setProperty('--pp-offset', offset + 'px');
    if (/^#[0-9a-f]{6}$/i.test(config.accent)) {
        root.style.setProperty('--pp-accent', config.accent);
        root.style.setProperty('--pp-accent-text', contrastingText(config.accent));
    }
    const launcherColors = {
        launcher_text: '--pp-launcher-text',
        launcher_hover: '--pp-launcher-hover',
        launcher_hover_text: '--pp-launcher-hover-text',
        launcher_border: '--pp-launcher-border',
        launcher_hover_border: '--pp-launcher-hover-border',
    };
    for (const [field, property] of Object.entries(launcherColors)) {
        if (/^#[0-9a-f]{6}$/i.test(config[field])) {
            root.style.setProperty(property, config[field]);
        }
    }
    if (/^#[0-9a-f]{6}$/i.test(config.launcher_hover) && !root.style.getPropertyValue('--pp-launcher-hover-text')) {
        root.style.setProperty('--pp-launcher-hover-text', contrastingText(config.launcher_hover));
    }
    if (/^[0-8]$/.test(config.launcher_border_width)) {
        root.style.setProperty('--pp-launcher-border-width', config.launcher_border_width + 'px');
    }
    if (/^[0-9]{1,2}$/.test(config.launcher_radius)) {
        root.style.setProperty('--pp-launcher-radius', config.launcher_radius + 'px');
    }
    const launcher = button(config.launcher, 'pp-launcher', openPanel);
    if (config.launcher_icon === 'thumbprint') {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        svg.setAttribute('class', 'pp-thumbprint');
        const ridges = document.createElementNS(svg.namespaceURI, 'path');
        ridges.setAttribute('d', 'M3 10a9 9 0 0 1 18 0 M2.5 14l.5-1 M6 12a6 6 0 0 1 12 0c0 4-.8 6.7-2 9 M6 13c0 2-.4 4-1.5 5.5 M9 12a3 3 0 1 1 6 0c0 4-.7 7-2.4 10 M9 14c0 2.8-.7 4.8-1.8 6.5 M12 12c0 4-.7 7.3-2 9.5 M21 13c0 2.3-.2 4.3-.8 6');
        ridges.setAttribute('fill', 'none');
        ridges.setAttribute('stroke', 'currentColor');
        ridges.setAttribute('stroke-width', '1.6');
        ridges.setAttribute('stroke-linecap', 'round');
        svg.append(ridges);
        launcher.replaceChildren(svg);
        launcher.classList.add('pp-icon-launcher');
        launcher.setAttribute('aria-label', config.launcher);
        launcher.title = config.launcher;
    }
    const dialog = element('dialog', 'pp-dialog');
    const title = element('h2', 'pp-title', config.title);
    title.id = 'privacy-pro-title';
    dialog.setAttribute('aria-labelledby', title.id);
    const close = button(config.close, 'pp-close', () => dialog.close());
    close.autofocus = true;
    const header = element('div', 'pp-header');
    header.append(title, close);
    dialog.append(header, element('p', 'pp-intro', config.intro));
    const links = element('div', 'pp-links');
    let onPolicyPage = false;
    for (const key of ['policy', 'terms']) {
        const href = config[key + '_url'];
        if (!href) continue;
        const link = element('a', '', config[key + '_label']);
        const url = new URL(href, location.origin);
        if (['https:', 'http:'].includes(url.protocol)) {
            onPolicyPage ||= url.origin === location.origin && url.pathname === location.pathname && url.search === location.search;
            link.href = url.href;
            links.append(link);
        }
    }
    dialog.append(links);
    if (gpc) dialog.append(element('p', 'pp-gpc', config.gpc_text));

    for (const category of categories) {
        const details = config.categories[category];
        const row = element('div', 'pp-category');
        const disclosure = element('details', 'pp-details');
        disclosure.append(element('summary', '', details.label), element('p', '', details.description));
        row.append(disclosure);
        if (category === 'essential') {
            row.append(element('span', 'pp-required', config.required));
        } else {
            const control = element('input', 'pp-switch');
            control.type = 'checkbox';
            control.setAttribute('role', 'switch');
            control.setAttribute('aria-label', details.label);
            control.disabled = gpc && category === 'advertising';
            switches.set(category, control);
            row.append(control);
        }
        dialog.append(row);
    }
    const actions = element('div', 'pp-actions');
    actions.append(
        button(config.reject, 'pp-decision', () => saveChoice('none')),
        button(config.accept, 'pp-decision', () => saveChoice('all')),
        button(config.save, 'pp-save', () => saveChoice('selected')),
    );
    dialog.append(actions);
    if (!config.hideUi) {
        root.append(launcher, dialog);
        document.body.append(root);
        if (config.launcher_auto_hide) {
            let lastScroll = window.scrollY;
            let revealTimer;
            window.addEventListener('scroll', () => {
                const scroll = Math.max(0, window.scrollY);
                if (scroll !== lastScroll) {
                    const hide = scroll > lastScroll && scroll > 24 && !dialog.open
                        && document.activeElement !== launcher && !launcher.matches(':hover');
                    launcher.classList.toggle('pp-scrolling', hide);
                    clearTimeout(revealTimer);
                    if (hide) revealTimer = setTimeout(() => launcher.classList.remove('pp-scrolling'), 250);
                    lastScroll = scroll;
                }
            }, {passive: true});
        }
    }

    if (gpc && current?.advertising) {
        current.advertising = false;
        storeChoice(current);
    }
    applyChoice(current);
    if (!config.hideUi && !current && config.prompt && !onPolicyPage) openPanel();

    function syncChoice() {
        current = readChoice();
        applyChoice(current);
        if (dialog.open) {
            for (const [category, control] of switches) {
                control.checked = effective(current, category);
            }
        }
    }

    window.addEventListener('storage', event => {
        if (event.key === config.storageKey || event.key === null) syncChoice();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) syncChoice();
    });
})();
