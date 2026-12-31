// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version. See http://www.gnu.org/licenses/.

/**
 * Shows pages of a piece of work at full size, one after another. Without this script the links download the pages.
 *
 * @copyright 2026 2Netib
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    // Moodle makes a small preview at the first request. Two first requests at once can leave one of them without an answer.
    document.addEventListener('error', function(event) {
        var image = event.target;
        if (image.tagName === 'IMG' && image.src.indexOf('preview=') > 0 && !image.dataset.retried) {
            image.dataset.retried = '1';
            window.setTimeout(function() {
                image.src = image.src + '&again=1';
            }, 1000);
        }
    }, true);

    var dialog = document.getElementById('nb-viewer');
    if (!dialog || !dialog.showModal) {
        return;
    }
    var image = document.getElementById('nb-viewer-image');
    var label = document.getElementById('nb-viewer-label');
    var items = [];
    var position = 0;
    var editor = null;

    function button(name) {
        return dialog.querySelector('[data-viewer="' + name + '"]');
    }

    function show(index) {
        position = Math.max(0, Math.min(index, items.length - 1));
        var item = items[position];
        image.src = item.url;
        image.alt = item.label;
        label.textContent = item.label + (items.length > 1 ? ' (' + (position + 1) + ' / ' + items.length + ')' : '');
        button('previous').disabled = position === 0;
        button('next').disabled = position === items.length - 1;
        ['rotate', 'retake'].forEach(function(name) {
            if (button(name)) {
                button(name).hidden = !editor;
            }
        });
    }

    // The hand-in form opens the same viewer, with ways to change the page.
    window.netibViewer = {
        open: function(list, index, actions) {
            items = list;
            editor = actions || null;
            show(index);
            if (!dialog.open) {
                dialog.showModal();
            }
        },
        refresh: function(url) {
            items[position].url = url;
            show(position);
        }
    };

    button('previous').addEventListener('click', function() {
        show(position - 1);
    });
    button('next').addEventListener('click', function() {
        show(position + 1);
    });
    button('close').addEventListener('click', function() {
        dialog.close();
    });
    if (button('rotate')) {
        button('rotate').addEventListener('click', function() {
            editor.rotate(items[position]);
        });
        button('retake').querySelector('input').addEventListener('change', function(event) {
            if (event.target.files.length) {
                editor.retake(items[position], event.target.files[0]);
            }
            event.target.value = '';
        });
    }
    dialog.addEventListener('keydown', function(event) {
        if (event.key === 'ArrowLeft' && position > 0) {
            show(position - 1);
        } else if (event.key === 'ArrowRight' && position < items.length - 1) {
            show(position + 1);
        }
    });

    document.addEventListener('click', function(event) {
        var link = event.target.closest('[data-nb-view]');
        if (!link || event.metaKey || event.ctrlKey) {
            return;
        }
        event.preventDefault();
        var links = Array.prototype.slice.call(link.closest('ul').querySelectorAll('[data-nb-view]'));
        window.netibViewer.open(links.map(function(one) {
            return {url: one.dataset.nbView, label: one.dataset.nbLabel};
        }), links.indexOf(link));
    });
})();
