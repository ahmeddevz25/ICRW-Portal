/**
 * ICRW Smooth No-Refresh SPA Navigation Engine
 * Provides instant, flicker-free page transitions with persistent Sidebar/Navbar,
 * top progress bar, hover prefetching, Back/Forward history sync, and automatic
 * script/listener/DataTable lifecycle management for both Admin & Public portals.
 */
(function () {
    'use strict';

    if (window.__icrwSpaInitialized) return;
    window.__icrwSpaInitialized = true;

    const CONTAINER_ID = 'icrw-spa-container';
    const SCRIPTS_ID = 'icrw-spa-scripts';
    const MODALS_ID = 'icrw-spa-modals';
    const STYLES_START_META = 'meta[name="icrw-spa-styles-start"]';
    const STYLES_END_META = 'meta[name="icrw-spa-styles-end"]';

    const EXCLUDED_PATH_PATTERNS = [
        /\/logout(\/|$)/i,
        /\/export(\/|$)/i,
        /\/clear-cache(\/|$)/i,
        /\/sitemap\.xml$/i,
        /\/admin\/login(\/|$)/i,
        /\/site-down(\/|$)/i,
        /\/site-up(\/|$)/i,
    ];

    const loadedExternalScripts = new Set();
    document.querySelectorAll('script[src]').forEach(function (s) {
        if (s.src) loadedExternalScripts.add(s.src);
    });

    // Tiny hover-prefetch cache (URL -> { html, finalUrl, ts })
    const prefetchCache = new Map();
    const PREFETCH_TTL_MS = 12000;
    let isNavigating = false;
    let activeAbortController = null;
    let progressTimer = null;

    // Registry for page-scoped cleanup callbacks (timers, charts, intervals)
    window.__icrwSpaCleanups = window.__icrwSpaCleanups || [];
    window.icrwSpaRegisterCleanup = function (fn) {
        if (typeof fn === 'function') {
            window.__icrwSpaCleanups.push(fn);
        }
    };

    // Inject Top Progress Bar & Transition CSS
    function ensureProgressUI() {
        if (document.getElementById('icrw-spa-progress')) return;

        const style = document.createElement('style');
        style.id = 'icrw-spa-ui-style';
        style.textContent = [
            '#icrw-spa-progress {',
            '  position: fixed;',
            '  top: 0;',
            '  left: 0;',
            '  height: 3px;',
            '  width: 0%;',
            '  z-index: 99999999;',
            '  background: linear-gradient(90deg, #092145 0%, #c5a869 60%, #10b981 100%);',
            '  box-shadow: 0 0 10px rgba(197, 168, 105, 0.75);',
            '  opacity: 0;',
            '  pointer-events: none;',
            '  transition: width 220ms cubic-bezier(0.22, 1, 0.36, 1), opacity 240ms ease;',
            '}',
            '#icrw-spa-container {',
            '  transition: opacity 170ms ease, transform 200ms cubic-bezier(0.22, 1, 0.36, 1);',
            '  will-change: opacity, transform;',
            '}',
            '#icrw-spa-container.icrw-spa-leaving {',
            '  opacity: 0.38;',
            '  transform: translateY(4px);',
            '}',
            '#icrw-spa-container.icrw-spa-entering {',
            '  opacity: 0;',
            '  transform: translateY(8px);',
            '  transition: none;',
            '}',
        ].join('\n');
        document.head.appendChild(style);

        const bar = document.createElement('div');
        bar.id = 'icrw-spa-progress';
        document.body.appendChild(bar);
    }

    function startProgress() {
        ensureProgressUI();
        const bar = document.getElementById('icrw-spa-progress');
        if (!bar) return;
        clearInterval(progressTimer);
        bar.style.transition = 'none';
        bar.style.width = '0%';
        bar.style.opacity = '1';
        void bar.offsetWidth;
        bar.style.transition = 'width 260ms cubic-bezier(0.22, 1, 0.36, 1), opacity 220ms ease';
        let pct = 22;
        bar.style.width = pct + '%';
        progressTimer = setInterval(function () {
            pct = Math.min(86, pct + (90 - pct) * 0.14);
            bar.style.width = pct.toFixed(1) + '%';
        }, 180);
    }

    function finishProgress() {
        const bar = document.getElementById('icrw-spa-progress');
        clearInterval(progressTimer);
        if (!bar) return;
        bar.style.width = '100%';
        setTimeout(function () {
            bar.style.opacity = '0';
            setTimeout(function () {
                bar.style.width = '0%';
            }, 240);
        }, 140);
    }

    function isSamePageHashOnly(urlObj) {
        return (
            urlObj.origin === window.location.origin &&
            urlObj.pathname.replace(/\/+$/, '') === window.location.pathname.replace(/\/+$/, '') &&
            urlObj.search === window.location.search &&
            urlObj.hash !== ''
        );
    }

    function shouldInterceptLink(anchor, event) {
        if (!anchor || !anchor.href) return false;
        if (event && (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)) {
            return false;
        }
        if (anchor.hasAttribute('download') || anchor.hasAttribute('data-no-spa')) return false;
        const target = (anchor.getAttribute('target') || '').trim().toLowerCase();
        if (target && target !== '_self') return false;

        const rawHref = (anchor.getAttribute('href') || '').trim();
        if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) {
            return false;
        }

        if (anchor.hasAttribute('data-bs-toggle') || anchor.hasAttribute('data-toggle')) {
            return false;
        }

        let urlObj;
        try {
            urlObj = new URL(anchor.href, window.location.origin);
        } catch (e) {
            return false;
        }

        if (urlObj.origin !== window.location.origin) return false;
        if (isSamePageHashOnly(urlObj)) return false;

        for (let i = 0; i < EXCLUDED_PATH_PATTERNS.length; i++) {
            if (EXCLUDED_PATH_PATTERNS[i].test(urlObj.pathname)) {
                return false;
            }
        }

        return !!document.getElementById(CONTAINER_ID);
    }

    function cleanupBeforeSwap() {
        // 1. Run any page-registered cleanups
        while (window.__icrwSpaCleanups.length) {
            const fn = window.__icrwSpaCleanups.pop();
            try { fn(); } catch (e) {}
        }

        // 2. Close mobile menus / open Bootstrap modals cleanly
        try {
            if (typeof window.closeMobileMenu === 'function') window.closeMobileMenu();
        } catch (e) {}
        document.documentElement.classList.remove('layout-menu-expanded');

        document.querySelectorAll('.modal.show').forEach(function (modalEl) {
            try {
                if (window.bootstrap && window.bootstrap.Modal) {
                    const inst = window.bootstrap.Modal.getInstance(modalEl);
                    if (inst) inst.hide();
                }
            } catch (e) {}
            modalEl.classList.remove('show');
            modalEl.style.display = 'none';
        });
        document.querySelectorAll('.modal-backdrop').forEach(function (b) { b.remove(); });
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';

        // 3. Destroy active jQuery DataTables to prevent leaks
        try {
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.DataTable) {
                const tables = window.jQuery.fn.DataTable.tables({ visible: false, api: true });
                if (tables && typeof tables.destroy === 'function') {
                    tables.destroy();
                }
            }
        } catch (e) {}

        // 4. Remove all page-scoped jQuery delegated listeners
        try {
            if (window.jQuery) {
                window.jQuery(document).off('.icrwSpaPage');
                window.jQuery(window).off('.icrwSpaPage');
            }
        } catch (e) {}
    }

    function syncHeadPageStyles(doc) {
        const curStart = document.head.querySelector(STYLES_START_META);
        const curEnd = document.head.querySelector(STYLES_END_META);
        const newStart = doc.head.querySelector(STYLES_START_META);
        const newEnd = doc.head.querySelector(STYLES_END_META);

        if (!curStart || !curEnd || !newStart || !newEnd) return;

        // Remove old page-specific head styles
        let node = curStart.nextSibling;
        while (node && node !== curEnd) {
            const next = node.nextSibling;
            node.remove();
            node = next;
        }

        // Insert new page-specific head styles
        let newNode = newStart.nextSibling;
        while (newNode && newNode !== newEnd) {
            if (newNode.nodeType === 1) {
                document.head.insertBefore(document.importNode(newNode, true), curEnd);
            }
            newNode = newNode.nextSibling;
        }
    }

    function syncAdminChrome(doc) {
        // Update top navbar page title
        const curTitle = document.getElementById('adminPageTitle');
        const newTitle = doc.getElementById('adminPageTitle');
        if (curTitle && newTitle) {
            curTitle.innerHTML = newTitle.innerHTML;
        }

        // Update active state on persistent sidebar without re-rendering sidebar
        const curSidebar = document.getElementById('layout-menu');
        const newSidebar = doc.getElementById('layout-menu');
        if (curSidebar && newSidebar) {
            const activeHrefs = new Set();
            newSidebar.querySelectorAll('li.menu-item.active > a.menu-link').forEach(function (a) {
                activeHrefs.add(a.getAttribute('href'));
            });
            curSidebar.querySelectorAll('li.menu-item').forEach(function (li) {
                const link = li.querySelector(':scope > a.menu-link');
                const href = link ? link.getAttribute('href') : null;
                li.classList.toggle('active', !!(href && activeHrefs.has(href)));
            });

            // Keep pending registration badge synced
            const curBadge = document.getElementById('sidebarPendingRegBadge');
            const newBadge = doc.getElementById('sidebarPendingRegBadge');
            if (curBadge && newBadge) {
                curBadge.className = newBadge.className;
                curBadge.textContent = newBadge.textContent;
                curBadge.setAttribute('data-count', newBadge.getAttribute('data-count') || '0');
            }
        }
    }

    function syncPublicChrome(doc) {
        // Sync sticky header nav links & active state (so #about vs /#about always matches current page)
        const curNav = document.querySelector('header.main-header .main-menu ul.navigation');
        const newNav = doc.querySelector('header.main-header .main-menu ul.navigation');
        if (curNav && newNav) {
            curNav.innerHTML = newNav.innerHTML;
        }

        const curCta = document.querySelector('header.main-header .header-cta-btn');
        const newCta = doc.querySelector('header.main-header .header-cta-btn');
        if (curCta && newCta) {
            curCta.setAttribute('href', newCta.getAttribute('href') || '#single-workshop');
        }

        // Update body class cleanly (e.g. faculty / workshop-details classes)
        if (doc.body && typeof doc.body.className === 'string') {
            document.body.className = doc.body.className;
        }
        document.documentElement.classList.remove('is-loading');

        // Sync page-specific modals (@stack('modals'))
        const curModals = document.getElementById(MODALS_ID);
        const newModals = doc.getElementById(MODALS_ID);
        if (curModals && newModals) {
            curModals.innerHTML = newModals.innerHTML;
        }
    }

    function loadExternalScript(src) {
        if (loadedExternalScripts.has(src)) {
            return Promise.resolve();
        }
        return new Promise(function (resolve) {
            const s = document.createElement('script');
            s.src = src;
            s.async = false;
            s.onload = function () {
                loadedExternalScripts.add(src);
                resolve();
            };
            s.onerror = function () {
                resolve();
            };
            document.body.appendChild(s);
        });
    }

    function extractTopLevelFunctionNames(code) {
        const names = new Set();
        const re = /(?:^|[\r\n;{}])\s*(?:async\s+)?function\s+([A-Za-z_$][A-Za-z0-9_$]*)\s*\(/g;
        let m;
        while ((m = re.exec(code)) !== null) {
            names.add(m[1]);
        }
        return Array.from(names);
    }

    function executeInlineScript(code) {
        if (!code || !code.trim()) return;

        // Export top-level function declarations to window so HTML onclick="..." keeps working
        const fnNames = extractTopLevelFunctionNames(code);
        const exportsCode = fnNames
            .map(function (name) {
                return 'if (typeof ' + name + ' === "function") window.' + name + ' = ' + name + ';';
            })
            .join('\n');

        const wrapped = '(function(){\n' + code + '\n' + exportsCode + '\n})();';
        const scriptEl = document.createElement('script');
        scriptEl.textContent = wrapped;
        document.body.appendChild(scriptEl);
        scriptEl.remove();
    }

    async function runPageScripts(scriptsContainer) {
        if (!scriptsContainer) return;

        const scriptNodes = Array.from(scriptsContainer.querySelectorAll('script'));
        if (!scriptNodes.length) return;

        // Collect DOMContentLoaded & jQuery ready callbacks so they run right away with namespaced listeners
        const deferredDomReady = [];
        const origDocAddListener = document.addEventListener.bind(document);
        const origJqOn = (window.jQuery && window.jQuery.fn) ? window.jQuery.fn.on : null;
        const origJqReady = (window.jQuery && window.jQuery.fn) ? window.jQuery.fn.ready : null;

        function namespaceEvents(events) {
            if (typeof events !== 'string') return events;
            return events
                .split(/\s+/)
                .filter(Boolean)
                .map(function (ev) {
                    return ev.indexOf('.icrwSpaPage') !== -1 ? ev : ev + '.icrwSpaPage';
                })
                .join(' ');
        }

        function enableListenerCapture() {
            document.addEventListener = function (type, listener, options) {
                if (type === 'DOMContentLoaded' && typeof listener === 'function') {
                    deferredDomReady.push(listener);
                    return;
                }
                return origDocAddListener(type, listener, options);
            };

            if (origJqOn) {
                window.jQuery.fn.on = function (types) {
                    const isGlobalTarget = this.length === 1 && (this[0] === document || this[0] === window);
                    if (isGlobalTarget) {
                        const args = Array.prototype.slice.call(arguments);
                        if (typeof types === 'string') {
                            args[0] = namespaceEvents(types);
                        } else if (types && typeof types === 'object') {
                            const mapped = {};
                            Object.keys(types).forEach(function (k) {
                                mapped[namespaceEvents(k)] = types[k];
                            });
                            args[0] = mapped;
                        }
                        return origJqOn.apply(this, args);
                    }
                    return origJqOn.apply(this, arguments);
                };
            }

            if (origJqReady) {
                window.jQuery.fn.ready = function (fn) {
                    if (typeof fn === 'function') {
                        deferredDomReady.push(function () { fn.call(document, window.jQuery); });
                        return this;
                    }
                    return origJqReady.apply(this, arguments);
                };
            }
        }

        function disableListenerCapture() {
            document.addEventListener = origDocAddListener;
            if (origJqOn) {
                window.jQuery.fn.on = origJqOn;
            }
            if (origJqReady) {
                window.jQuery.fn.ready = origJqReady;
            }
        }

        for (let i = 0; i < scriptNodes.length; i++) {
            const node = scriptNodes[i];
            if (node.hasAttribute('data-spa-skip')) continue;
            const type = (node.getAttribute('type') || '').trim().toLowerCase();
            if (type && type !== 'text/javascript' && type !== 'application/javascript' && type !== 'module') {
                continue;
            }
            if (node.src) {
                await loadExternalScript(node.src);
            } else {
                enableListenerCapture();
                try {
                    executeInlineScript(node.textContent || '');
                } catch (err) {
                    console.warn('[ICRW SPA] Script execution notice:', err);
                } finally {
                    disableListenerCapture();
                }
            }
        }

        // Run queued DOMContentLoaded handlers with namespaced capture still active
        if (deferredDomReady.length) {
            enableListenerCapture();
            try {
                deferredDomReady.forEach(function (fn) {
                    try { fn(); } catch (err) { console.warn('[ICRW SPA] Ready handler notice:', err); }
                });
            } finally {
                disableListenerCapture();
            }
        }
    }

    function runPublicPostSwapHooks(urlObj) {
        // Trigger reveal animations on inner pages (Faculty, Workshop Details, Student Portal, Custom CMS Pages)
        const revealEls = document.querySelectorAll(
            '.reveal-on-scroll, .reveal-slide-left, .reveal-slide-right, .reveal-scale-up, .stream-item-reveal, .stagger-child'
        );
        if (revealEls.length) {
            if ('IntersectionObserver' in window) {
                const obs = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            obs.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.02 });
                revealEls.forEach(function (el) { obs.observe(el); });
            } else {
                revealEls.forEach(function (el) { el.classList.add('is-visible'); });
            }
        }

        // Ensure hero entrance is immediately active when returning to Home via SPA (no preloader wait)
        const hero = document.querySelector('.hero-icrw-banner');
        if (hero) {
            hero.classList.add('hero-entrance-active');
        }

        // Scroll to hash target or top of page
        if (urlObj.hash) {
            setTimeout(function () {
                if (typeof window.smoothScrollToTarget === 'function') {
                    window.smoothScrollToTarget(urlObj.hash);
                } else {
                    const target = document.querySelector(urlObj.hash);
                    if (target) target.scrollIntoView({ behavior: 'smooth' });
                }
            }, 80);
        } else {
            window.scrollTo({ top: 0, behavior: 'instant' });
        }
    }

    async function fetchPageHtml(url, useCache) {
        const cached = prefetchCache.get(url);
        if (useCache && cached && Date.now() - cached.ts < PREFETCH_TTL_MS) {
            prefetchCache.delete(url);
            return cached;
        }

        if (activeAbortController) {
            try { activeAbortController.abort(); } catch (e) {}
        }
        activeAbortController = new AbortController();

        const res = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-ICRW-SPA': '1',
                'Accept': 'text/html, application/xhtml+xml',
            },
            signal: activeAbortController.signal,
        });

        const contentType = res.headers.get('content-type') || '';
        if (!res.ok || !contentType.includes('text/html')) {
            return { fallback: true, finalUrl: res.url || url };
        }

        const html = await res.text();
        return { html: html, finalUrl: res.url || url, ts: Date.now() };
    }

    async function navigate(url, pushHistory) {
        if (isNavigating) return;

        let targetUrlObj;
        try {
            targetUrlObj = new URL(url, window.location.origin);
        } catch (e) {
            window.location.href = url;
            return;
        }

        const currentContainer = document.getElementById(CONTAINER_ID);
        if (!currentContainer) {
            window.location.href = url;
            return;
        }

        isNavigating = true;
        startProgress();
        currentContainer.classList.add('icrw-spa-leaving');

        try {
            const payload = await fetchPageHtml(targetUrlObj.href, true);
            if (!payload || payload.fallback || !payload.html) {
                window.location.href = (payload && payload.finalUrl) ? payload.finalUrl : targetUrlObj.href;
                return;
            }

            const parser = new DOMParser();
            const doc = parser.parseFromString(payload.html, 'text/html');
            const newContainer = doc.getElementById(CONTAINER_ID);

            // If target page uses a different layout (e.g. Admin <-> Public or Login redirect), do normal navigation
            if (!newContainer || newContainer.getAttribute('data-spa-mode') !== currentContainer.getAttribute('data-spa-mode')) {
                window.location.href = payload.finalUrl || targetUrlObj.href;
                return;
            }

            const mode = currentContainer.getAttribute('data-spa-mode');
            const finalUrlObj = new URL(payload.finalUrl || targetUrlObj.href, window.location.origin);
            if (targetUrlObj.hash && !finalUrlObj.hash) {
                finalUrlObj.hash = targetUrlObj.hash;
            }

            // Cleanup previous page instances & delegated handlers
            cleanupBeforeSwap();

            // Update document title & CSRF token
            if (doc.title) document.title = doc.title;
            const curCsrf = document.querySelector('meta[name="csrf-token"]');
            const newCsrf = doc.querySelector('meta[name="csrf-token"]');
            if (curCsrf && newCsrf) {
                curCsrf.setAttribute('content', newCsrf.getAttribute('content') || '');
            }

            // Sync page-specific <head> styles
            syncHeadPageStyles(doc);

            // Swap main container with smooth enter animation
            currentContainer.classList.remove('icrw-spa-leaving');
            currentContainer.classList.add('icrw-spa-entering');
            currentContainer.innerHTML = newContainer.innerHTML;

            // Sync persistent chrome
            if (mode === 'admin') {
                syncAdminChrome(doc);
            } else {
                syncPublicChrome(doc);
            }

            // Update browser URL history
            if (pushHistory) {
                window.history.pushState({ icrwSpa: true, url: finalUrlObj.href }, '', finalUrlObj.href);
            }

            // Force reflow then animate in
            void currentContainer.offsetWidth;
            currentContainer.classList.remove('icrw-spa-entering');

            // Update & execute page-specific scripts (#icrw-spa-scripts + any inline scripts inside container)
            const curScripts = document.getElementById(SCRIPTS_ID);
            const newScripts = doc.getElementById(SCRIPTS_ID);
            if (curScripts && newScripts) {
                curScripts.innerHTML = newScripts.innerHTML;
                await runPageScripts(curScripts);
            }
            // Also run any scripts embedded directly inside #icrw-spa-container
            await runPageScripts(currentContainer);

            // Scroll & reveal handling
            if (mode === 'admin') {
                window.scrollTo({ top: 0, behavior: 'instant' });
            } else {
                runPublicPostSwapHooks(finalUrlObj);
            }

            finishProgress();
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            console.warn('[ICRW SPA] Falling back to standard navigation:', err);
            window.location.href = targetUrlObj.href;
        } finally {
            isNavigating = false;
            const container = document.getElementById(CONTAINER_ID);
            if (container) {
                container.classList.remove('icrw-spa-leaving', 'icrw-spa-entering');
            }
        }
    }

    // Intercept internal link clicks
    document.addEventListener('click', function (e) {
        const anchor = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!anchor) return;
        if (!shouldInterceptLink(anchor, e)) return;

        e.preventDefault();
        navigate(anchor.href, true);
    });

    // Lightweight Hover Prefetch (makes clicks feel instantaneous!)
    let hoverTimer = null;
    document.addEventListener('mouseenter', function (e) {
        const anchor = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!anchor || !shouldInterceptLink(anchor, null)) return;

        clearTimeout(hoverTimer);
        const href = anchor.href;
        if (prefetchCache.has(href)) return;

        hoverTimer = setTimeout(function () {
            fetch(href, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-ICRW-SPA': '1', 'Accept': 'text/html' },
            })
                .then(function (r) {
                    if (!r.ok || !(r.headers.get('content-type') || '').includes('text/html')) return null;
                    return r.text().then(function (html) {
                        return { html: html, finalUrl: r.url || href, ts: Date.now() };
                    });
                })
                .then(function (entry) {
                    if (entry) {
                        if (prefetchCache.size > 12) {
                            const firstKey = prefetchCache.keys().next().value;
                            prefetchCache.delete(firstKey);
                        }
                        prefetchCache.set(href, entry);
                    }
                })
                .catch(function () {});
        }, 90);
    }, true);

    // Support browser Back / Forward buttons smoothly
    window.addEventListener('popstate', function () {
        if (!document.getElementById(CONTAINER_ID)) return;
        navigate(window.location.href, false);
    });

    // Support initial cold-load page script namespacing so first-page listeners also clean up on swap
    let coldCaptureOrigOn = null;
    let coldCaptureOrigReady = null;
    window.icrwSpaCaptureStart = function () {
        if (!window.jQuery || !window.jQuery.fn || coldCaptureOrigOn) return;
        coldCaptureOrigOn = window.jQuery.fn.on;
        coldCaptureOrigReady = window.jQuery.fn.ready;

        function patchedOn(types) {
            const isGlobalTarget = this.length === 1 && (this[0] === document || this[0] === window);
            if (isGlobalTarget) {
                const args = Array.prototype.slice.call(arguments);
                const addNs = function (evStr) {
                    return String(evStr)
                        .split(/\s+/)
                        .filter(Boolean)
                        .map(function (ev) {
                            return ev.indexOf('.icrwSpaPage') !== -1 ? ev : ev + '.icrwSpaPage';
                        })
                        .join(' ');
                };
                if (typeof types === 'string') {
                    args[0] = addNs(types);
                } else if (types && typeof types === 'object') {
                    const mapped = {};
                    Object.keys(types).forEach(function (k) {
                        mapped[addNs(k)] = types[k];
                    });
                    args[0] = mapped;
                }
                return coldCaptureOrigOn.apply(this, args);
            }
            return coldCaptureOrigOn.apply(this, arguments);
        }

        window.jQuery.fn.on = patchedOn;
        window.jQuery.fn.ready = function (fn) {
            if (typeof fn === 'function') {
                return coldCaptureOrigReady.call(this, function () {
                    const prevOn = window.jQuery.fn.on;
                    window.jQuery.fn.on = patchedOn;
                    try {
                        return fn.apply(this, arguments);
                    } finally {
                        window.jQuery.fn.on = prevOn;
                    }
                });
            }
            return coldCaptureOrigReady.apply(this, arguments);
        };
    };

    window.icrwSpaCaptureEnd = function () {
        if (window.jQuery && window.jQuery.fn && coldCaptureOrigOn) {
            window.jQuery.fn.on = coldCaptureOrigOn;
            window.jQuery.fn.ready = coldCaptureOrigReady;
            coldCaptureOrigOn = null;
            coldCaptureOrigReady = null;
        }
    };

    // Expose programmatic helper
    window.icrwSpaNavigate = function (url) {
        navigate(url, true);
    };
})();
