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
 * walkerOS. The bundle scripts for videos and enhanced conversions load after walker.js.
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

            root.elb('walker consent', { analytics: consent.analytics, marketing: consent.marketing });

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
        module.exports = { decide: decide };
    } else if (root.document) {
        init(root.document.currentScript);
    }
})(typeof window !== 'undefined' ? window : globalThis);
