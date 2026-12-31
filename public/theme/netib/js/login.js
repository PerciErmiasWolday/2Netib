// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version. See http://www.gnu.org/licenses/.

/**
 * Conveniences on the login page, which works without them: show the password, start in the first field, and send only once.
 *
 * @copyright 2026 2Netib
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    var label = document.currentScript.dataset.show;

    // Somebody chose to log out, but the answer that says so was lost on the way (see logout_guard.mustache).
    var leaving = document.cookie.match(/(?:^|; )netib_leaving=(\d+)/);
    if (leaving) {
        var gone = document.cookie.match(/(?:^|; )netib_loggedout=([\d.]+)/);
        document.cookie = 'netib_loggedout=' + (gone ? gone[1] + '.' : '') + leaving[1] + '; Max-Age=2592000; path=/; SameSite=Lax' +
            (window.location.protocol === 'https:' ? '; Secure' : '');
        document.cookie = 'netib_leaving=; Max-Age=0; path=/';
    }

    // Somebody logged out on this device: their unsent homework and unsaved grades go now.
    if (/(^|; )netib_loggedout=/.test(document.cookie)) {
        var cleaner = document.createElement('script');
        cleaner.src = document.currentScript.dataset.cleaner;
        cleaner.dataset.clean = '1';
        document.head.appendChild(cleaner);
    }

    var form = document.getElementById('login');
    if (!form) {
        return;
    }
    var name = document.getElementById('username');
    var password = document.getElementById('password');

    var choice = document.createElement('label');
    var box = document.createElement('input');
    box.type = 'checkbox';
    choice.className = 'nb-choice';
    choice.appendChild(box);
    choice.appendChild(document.createTextNode(' ' + label));
    box.addEventListener('change', function() {
        password.type = box.checked ? 'text' : 'password';
    });
    password.closest('.login-form-password').appendChild(choice);

    // On a phone the keyboard would cover half of the page before anyone has read it.
    if (window.matchMedia('(pointer: fine)').matches || document.getElementById('loginerrormessage')) {
        (name.value ? password : name).focus();
    }

    var sent = false;
    form.addEventListener('submit', function(event) {
        if (sent) {
            event.preventDefault();
        }
        sent = true;
        password.type = 'password';
    });
    // The browser's Back button brings the page back as it was.
    window.addEventListener('pageshow', function() {
        sent = false;
    });
})();
