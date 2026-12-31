// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version. See http://www.gnu.org/licenses/.

/**
 * Shows a PDF inside the lesson when asked. Until then nothing of it is downloaded.
 *
 * @copyright 2026 2Netib
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    // Phones have no viewer inside a page. There the button that opens the file does the same.
    if (navigator.pdfViewerEnabled === false) {
        return;
    }
    document.querySelectorAll('[data-pdf]').forEach(function(button) {
        button.hidden = false;
        button.addEventListener('click', function() {
            var frame = document.createElement('iframe');
            frame.src = button.dataset.pdf;
            frame.title = button.dataset.name;
            frame.className = 'nb-document';
            button.closest('.nb-file').after(frame);
            button.remove();
            frame.focus();
        });
    });
})();
