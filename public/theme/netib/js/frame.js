// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version. See http://www.gnu.org/licenses/.

/**
 * The frame of every page: shows the courses beside the page, closes open menus, and warns before typed text is lost.
 *
 * Without it the entry Courses opens the page with all courses, and the menus stay open until they are used.
 *
 * @copyright 2026 2Netib
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    var texts = document.currentScript.dataset;
    var link = document.querySelector('.nb-nav [data-courses]');
    var panel = null;

    /**
     * Asks for the list of courses and shows it.
     *
     * @param {Object} [options] For fetch, when something changes with it.
     * @return {Promise}
     */
    function load(options) {
        var current = /(?:^|\s)course-(\d+)(?:\s|$)/.exec(document.body.className);
        return fetch(link.href + '?panel=1&current=' + (current ? current[1] : 0), options).then(function(response) {
            return response.ok ? response.text() : Promise.reject(new Error(String(response.status)));
        }).then(function(html) {
            // A login page is an answer too, but not to this question.
            if (html.indexOf('nb-courses-title') < 0) {
                throw new Error('no list');
            }
            panel.innerHTML = html;
            return null;
        });
    }

    /**
     * Shows a line of text in the panel, with a way to the page that has the same list.
     *
     * @param {String} text
     * @param {Boolean} isfailure
     */
    function say(text, isfailure) {
        var line = document.createElement('p');
        var close = document.createElement('button');
        line.setAttribute('role', isfailure ? 'alert' : 'status');
        line.textContent = text;
        close.type = 'button';
        close.className = 'btn btn-secondary';
        close.dataset.close = '1';
        close.textContent = texts.close;
        panel.replaceChildren(line, close);
        if (isfailure) {
            var all = document.createElement('p');
            var there = document.createElement('a');
            there.href = link.href;
            there.textContent = link.textContent.trim();
            all.append(there);
            line.after(all);
        }
    }

    /** Opens the panel. */
    function open() {
        if (!panel) {
            panel = document.createElement('dialog');
            panel.className = 'nb-courses';
            panel.setAttribute('aria-label', link.textContent.trim());
            panel.addEventListener('click', function(event) {
                // The dialog itself is hit only beside its content, on the darkened page or its own edge.
                var box = panel.getBoundingClientRect();
                var isoutside = event.target === panel && (event.clientX < box.left || event.clientX > box.right);
                if (isoutside || event.target.closest('[data-close]')) {
                    panel.close();
                }
            });
            panel.addEventListener('close', function() {
                link.focus();
            });
            panel.addEventListener('input', filter);
            panel.addEventListener('submit', change);
            document.body.append(panel);
        }
        say(texts.loading, false);
        panel.showModal();
        load().then(function() {
            var first = panel.querySelector('input[type="search"]') || panel.querySelector('.nb-row-title');
            if (first && window.matchMedia('(hover: hover)').matches) {
                first.focus();
            }
            return null;
        }).catch(function() {
            say(texts.failed, true);
        });
    }

    /** Hides the courses that do not match what is typed. */
    function filter() {
        var words = panel.querySelector('input[type="search"]').value.trim().toLowerCase();
        panel.querySelectorAll('.nb-section').forEach(function(group) {
            var isempty = true;
            group.querySelectorAll('[data-course]').forEach(function(row) {
                row.hidden = row.dataset.course.toLowerCase().indexOf(words) < 0;
                isempty = isempty && row.hidden;
            });
            group.hidden = isempty;
        });
    }

    /**
     * Changes a favourite without leaving the page. A search goes to the page with all courses.
     *
     * @param {SubmitEvent} event
     */
    function change(event) {
        var button = event.submitter;
        if (!button || button.name !== 'favourite') {
            return;
        }
        event.preventDefault();
        var data = new FormData(event.target);
        var id = button.value;
        data.append('favourite', id);
        load({method: 'POST', body: data}).then(function() {
            var again = panel.querySelector('[name="favourite"][value="' + id + '"]');
            if (again) {
                again.focus();
            }
            return null;
        }).catch(function() {
            say(texts.failed, true);
        });
    }

    if (link && window.HTMLDialogElement) {
        link.addEventListener('click', function(event) {
            // A new tab or window gets the page.
            if (event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            open();
        });
    }

    // Menus close when the reader goes on with something else.
    var menus = 'details.nb-account[open], details.nb-menu[open]';
    document.addEventListener('click', function(event) {
        document.querySelectorAll(menus).forEach(function(menu) {
            if (!menu.contains(event.target)) {
                menu.open = false;
            }
        });
    });
    document.addEventListener('keydown', function(event) {
        if (event.key !== 'Escape') {
            return;
        }
        document.querySelectorAll(menus).forEach(function(menu) {
            menu.open = false;
            menu.querySelector('summary').focus();
        });
    });

    // Forms with typed text. Homework and grades look after themselves.
    document.querySelectorAll('form[data-guard]').forEach(function(form) {
        var ischanged = false;
        form.addEventListener('input', function() {
            ischanged = true;
        });
        form.addEventListener('submit', function() {
            ischanged = false;
        });
        window.addEventListener('beforeunload', function(event) {
            if (ischanged) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    });
})();
