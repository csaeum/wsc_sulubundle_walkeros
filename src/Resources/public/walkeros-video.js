/*
 * This file is part of WSC Sulu WalkerOS Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

/*
 * Video events for walkerOS: "video start", "video progress" (25/50/75 %) and "video complete".
 *
 * The script only calls window.elb() and sends nothing itself. It must be loaded after walker.js
 * and only after consent (the consent bundle loads it together with walker.js). It looks for
 * elements marked by the bundle with data-elb="video" (data-elb-video="provider:...;id:...") and
 * follows hosted <video> files, YouTube (postMessage, needs enablejsapi=1, which the bundle adds)
 * and Vimeo (postMessage).
 */
(function (root) {
    'use strict';

    var STEPS = [25, 50, 75];

    /**
     * Keeps the state of one player and decides which events to emit.
     * Pure logic, no DOM: the player adapters feed it.
     */
    function createTracker(data, emit) {
        var started = false;
        var done = {};

        function send(name, extra) {
            var payload = { provider: data.provider, id: data.id };
            if (extra) {
                payload.percent = extra;
            }
            emit('video ' + name, payload);
        }

        return {
            play: function () {
                if (!started) {
                    started = true;
                    send('start');
                }
            },
            progress: function (percent) {
                if (!started || typeof percent !== 'number' || !isFinite(percent)) {
                    return;
                }
                STEPS.forEach(function (step) {
                    if (percent >= step && !done[step]) {
                        done[step] = true;
                        send('progress', step);
                    }
                });
            },
            ended: function () {
                if (started) {
                    send('complete');
                }
                // A replay counts as a new view
                started = false;
                done = {};
            }
        };
    }

    function parseData(element) {
        var result = { provider: '', id: '' };
        (element.getAttribute('data-elb-video') || '').split(';').forEach(function (pair) {
            var index = pair.indexOf(':');
            if (index > 0) {
                result[pair.slice(0, index)] = pair.slice(index + 1);
            }
        });

        return result;
    }

    function emit(name, data) {
        if (typeof root.elb === 'function') {
            root.elb(name, data);
        }
    }

    function watchFile(video, tracker) {
        video.addEventListener('play', tracker.play);
        video.addEventListener('timeupdate', function () {
            if (video.duration > 0) {
                tracker.progress((video.currentTime / video.duration) * 100);
            }
        });
        video.addEventListener('ended', tracker.ended);
    }

    function parseMessage(raw) {
        if (typeof raw === 'string') {
            try {
                return JSON.parse(raw);
            } catch (e) {
                return null;
            }
        }

        return raw && typeof raw === 'object' ? raw : null;
    }

    function frameOrigin(iframe) {
        try {
            return new URL(iframe.getAttribute('src') || '', root.location.href).origin;
        } catch (e) {
            return '';
        }
    }

    function watchYouTube(iframe, tracker) {
        var origins = ['https://www.youtube.com', 'https://www.youtube-nocookie.com'];

        function listen() {
            var origin = frameOrigin(iframe);
            if (iframe.contentWindow && origins.indexOf(origin) !== -1) {
                iframe.contentWindow.postMessage(JSON.stringify({ event: 'listening', id: 1, channel: 'widget' }), origin);
            }
        }

        root.addEventListener('message', function (event) {
            if (event.source !== iframe.contentWindow || origins.indexOf(event.origin) === -1) {
                return;
            }
            var message = parseMessage(event.data);
            if (!message) {
                return;
            }
            var info = message.info || {};
            if (message.event === 'onStateChange') {
                // 1 = playing, 0 = ended
                if (info === 1) {
                    tracker.play();
                } else if (info === 0) {
                    tracker.ended();
                }
            } else if (message.event === 'infoDelivery') {
                if (info.playerState === 1) {
                    tracker.play();
                }
                if (info.playerState === 0) {
                    tracker.ended();
                } else if (info.duration > 0 && typeof info.currentTime === 'number') {
                    tracker.progress((info.currentTime / info.duration) * 100);
                }
            }
        });

        iframe.addEventListener('load', listen);
        listen();
    }

    function watchVimeo(iframe, tracker) {
        function subscribe() {
            if (!iframe.contentWindow) {
                return;
            }
            ['play', 'timeupdate', 'playProgress', 'finish'].forEach(function (name) {
                iframe.contentWindow.postMessage(JSON.stringify({ method: 'addEventListener', value: name }), 'https://player.vimeo.com');
            });
        }

        root.addEventListener('message', function (event) {
            if (event.source !== iframe.contentWindow || event.origin !== 'https://player.vimeo.com') {
                return;
            }
            var message = parseMessage(event.data);
            if (!message) {
                return;
            }
            if (message.event === 'ready') {
                subscribe();
            } else if (message.event === 'play') {
                tracker.play();
            } else if ((message.event === 'timeupdate' || message.event === 'playProgress') && message.data) {
                tracker.progress(message.data.percent * 100);
            } else if (message.event === 'finish') {
                tracker.ended();
            }
        });

        iframe.addEventListener('load', subscribe);
        subscribe();
    }

    function attach(element) {
        if (element.getAttribute('data-wsc-video-bound')) {
            return;
        }
        var data = parseData(element);
        var tracker = createTracker(data, emit);
        var isVideo = element.tagName === 'VIDEO';
        var iframe = element.tagName === 'IFRAME' ? element : element.querySelector('iframe');

        if (isVideo) {
            element.setAttribute('data-wsc-video-bound', '1');
            watchFile(element, tracker);
        } else if (iframe && iframe.getAttribute('src')) {
            // The frame of an embed has no address until consent is given: wait for it
            element.setAttribute('data-wsc-video-bound', '1');
            if (data.provider === 'youtube') {
                watchYouTube(iframe, tracker);
            } else if (data.provider === 'vimeo') {
                watchVimeo(iframe, tracker);
            }
        }
    }

    function scan() {
        Array.prototype.forEach.call(root.document.querySelectorAll('[data-elb="video"]'), attach);
    }

    function init() {
        scan();
        if (typeof root.MutationObserver === 'function') {
            new root.MutationObserver(scan).observe(root.document.documentElement, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['src']
            });
        }
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { createTracker: createTracker, parseData: parseData };
    } else if (root.document) {
        if (root.document.readyState === 'loading') {
            root.document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    }
})(typeof window !== 'undefined' ? window : globalThis);
