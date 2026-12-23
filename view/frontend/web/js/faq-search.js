/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @license MIT
 */
/**
 * Product FAQ - the FAQ page's search box (1.2.2), as in PrestaShop Product FAQ 1.5.0.
 *
 * Plain JavaScript: no RequireJS, no jQuery, no Alpine, so the same file runs
 * on Luma and on Hyva. It filters the HTML the server sent; nothing is asked
 * of the server and the FAQPage markup is left as it is.
 *
 * - Case-insensitive, anywhere in the question, the answer or the group's
 *   title (shop questions, category, product): a title that matches brings
 *   its whole group.
 * - Fewer than 2 characters filter nothing.
 * - Matches are marked; up to 10 matching answers open, more stay closed.
 * - Groups with a match open and show how many matched; the others hide.
 * - Clearing the box puts the page back as it was before the search.
 * - ?q= in the address is applied on load and kept up to date while typing.
 */
(function () {
    'use strict';

    var MIN_CHARS = 2,
        OPEN_MATCHES_UP_TO = 10,
        MARK = 'megventure-faq__mark';

    var toArray = function (list) {
        return Array.prototype.slice.call(list || []);
    };

    var textOf = function (el) {
        return el ? el.textContent || '' : '';
    };

    var escapeRegExp = function (value) {
        return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    };

    var closestGroup = function (el) {
        while (el && el.nodeType === 1) {
            if (el.classList.contains('megventure-faq__group')) {
                return el;
            }
            el = el.parentNode;
        }

        return null;
    };

    var highlight = function (el, re) {
        var walker, nodes = [];

        if (!el || !document.createTreeWalker) {
            return;
        }
        walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null, false);
        while (walker.nextNode()) {
            nodes.push(walker.currentNode);
        }
        nodes.forEach(function (node) {
            var text = node.nodeValue, fragment, last = 0, found, mark;

            re.lastIndex = 0;
            found = re.exec(text);
            if (!found) {
                return;
            }
            fragment = document.createDocumentFragment();
            while (found) {
                if (found.index > last) {
                    fragment.appendChild(document.createTextNode(text.slice(last, found.index)));
                }
                mark = document.createElement('mark');
                mark.className = MARK;
                mark.textContent = found[0];
                fragment.appendChild(mark);
                last = found.index + found[0].length;
                found = re.exec(text);
            }
            if (last < text.length) {
                fragment.appendChild(document.createTextNode(text.slice(last)));
            }
            node.parentNode.replaceChild(fragment, node);
        });
    };

    var unhighlight = function (root) {
        toArray(root.querySelectorAll('mark.' + MARK)).forEach(function (mark) {
            var parent = mark.parentNode;

            parent.replaceChild(document.createTextNode(mark.textContent), mark);
            parent.normalize();
        });
    };

    var syncUrl = function (query) {
        var url;

        if (!window.history || !window.history.replaceState || typeof URL !== 'function') {
            return;
        }
        try {
            url = new URL(window.location.href);
            if (query === '') {
                url.searchParams['delete']('q');
            } else {
                url.searchParams.set('q', query);
            }
            window.history.replaceState(window.history.state, '', url.toString());
        } catch (e) {
            // No URL API: the address keeps what it had.
        }
    };

    var init = function (root) {
        var form = root.querySelector('[data-megventure-faq-search]'),
            input, clear, status, frame, groups, items, rows, remembered = null, timer = null, start;

        if (!form) {
            return;
        }
        input = form.querySelector('input[type="search"]');
        clear = form.querySelector('.megventure-faq__search-clear');
        status = form.querySelector('.megventure-faq__search-status');
        frame = root.querySelector('.megventure-faq__groups');
        if (!input || !status) {
            return;
        }

        groups = toArray(root.querySelectorAll('.megventure-faq__group')).map(function (el) {
            var name = el.querySelector('.megventure-faq__group-name');

            return {
                el: el,
                name: name,
                count: el.querySelector('.megventure-faq__group-count'),
                text: textOf(name),
                titleHit: false,
                hits: 0
            };
        });
        items = toArray(root.querySelectorAll('.megventure-faq__item')).map(function (el) {
            var groupEl = closestGroup(el.parentNode), group = null;

            groups.forEach(function (candidate) {
                if (candidate.el === groupEl) {
                    group = candidate;
                }
            });

            return {
                el: el,
                q: el.querySelector('.megventure-faq__question'),
                a: el.querySelector('.megventure-faq__answer'),
                text: textOf(el.querySelector('.megventure-faq__question')) + '\n' +
                    textOf(el.querySelector('.megventure-faq__answer')),
                group: group
            };
        });
        rows = items.concat(groups);

        var restore = function () {
            remembered.forEach(function (row) {
                row.el.hidden = false;
                row.el.open = row.open;
            });
            remembered = null;
            unhighlight(root);
            groups.forEach(function (group) {
                if (group.count) {
                    group.count.textContent = group.count.getAttribute('data-count');
                }
            });
            if (frame) {
                frame.hidden = false;
            }
            status.textContent = '';
            syncUrl('');
        };

        var apply = function () {
            var raw = input.value, query = raw.trim(), find, markAll, total = 0, openMatches;

            if (clear) {
                clear.hidden = raw === '';
            }
            if (query.length < MIN_CHARS) {
                if (remembered) {
                    restore();
                }

                return;
            }
            if (!remembered) {
                remembered = rows.map(function (row) {
                    return {el: row.el, open: row.el.open};
                });
            }
            unhighlight(root);
            find = new RegExp(escapeRegExp(query), 'i');
            markAll = new RegExp(escapeRegExp(query), 'gi');

            groups.forEach(function (group) {
                group.hits = 0;
                group.titleHit = find.test(group.text);
            });
            items.forEach(function (item) {
                var hit = item.group && item.group.titleHit || find.test(item.text);

                item.el.hidden = !hit;
                if (hit) {
                    total += 1;
                    if (item.group) {
                        item.group.hits += 1;
                    }
                }
            });
            openMatches = total <= OPEN_MATCHES_UP_TO;
            items.forEach(function (item) {
                if (item.el.hidden) {
                    return;
                }
                item.el.open = openMatches;
                highlight(item.q, markAll);
                highlight(item.a, markAll);
            });
            groups.forEach(function (group) {
                group.el.hidden = group.hits === 0;
                group.el.open = group.hits > 0;
                if (group.count) {
                    group.count.textContent = String(group.hits);
                }
                if (group.titleHit) {
                    highlight(group.name, markAll);
                }
            });
            if (frame) {
                frame.hidden = total === 0;
            }
            if (total === 0) {
                status.textContent = status.getAttribute('data-none') || '';
            } else if (total === 1) {
                status.textContent = status.getAttribute('data-one') || '';
            } else {
                status.textContent = (status.getAttribute('data-many') || '%1').replace('%1', String(total));
            }
            syncUrl(query);
        };

        var applySoon = function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(apply, 60);
        };

        input.addEventListener('input', applySoon);
        input.addEventListener('search', applySoon);
        // Enter: the page is already filtered; put the keyboard away.
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            window.clearTimeout(timer);
            apply();
            input.blur();
        });
        if (clear) {
            clear.addEventListener('click', function () {
                input.value = '';
                window.clearTimeout(timer);
                apply();
                input.focus();
            });
        }

        form.hidden = false;

        try {
            start = new URL(window.location.href).searchParams.get('q');
        } catch (e) {
            start = null;
        }
        if (start) {
            input.value = start.slice(0, 100);
            apply();
        }
    };

    var run = function () {
        toArray(document.querySelectorAll('.megventure-faq--page')).forEach(init);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
}());
