/*
 * This file is part of WSC Sulu WalkerOS Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

/*
 * Loads walker.js after consent and passes the consent state on to walkerOS (#23).
 *
 * Rendered by the Twig function wsc_elb_loader() as <script defer> with the addresses in data
 * attributes (no inline JavaScript, works under a CSP without 'unsafe-inline'). It must come after
 * wsc_cookie_consent() of the consent bundle, which provides window.wscConsent.
 *
 * Decision (#27): walker.js starts with analytics OR marketing consent. The service "walkeros" is
 * listed under analytics in the banner; if the visitor deselected it there, analytics does not
 * count for walkerOS. A missing service (banner without the entry) does not block, but warns.
 *
 * elb('walker consent', ...) is called on every state, also with false, so a withdrawal reaches
 * walkerOS (key "ga4": analytics consent and a GA4 measurement ID in data-ga4, which is appended to the
 * walker.js address as ?ga4=). The bundle scripts for videos and enhanced conversions load after walker.js. It also
 * positions the scroll markers of "page_scroll" (#32).
 */
(function (root) {
    'use strict';

    var SERVICE = 'walkeros';

    /**
     * @param {{categories: Object<string, boolean>, services: Object<string, boolean>}|null} state
     * @returns {{analytics: boolean, marketing: boolean, serviceMissing: boolean}}
     */
    function decide(state) {
        var categories = (state && state.categories) || {};
        var services = (state && state.services) || {};
        var serviceMissing = !Object.prototype.hasOwnProperty.call(services, SERVICE);

        return {
            analytics: categories.analytics === true && services[SERVICE] !== false,
            marketing: categories.marketing === true,
            serviceMissing: serviceMissing,
        };
    }

    /**
     * Appends the GA4 measurement ID to the walker.js address; the stack puts it into the script (nginx).
     * Anything that does not look like an ID is ignored, so the parameter never carries free text.
     *
     * @param {string} url
     * @param {string|null} id
     * @returns {string}
     */
    function isGa4Id(id) {
        return typeof id === 'string' && /^G-[A-Z0-9]{4,20}$/.test(id);
    }

    function withGa4(url, id) {
        return withParam(url, 'ga4', isGa4Id(id) ? id : null);
    }

    /**
     * Pixel ID of Meta or tag ID of Pinterest: digits only, like the stack accepts them.
     *
     * @param {string|null} id
     * @returns {boolean}
     */
    function isNumericId(id) {
        return typeof id === 'string' && /^[0-9]{5,20}$/.test(id);
    }

    function withParam(url, name, value) {
        if (!value) {
            return url;
        }

        return url + (url.indexOf('?') === -1 ? '?' : '&') + name + '=' + encodeURIComponent(value);
    }

    var CLICK_COOKIE_MAX_AGE = 90 * 24 * 60 * 60;

    /**
     * Domain for the click cookies: the parent of the collector host (fury.example.com -> example.com),
     * so the cookie reaches the collector subdomain. Empty when the page is not below that domain.
     *
     * @param {string} walkerUrl
     * @param {string} pageHost
     * @returns {string}
     */
    function cookieDomain(walkerUrl, pageHost) {
        var match = /^(?:[a-z][a-z0-9+.-]*:)?\/\/([^/:?#]+)/i.exec(walkerUrl);
        if (!match) {
            return '';
        }
        var labels = match[1].toLowerCase().split('.');
        if (labels.length < 3) {
            return '';
        }
        var parent = labels.slice(1).join('.');
        var host = String(pageHost || '').toLowerCase();

        return host === parent || host.slice(-(parent.length + 1)) === '.' + parent ? parent : '';
    }

    /**
     * Click IDs for the server-only path: without the pixel nobody sets _fbc, _fbp and _epik, so the click
     * ID would only be there on the landing page. Same format as the pixels use; existing cookies stay.
     * Only called with marketing consent.
     *
     * @param {string} search location.search
     * @param {string} cookies document.cookie
     * @param {number} now milliseconds
     * @param {{meta: boolean, pinterest: boolean}} want
     * @returns {Array<{name: string, value: string}>}
     */
    function clickCookies(search, cookies, now, want) {
        var out = [];
        var has = function (name) {
            return ('; ' + cookies).indexOf('; ' + name + '=') !== -1;
        };
        var param = function (name, pattern) {
            var m = new RegExp('[?&]' + name + '=([^&#]*)').exec(search || '');
            var value = m ? decodeURIComponent(m[1]) : '';
            return pattern.test(value) ? value : '';
        };

        if (want.meta) {
            var fbclid = param('fbclid', /^[A-Za-z0-9_-]{1,200}$/);
            if (fbclid) {
                out.push({ name: '_fbc', value: 'fb.1.' + now + '.' + fbclid });
            }
            if (!has('_fbp')) {
                out.push({ name: '_fbp', value: 'fb.1.' + now + '.' + Math.floor(Math.random() * 1e10) });
            }
        }
        if (want.pinterest) {
            var epik = param('epik', /^[A-Za-z0-9_=-]{1,300}$/);
            if (epik) {
                out.push({ name: '_epik', value: epik });
            }
        }

        return out;
    }

    function writeClickCookies(walkerUrl) {
        var doc = root.document;
        var cookies = clickCookies(root.location.search, doc.cookie, Date.now(), serverOnly);
        var domain = cookieDomain(walkerUrl, root.location.hostname);
        cookies.forEach(function (cookie) {
            doc.cookie = cookie.name + '=' + encodeURIComponent(cookie.value) + '; path=/; max-age=' + CLICK_COOKIE_MAX_AGE
                + '; SameSite=Lax' + (root.location.protocol === 'https:' ? '; Secure' : '') + (domain ? '; domain=' + domain : '');
        });
    }

    var serverOnly = { meta: false, pinterest: false };

    /**
     * Top position (px, document coordinates) of a scroll marker for the given depth in percent.
     * The 100 % marker sits on the last pixel so it does not make the page taller.
     *
     * @param {number} depth 25, 50, 75 or 100
     * @param {number} height document height in px
     * @returns {number}
     */
    function markerTop(depth, height) {
        return Math.max(0, Math.min(Math.round(height * depth / 100), height - 1));
    }

    /*
     * The listener renders one hidden marker per scroll depth (#32). They become 1x1 px, invisible
     * and absolutely positioned at their depth of the page; their trigger scroll(100) fires once a
     * marker has been scrolled into the viewport ("impression" needs visible, uncovered elements).
     * Styles are set through the CSSOM, which a CSP without 'unsafe-inline' allows. Positions
     * follow changes of the page height.
     */
    function placeScrollMarkers(doc) {
        var markers = Array.prototype.slice.call(doc.querySelectorAll('[data-wsc-scroll]'));
        if (!markers.length) {
            return;
        }

        markers.forEach(function (marker) {
            marker.hidden = false;
            marker.setAttribute('aria-hidden', 'true');
            var style = marker.style;
            style.position = 'absolute';
            style.left = '0';
            style.width = '1px';
            style.height = '1px';
            style.margin = '0';
            style.padding = '0';
            style.visibility = 'hidden';
            style.pointerEvents = 'none';
        });

        function place() {
            var height = Math.max(doc.documentElement.scrollHeight, doc.body.scrollHeight);
            markers.forEach(function (marker) {
                // Absolute positions relate to the offset parent; a static <body> means the document
                var parent = marker.offsetParent;
                var base = !parent || (parent === doc.body && root.getComputedStyle(parent).position === 'static')
                    ? 0
                    : parent.getBoundingClientRect().top + root.scrollY;
                var depth = parseInt(marker.getAttribute('data-wsc-scroll'), 10) || 100;
                marker.style.top = (markerTop(depth, height) - base) + 'px';
            });
        }

        place();
        root.addEventListener('resize', place);
        root.addEventListener('load', place);
        if (typeof root.ResizeObserver === 'function') {
            new root.ResizeObserver(place).observe(doc.body);
        }
    }

    function addScript(src, onLoad) {
        var script = root.document.createElement('script');
        script.async = true;
        script.src = src;
        if (onLoad) {
            script.addEventListener('load', onLoad);
        }
        root.document.head.appendChild(script);
    }

    function init(element) {
        var walkerUrl = element && element.getAttribute('data-walker');
        if (!walkerUrl) {
            return;
        }
        var ga4 = element.getAttribute('data-ga4');
        var hasGa4 = isGa4Id(ga4);
        walkerUrl = withGa4(walkerUrl, ga4);
        var meta = element.getAttribute('data-meta');
        var pinterest = element.getAttribute('data-pinterest');
        var hasMeta = isNumericId(meta);
        var hasPinterest = isNumericId(pinterest);
        walkerUrl = withParam(walkerUrl, 'meta', hasMeta ? meta : null);
        walkerUrl = withParam(walkerUrl, 'pinterest', hasPinterest ? pinterest : null);
        // Server-side path (Conversions API) per target; without the pixel in the browser the click IDs are set here
        var metaServer = element.getAttribute('data-meta-server') === '1';
        var pinterestServer = element.getAttribute('data-pinterest-server') === '1';
        serverOnly = { meta: metaServer && !hasMeta, pinterest: pinterestServer && !hasPinterest };

        // Before walker.js registers the elements, so the markers already have their size
        placeScrollMarkers(root.document);

        // Stub: calls before walker.js has loaded are queued and replayed by walker.js
        root.elbLayer = root.elbLayer || [];
        root.elb = root.elb || function () {
            root.elbLayer.push(arguments);
        };

        var api = root.wscConsent;
        if (!api || typeof api.subscribe !== 'function') {
            root.console.warn('WSC WalkerOS: window.wscConsent is missing, walker.js is not loaded. Place wsc_elb_loader() after wsc_cookie_consent().');
            return;
        }

        var loaded = false;
        var warned = false;
        var extras = [element.getAttribute('data-video'), element.getAttribute('data-userdata')];

        api.subscribe(function (state) {
            var consent = decide(state);
            if (consent.serviceMissing && !warned) {
                warned = true;
                root.console.warn('WSC WalkerOS: the banner has no service "' + SERVICE + '", analytics consent counts for walkerOS.');
            }

            // ga4 is the switch of the GA4 target in the stack: analytics consent and a measurement ID for this webspace
            // meta and pinterest likewise: marketing consent and an ID for this webspace
            root.elb('walker consent', {
                analytics: consent.analytics,
                marketing: consent.marketing,
                ga4: consent.analytics && hasGa4,
                meta: consent.marketing && hasMeta,
                pinterest: consent.marketing && hasPinterest,
                metaServer: consent.marketing && metaServer,
                pinterestServer: consent.marketing && pinterestServer,
            });
            if (consent.marketing && (serverOnly.meta || serverOnly.pinterest)) {
                writeClickCookies(walkerUrl);
            }

            if (loaded || !(consent.analytics || consent.marketing)) {
                return;
            }
            loaded = true;
            addScript(walkerUrl, function () {
                extras.forEach(function (src) {
                    if (src) {
                        addScript(src);
                    }
                });
            });
        });
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { decide: decide, markerTop: markerTop, withGa4: withGa4, withParam: withParam, isNumericId: isNumericId, clickCookies: clickCookies, cookieDomain: cookieDomain };
    } else if (root.document) {
        init(root.document.currentScript);
    }
})(typeof window !== 'undefined' ? window : globalThis);
