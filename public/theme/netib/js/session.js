// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version. See http://www.gnu.org/licenses/.

/**
 * Warns before the login runs out and offers to extend it, as core/network does on Moodle's own pages, with the same two services,
 * the same settings and the same texts.
 *
 * @copyright 2026 2Netib
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    var own = document.currentScript.dataset;
    var texts = JSON.parse(own.texts);
    var limit = own.timeout * 1000;
    var often = Math.min(limit / 10, 600000);
    var early = own.warning > 0 ? own.warning * 1000 : often * 2;
    var dialog = null;
    var timer = null;

    var call = function(method, quiet) {
        return fetch(own.service + '?sesskey=' + encodeURIComponent(own.sesskey) + '&info=' + method
            + (quiet ? '&nosessionupdate=true' : ''), {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify([{index: 0, methodname: method, args: {}}])
        }).then(function(response) {
            return response.json();
        }).then(function(answers) {
            return Array.isArray(answers) && !answers[0].error ? answers[0].data : null;
        });
    };

    var wait = function(time) {
        clearTimeout(timer);
        timer = setTimeout(check, time);
    };

    var show = function(title, text, action, run) {
        if (dialog) {
            dialog.remove();
        }
        dialog = document.createElement('dialog');
        dialog.className = 'nb-dialog';
        dialog.setAttribute('aria-labelledby', 'nb-dialog-title');
        dialog.setAttribute('aria-describedby', 'nb-dialog-text');
        var heading = document.createElement('h2');
        heading.id = 'nb-dialog-title';
        heading.textContent = title;
        var paragraph = document.createElement('p');
        paragraph.id = 'nb-dialog-text';
        paragraph.textContent = text;
        var actions = document.createElement('div');
        actions.className = 'nb-actions';
        [[action, 'btn btn-primary', run], [texts.cancel, 'btn', null]].forEach(function(one) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = one[1];
            button.textContent = one[0];
            button.addEventListener('click', function() {
                dialog.close();
                if (one[2]) {
                    one[2]();
                }
            });
            actions.appendChild(button);
        });
        dialog.append(heading, paragraph, actions);
        document.body.appendChild(dialog);
        dialog.showModal();
    };

    var expired = function() {
        // Reloading leads to the login page and back here. Homework that is kept on this device is offered again then.
        show(texts.expired, texts.expiredtext, texts.loginagain, function() {
            location.reload();
        });
    };

    var extend = function() {
        call('core_session_touch').then(function(done) {
            if (done) {
                wait(Math.min(limit - early, often * 5));
            } else {
                expired();
            }
        }).catch(function() {
            wait(10000);
        });
    };

    function check() {
        call('core_session_time_remaining', true).then(function(answer) {
            var left = answer && answer.userid > 0 ? answer.timeremaining * 1000 : 0;
            if (left <= 0) {
                expired();
            } else if (left > early) {
                // Another window may have extended it.
                if (dialog) {
                    dialog.close();
                }
                wait(Math.min(left - early + 1000, often));
            } else {
                if (!dialog || !dialog.open) {
                    show(texts.soon, texts.soontext, texts.extend, extend);
                }
                wait(Math.min(left + 1000, often));
            }
        }).catch(function() {
            // No connection. That says nothing about the login.
            wait(often);
        });
    }

    if (window.HTMLDialogElement && limit > 0) {
        wait(Math.min(Math.max(limit - early, 0), often * 5));
    }
})();
