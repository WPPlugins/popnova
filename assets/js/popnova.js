jQuery(function ($) {
    'use strict';

    var cfg = window.bapopupVars || {};
    var AGE_COOKIE = 'bapopup_age_verified';

    if (window.BApopupRender && cfg.fonts) {
        window.BApopupRender.setFonts(cfg.fonts);
    }

    /* ------------------------------------------------------------------ */
    /*  Cookies                                                            */
    /* ------------------------------------------------------------------ */

    function setCookie(name, value, days) {
        var expires = '';
        if (days > 0) {
            var date = new Date();
            date.setTime(date.getTime() + days * 24 * 60 * 60 * 1000);
            expires = '; expires=' + date.toUTCString();
        }
        document.cookie = name + '=' + value + expires + '; path=/; SameSite=Lax';
    }

    function getCookie(name) {
        var nameEQ = name + '=';
        var ca = document.cookie.split(';');
        for (var i = 0; i < ca.length; i++) {
            var c = ca[i].replace(/^\s+/, '');
            if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length);
        }
        return null;
    }

    function deleteCookie(name) {
        document.cookie = name + '=; Path=/; Expires=Thu, 01 Jan 1970 00:00:01 GMT;';
    }

    function emit(name, popupId) {
        document.dispatchEvent(new CustomEvent('bapopup:' + name, { detail: { popupId: popupId } }));
    }

    /* ------------------------------------------------------------------ */
    /*  Designer popups                                                    */
    /* ------------------------------------------------------------------ */

    var lastFocus = null;

    function openDesigned($trigger, popupId, design, isAge) {
        if ($('.bap-root[data-bap-id="' + popupId + '"]').length) return;

        var html = window.BApopupRender.build(design, {
            id: popupId,
            contentHtml: $trigger.find('.bapopup-content').html()
        });
        var $root = $(html).appendTo('body');
        var $frame = $root.find('.bap-frame').attr('tabindex', '-1');

        if (isAge) {
            $root.attr('data-bap-age', '1');
            $root.find('.bap-overlay').removeAttr('data-bap-close');
        }

        lastFocus = document.activeElement;

        // Next frame so the opening transition runs.
        $root[0].offsetWidth; // eslint-disable-line no-unused-expressions
        window.requestAnimationFrame(function () {
            $root.addClass('is-open');
            try { $frame[0].focus({ preventScroll: true }); } catch (e) { /* noop */ }
        });

        if (design.overlay.show) {
            $('html').addClass('bap-locked');
        }

        $root.find('.bap-close-delayed').each(function () {
            var $btn = $(this);
            setTimeout(function () { $btn.removeClass('bap-close-delayed'); }, (parseInt($btn.data('bap-delay'), 10) || 0) * 1000);
        });

        $root.on('click', '[data-bap-close], .bapopup-close, .bapopup-close-btn', function (e) {
            if ($(this).is('.bap-close-delayed')) return;
            e.preventDefault();
            closeDesigned($root);
        });

        $root.on('click', '[data-bap-age-confirm], .bapopup-age-confirm', function (e) {
            e.preventDefault();
            confirmAge($root);
        });

        if (design.close.esc && !isAge) {
            $(document).on('keydown.bap' + popupId, function (e) {
                if (e.key === 'Escape') closeDesigned($root);
            });
        }

        emit('shown', popupId);
    }

    function closeDesigned($root) {
        if (!$root || !$root.length || $root.data('closing')) return;
        var popupId = $root.attr('data-bap-id');
        var duration = parseInt(String($root[0].style.getPropertyValue('--bap-dur')), 10) || 0;

        $root.data('closing', true).removeClass('is-open');
        $(document).off('keydown.bap' + popupId);

        setTimeout(function () {
            $root.remove();
            if (!$('.bap-root.is-open:not(.bap-no-overlay)').length) {
                $('html').removeClass('bap-locked');
            }
            if (lastFocus && lastFocus.focus) {
                try { lastFocus.focus({ preventScroll: true }); } catch (e) { /* noop */ }
            }
            emit('hidden', popupId);
        }, duration + 20);
    }

    function confirmAge($container) {
        setCookie(AGE_COOKIE, '1', 30);
        if ($container && $container.hasClass('bap-root')) {
            closeDesigned($container);
        } else {
            closeLegacy($container && $container.length ? $container : $('.bapopup-overlay'));
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Classic popups (no designer)                                       */
    /* ------------------------------------------------------------------ */

    function openLegacy($trigger, popupId) {
        var content = $trigger.find('.bapopup-content').html();
        var $overlay = $('<div class="bapopup-overlay"></div>');
        var $container = $('<div class="bapopup-container"></div>').addClass($trigger.data('bg-classes') || '');
        var $close = $('<span class="bapopup-close">&times;</span>');

        $container.append(content).append($close);
        $overlay.append($container).attr('data-popup-id', popupId);
        $('body').append($overlay);
        $overlay.fadeIn(300);

        $overlay.on('click', function (e) {
            var $t = $(e.target);
            if ($t.is($overlay) || $t.closest('.bapopup-close, .bapopup-close-btn').length) {
                closeLegacy($overlay);
            }
        });

        $overlay.on('click', '.bapopup-age-confirm', function (e) {
            e.preventDefault();
            confirmAge($overlay);
        });

        $(document).on('keydown.bapopup' + popupId, function (e) {
            if (e.keyCode === 27) closeLegacy($overlay);
        });

        emit('shown', popupId);
    }

    function closeLegacy($overlay) {
        $overlay.each(function () {
            var $o = $(this);
            var popupId = $o.attr('data-popup-id');
            $(document).off('keydown.bapopup' + popupId);
            $o.fadeOut(300, function () {
                $o.remove();
                emit('hidden', popupId);
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Triggers                                                           */
    /* ------------------------------------------------------------------ */

    function showPopup(popupId) {
        var $trigger = $('.bapopup-trigger[data-popup-id="' + popupId + '"]');
        if (!$trigger.length) return;

        var cookieDuration = parseFloat($trigger.data('cookie-duration')) || 0;
        var cookieName = 'bapopup_' + popupId;
        var isAge = !!$trigger.data('age-verification');

        if (isAge && getCookie(AGE_COOKIE)) return;
        // The visitor already did what the popup asked (e.g. signed up through its form): never shown again.
        if (getCookie('bapopup_done_' + popupId)) return;
        if (!isAge && cookieDuration > 0 && getCookie(cookieName)) return;

        var design = $trigger.data('design');

        // Extensions may keep the popup closed for this visitor (e.g. targeting rules): event.preventDefault(),
        // or show another design (e.g. the B version of an A/B test): event.detail.design = otherDesign.
        var before = new CustomEvent('bapopup:beforeshow', { cancelable: true, detail: { popupId: popupId, design: design && typeof design === 'object' ? design : null } });
        document.dispatchEvent(before);
        if (before.defaultPrevented) return;
        if (before.detail.design && typeof before.detail.design === 'object') design = before.detail.design;

        if (design && typeof design === 'object' && window.BApopupRender) {
            openDesigned($trigger, popupId, design, isAge);
        } else {
            openLegacy($trigger, popupId);
        }

        if (!isAge && cookieDuration > 0) {
            setCookie(cookieName, '1', cookieDuration);
        }
    }

    function initializePopups() {
        $('.bapopup-trigger').each(function () {
            var $trigger = $(this);
            var popupId = $trigger.data('popup-id');
            var delay = parseInt($trigger.data('delay'), 10) || 0;

            switch ($trigger.data('trigger-type')) {
                case 'delay':
                    setTimeout(function () { showPopup(popupId); }, delay * 1000);
                    break;

                case 'scroll':
                    $(window).on('scroll.bapopup' + popupId, function () {
                        var max = $(document).height() - $(window).height();
                        if (max <= 0 || ($(window).scrollTop() / max) * 100 > 20) {
                            $(window).off('scroll.bapopup' + popupId);
                            showPopup(popupId);
                        }
                    });
                    break;

                case 'exit_intent':
                    $(document).on('mouseleave.bapopup' + popupId, function (e) {
                        if (e.clientY < 0) {
                            $(document).off('mouseleave.bapopup' + popupId);
                            showPopup(popupId);
                        }
                    });
                    break;

                case 'immediate':
                default:
                    showPopup(popupId);
            }
        });
    }

    initializePopups();

    /* ------------------------------------------------------------------ */
    /*  Public API                                                         */
    /* ------------------------------------------------------------------ */

    window.BApopUp = {
        show: function (popupId) {
            showPopup(popupId);
        },

        hide: function (popupId) {
            var sel = popupId ? '[data-bap-id="' + popupId + '"]' : '';
            $('.bap-root' + sel).each(function () { closeDesigned($(this)); });
            closeLegacy($(popupId ? '.bapopup-overlay[data-popup-id="' + popupId + '"]' : '.bapopup-overlay'));
        },

        confirmAge: function (el) {
            var $el = $(el);
            var $root = $el.closest('.bap-root');
            confirmAge($root.length ? $root : $el.closest('.bapopup-overlay'));
        },

        clearCookies: function () {
            document.cookie.split(';').forEach(function (cookie) {
                var name = cookie.split('=')[0].trim();
                if (name.indexOf('bapopup_') === 0) deleteCookie(name);
            });
        },

        on: function (event, callback) {
            document.addEventListener('bapopup:' + event, callback);
        }
    };
});
