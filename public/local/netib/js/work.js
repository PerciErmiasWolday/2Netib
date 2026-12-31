// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version. See http://www.gnu.org/licenses/.

/**
 * Handing in homework: photographs pages, sends them one by one and saves a draft, on slow and broken connections too.
 *
 * The list of pages on screen is the work. Each page carries a hidden field with its name on the server, so the form sends
 * the pages in the order in which they are shown. Nothing is reported as saved until the server has answered.
 *
 * @copyright 2026 2Netib
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    var form = document.getElementById('nb-handin');
    if (!form) {
        return;
    }
    // Longest side of a photographed page. An A4 page stays readable at about 170 dots per inch.
    var LONGEST = 2000;
    var QUALITY = 0.82;
    var TIMEOUT = 180000;

    var strings = JSON.parse(form.dataset.strings);
    var maxfiles = Number(form.dataset.maxfiles);
    var maxbytes = Number(form.dataset.maxbytes);
    var keepsdrafts = Boolean(form.dataset.drafts);
    var list = document.getElementById('nb-sheets');
    var answer = document.getElementById('nb-answer');
    var savestate = document.getElementById('nb-savestate');
    var formerror = document.getElementById('nb-formerror');

    // Everything that talks to the server waits its turn here: a save never overtakes a page that is still on its way.
    var queue = Promise.resolve();
    var waiting = 0;
    var changes = 0;
    var savedchanges = 0;
    var leaving = false;
    var typing = null;

    // Copies on this device of what the school does not have yet. Null where the browser cannot keep any.
    var box = document.getElementById('nb-kept');
    var shelf = null;
    var keptanswer = answer ? answer.defaultValue : '';
    var rearranged = false;
    // Names under which this window has kept something. Not to be put back into it.
    var own = {};
    var keepready = window.netibKeep
        ? window.netibKeep.store(box.dataset.user, box.dataset.place, box.dataset.secret).then(function(opened) {
            shelf = opened;
        }).catch(function() {
            return null;
        }) : Promise.resolve();

    var FIRSTRETRY = 10000;
    var retrydelay = FIRSTRETRY;
    var retrying = null;

    function text(key, value) {
        return strings[key].replace('{a}', value === undefined ? '' : value);
    }

    function sheets() {
        return list ? Array.prototype.slice.call(list.children) : [];
    }

    function unfinished() {
        return sheets().filter(function(sheet) {
            return sheet.dataset.state !== 'saved';
        });
    }

    function failed() {
        return sheets().filter(function(sheet) {
            return sheet.dataset.state === 'failed';
        });
    }

    function say(key, value) {
        savestate.textContent = text(key, value);
        form.dataset.savestate = key;
    }

    /**
     * Whether closing the page now would lose nothing: everything is at the school or on this device.
     */
    function iskept() {
        return !rearranged && (!answer || answer.value === keptanswer) && sheets().every(function(sheet) {
            return sheet.dataset.hash || sheet.dataset.kept;
        });
    }

    function sayunsaved() {
        say(iskept() ? 'savestate_kept' : 'savestate_unsaved');
    }

    function complain(message, error) {
        formerror.textContent = message || '';
        formerror.hidden = !message;
        if (error && error.loggedout) {
            // Leads back here after logging in, where the pages kept on this device are waiting.
            formerror.textContent = text(iskept() ? 'error_loggedout_kept' : 'error_loggedout');
            var link = document.createElement('a');
            link.href = form.getAttribute('action');
            link.textContent = text('loginagain');
            if (iskept()) {
                link.addEventListener('click', function() {
                    leaving = true;
                });
            } else {
                link.target = '_blank';
            }
            formerror.appendChild(document.createTextNode(' '));
            formerror.appendChild(link);
        }
    }

    function setState(sheet, state, message) {
        sheet.dataset.state = state;
        sheet.querySelector('.nb-sheet-state').textContent = message || '';
        sheet.querySelector('progress').hidden = state !== 'uploading';
        sheet.querySelector('[data-act="retry"]').hidden = state !== 'failed' || !sheet.nbBlob;
    }

    function renumber() {
        var all = sheets();
        all.forEach(function(sheet, index) {
            if (sheet.dataset.image) {
                sheet.querySelector('.nb-sheet-label').textContent = text('page_number', index + 1);
            }
            sheet.querySelector('[data-act="earlier"]').disabled = index === 0;
            sheet.querySelector('[data-act="later"]').disabled = index === all.length - 1;
        });
    }

    function changed() {
        changes++;
        complain('');
        if (!unfinished().length) {
            sayunsaved();
        }
    }

    /**
     * Keeps a copy of a page until the server has it. Says so on the page only when the browser has written it.
     */
    function keep(sheet) {
        var blob = sheet.nbBlob;
        delete sheet.dataset.kept;
        return keepready.then(function() {
            return shelf ? window.netibKeep.fingerprint(blob) : Promise.reject(new Error('unavailable'));
        }).then(function(hash) {
            sheet.nbKey = sheet.nbKey || 'page' + newKey();
            own[sheet.nbKey] = true;
            sheet.nbReplaces = sheet.dataset.hash || sheet.nbReplaces || '';
            sheet.nbHash = hash;
            return shelf.put(sheet.nbKey, {
                attempt: form.elements.attempt.value, position: sheets().indexOf(sheet), hash: hash, replaces: sheet.nbReplaces,
                image: Boolean(sheet.dataset.image), label: sheet.querySelector('.nb-sheet-label').textContent
            }, blob);
        }).then(function() {
            if (sheet.nbBlob === blob) {
                sheet.dataset.kept = '1';
                delete sheet.dataset.hash;
            }
        }, function() {
            // No room, or a private window. The page then lives only as long as this window, and says so.
            delete sheet.dataset.hash;
        });
    }

    function keepanswer() {
        var value = answer.value;
        own.text = true;
        return keepready.then(function() {
            return shelf ? shelf.put('text', {attempt: form.elements.attempt.value, base: answer.defaultValue}, new Blob([value]))
                : Promise.reject(new Error('unavailable'));
        }).then(function() {
            keptanswer = value;
            if (changes !== savedchanges && !waiting && !unfinished().length) {
                sayunsaved();
            }
        }).catch(function() {
            return null;
        });
    }

    function enqueue(work) {
        waiting++;
        queue = queue.then(work).catch(function(error) {
            complain(error.message);
        }).then(function() {
            waiting--;
        });
        return queue;
    }

    function failure(kind) {
        var error = new Error(text('error_' + kind));
        error[kind] = true;
        return error;
    }

    /**
     * Tries again by itself after a broken connection: a phone does not always notice that it is back.
     */
    function retrylater() {
        if (!retrying) {
            retrying = window.setTimeout(resend, retrydelay);
            retrydelay = Math.min(retrydelay * 2, 60000);
        }
    }

    function resend() {
        window.clearTimeout(retrying);
        retrying = null;
        if (form.dataset.busy) {
            retrylater();
            return;
        }
        var again = failed().filter(function(sheet) {
            return sheet.nbBlob;
        });
        if (again.length) {
            complain('');
            again.forEach(upload);
        } else if (changes !== savedchanges) {
            autosave();
        }
    }

    /**
     * Sends a form and resolves with the answer. Rejects with a readable message when there is no proper answer.
     */
    function send(url, data, progress) {
        return new Promise(function(resolve, reject) {
            var request = new XMLHttpRequest();
            request.open('POST', url);
            request.timeout = TIMEOUT;
            if (progress) {
                request.upload.onprogress = function(event) {
                    if (event.lengthComputable) {
                        progress(Math.round(100 * event.loaded / event.total));
                    }
                };
            }
            request.onload = function() {
                var result;
                try {
                    result = JSON.parse(request.responseText);
                } catch (error) {
                    // A login page instead of an answer.
                    reject(request.status >= 500 ? failure('offline') : failure('loggedout'));
                    return;
                }
                if (result.errorcode) {
                    var expired = result.errorcode === 'requireloginerror' || result.errorcode === 'invalidsesskey';
                    reject(expired ? failure('loggedout') : new Error(result.error));
                    return;
                }
                resolve(result);
            };
            request.onerror = request.ontimeout = function() {
                reject(failure('offline'));
            };
            request.send(data);
        });
    }

    function loadImage(source) {
        return new Promise(function(resolve, reject) {
            var image = new Image();
            image.onload = function() {
                resolve(image);
            };
            image.onerror = function() {
                reject(new Error(text('photo_unreadable')));
            };
            image.src = source;
        });
    }

    /**
     * Draws a photo again: upright, small enough to send, and without the place and time that phones store in it.
     */
    function redraw(source, turn, longest, quality) {
        return loadImage(source).then(function(image) {
            var scale = Math.min(1, longest / Math.max(image.naturalWidth, image.naturalHeight));
            var width = Math.round(image.naturalWidth * scale);
            var height = Math.round(image.naturalHeight * scale);
            var canvas = document.createElement('canvas');
            canvas.width = turn ? height : width;
            canvas.height = turn ? width : height;
            var context = canvas.getContext('2d');
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            if (turn) {
                context.translate(canvas.width, 0);
                context.rotate(Math.PI / 2);
            }
            context.drawImage(image, 0, 0, width, height);
            return new Promise(function(resolve, reject) {
                canvas.toBlob(function(blob) {
                    // Gives the memory back at once: a phone may hold twenty photos.
                    canvas.width = canvas.height = 0;
                    if (blob) {
                        resolve(blob);
                    } else {
                        reject(new Error(text('photo_unreadable')));
                    }
                }, 'image/jpeg', quality);
            });
        }).then(function(blob) {
            if (maxbytes > 0 && blob.size > maxbytes && longest > 1000) {
                return redraw(source, turn, longest * 0.75, 0.7);
            }
            return blob;
        });
    }

    function showImage(sheet, blob) {
        if (sheet.dataset.image && sheet.dataset.image.indexOf('blob:') === 0) {
            URL.revokeObjectURL(sheet.dataset.image);
        }
        sheet.nbBlob = blob;
        sheet.dataset.image = URL.createObjectURL(blob);
        var image = document.createElement('img');
        image.alt = '';
        image.src = sheet.dataset.image;
        var view = sheet.querySelector('.nb-sheet-view');
        view.replaceChild(image, view.firstElementChild);
    }

    /**
     * Sends one page. The name stays the same on every try, so a repeated page replaces itself on the server.
     */
    function upload(sheet) {
        setState(sheet, 'waiting', text('state_waiting'));
        say('savestate_uploading', unfinished().length);
        return enqueue(function() {
            if (!sheet.isConnected || sheet.dataset.state === 'saved') {
                return null;
            }
            var blob = sheet.nbBlob;
            var bar = sheet.querySelector('progress');
            bar.value = 0;
            setState(sheet, 'uploading', text('state_uploading'));
            var data = new FormData();
            data.append('id', form.dataset.cmid);
            data.append('sesskey', form.elements.sesskey.value);
            data.append('draftid', form.elements.draftid.value);
            data.append('name', sheet.dataset.name);
            data.append('file', blob, sheet.dataset.name);
            return send('upload.php', data, function(percent) {
                bar.value = percent;
            }).then(function(result) {
                sheet.dataset.name = result.name;
                sheet.querySelector('[name="order[]"]').value = result.name;
                sheet.dataset.onserver = '1';
                retrydelay = FIRSTRETRY;
                // Turned or taken again meanwhile: the new picture is next in the queue.
                if (sheet.nbBlob === blob) {
                    setState(sheet, 'saved', text('state_arrived'));
                }
                // Saved page by page. Whoever closes the browser now loses nothing that has arrived.
                if (keepsdrafts && unfinished().length) {
                    return transmit('savedraft').catch(function() {
                        return null;
                    });
                }
                return null;
            }, function(error) {
                setState(sheet, 'failed', text(sheet.dataset.kept ? 'state_failedkept' : 'state_failed'));
                complain(error.message, error);
                if (error.offline) {
                    retrylater();
                }
            }).then(function() {
                if (failed().length) {
                    say(iskept() ? 'savestate_failedkept' : 'savestate_failed', failed().length);
                } else if (unfinished().length) {
                    say('savestate_uploading', unfinished().length);
                }
            });
        }).then(autosave);
    }

    function autosave() {
        if (!keepsdrafts || leaving || waiting || unfinished().length || changes === savedchanges) {
            if (!keepsdrafts && !unfinished().length && changes !== savedchanges) {
                say(iskept() ? 'savestate_readykept' : 'savestate_ready');
            }
            return null;
        }
        return save('savedraft').catch(function(error) {
            sayunsaved();
            complain(error.message, error);
            if (error.offline) {
                retrylater();
            }
        });
    }

    /**
     * Sends the work as it is now, without the pages that are not there yet. Runs inside the queue.
     */
    function transmit(action) {
        var data = new FormData(form);
        var there = sheets().filter(function(sheet) {
            return sheet.dataset.onserver;
        });
        var arrived = there.filter(function(sheet) {
            return sheet.dataset.state === 'saved';
        }).map(function(sheet) {
            return {sheet: sheet, blob: sheet.nbBlob, hash: sheet.nbHash};
        });
        var typed = answer ? answer.value : '';
        data.delete('files[]');
        data.delete('order[]');
        there.forEach(function(sheet) {
            data.append('order[]', sheet.dataset.name);
        });
        data.append('ajax', '1');
        data.set('action', action);
        return send('work.php?id=' + form.dataset.cmid, data).then(function(answered) {
            // The server gives the files names in page order. The next save must use those names.
            if (answered.names.length === there.length) {
                there.forEach(function(sheet, index) {
                    sheet.dataset.name = answered.names[index];
                    sheet.querySelector('[name="order[]"]').value = answered.names[index];
                });
            }
            if (!answered.ok) {
                throw new Error(answered.error);
            }
            retrydelay = FIRSTRETRY;
            release(arrived, typed);
            if (action !== 'submit') {
                showDraft();
            }
            return answered;
        });
    }

    /**
     * The school has these pages and this answer now. The copies on this device are no longer needed.
     */
    function release(arrived, typed) {
        var names = [];
        arrived.forEach(function(one) {
            if (one.sheet.nbBlob === one.blob && one.hash) {
                one.sheet.dataset.hash = one.hash;
                delete one.sheet.dataset.kept;
                names.push(one.sheet.nbKey);
            }
            if (one.sheet.nbBlob === one.blob) {
                one.sheet.dataset.hash = one.sheet.dataset.hash || 'saved';
                if (one.blob) {
                    setState(one.sheet, 'saved', text('state_saved'));
                }
            }
        });
        if (answer && answer.value === typed) {
            keptanswer = typed;
            answer.defaultValue = typed;
            names.push('text');
        }
        if (shelf && names.length) {
            shelf.remove(names).catch(function() {
                return null;
            });
        }
    }

    function save(action) {
        var sending = changes;
        say(action === 'submit' ? 'savestate_submitting' : 'savestate_saving');
        return enqueueResult(function() {
            return transmit(action).then(function(answered) {
                savedchanges = sending;
                if (changes === savedchanges) {
                    rearranged = false;
                }
                if (action !== 'submit') {
                    if (changes === savedchanges) {
                        say('savestate_saved', answered.time);
                    } else {
                        sayunsaved();
                    }
                }
                return answered;
            });
        });
    }

    /**
     * The status at the top of the page was written before there was a draft.
     */
    function showDraft() {
        var status = document.getElementById('nb-status');
        if (status && status.classList.contains('nb-status-open')) {
            status.textContent = text('status_draft');
            status.className = 'nb-status nb-status-partial';
        }
    }

    // Like enqueue, but the caller hears about failure.
    function enqueueResult(work) {
        return new Promise(function(resolve, reject) {
            enqueue(function() {
                return work().then(resolve, reject);
            });
        });
    }

    function newKey() {
        var letters = 'abcdefghijklmnopqrstuvwxyz0123456789';
        var key = 'k';
        for (var i = 0; i < 8; i++) {
            key += letters.charAt(Math.floor(Math.random() * letters.length));
        }
        return key;
    }

    function addFile(file, isphoto) {
        if (maxfiles > 0 && sheets().length >= maxfiles) {
            complain(text('error_toomanyfiles', maxfiles));
            return Promise.resolve();
        }
        var sheet = document.getElementById('nb-sheet').content.firstElementChild.cloneNode(true);
        var name = file.name.replace(/[^\w.\- \u00c0-\uffff]/g, '_').slice(-80);
        sheet.dataset.name = newKey() + '-' + (isphoto ? 'page.jpg' : name);
        sheet.querySelector('.nb-sheet-label').textContent = name;
        list.appendChild(sheet);
        changed();
        if (!isphoto) {
            sheet.removeAttribute('data-image');
            sheet.querySelector('[data-act="rotate"]').hidden = true;
            sheet.querySelector('.nb-filetype').textContent = name.split('.').pop().toUpperCase();
            sheet.nbBlob = file;
            renumber();
            if (maxbytes > 0 && file.size > maxbytes) {
                sheet.nbBlob = null;
                setState(sheet, 'failed', text('error_toolarge', Math.floor(maxbytes / 1048576)));
                return Promise.resolve();
            }
            return keep(sheet).then(function() {
                upload(sheet);
            });
        }
        setState(sheet, 'waiting', text('state_preparing'));
        var source = URL.createObjectURL(file);
        return redraw(source, false, LONGEST, QUALITY).then(function(blob) {
            showImage(sheet, blob);
            renumber();
            return keep(sheet).then(function() {
                upload(sheet);
            });
        }, function(error) {
            setState(sheet, 'failed', error.message);
            renumber();
        }).then(function() {
            URL.revokeObjectURL(source);
        });
    }

    function addFiles(files, isphoto) {
        // One after another: preparing several large photos at once exhausts the memory of a small phone.
        return Array.prototype.slice.call(files).reduce(function(before, file) {
            return before.then(function() {
                return addFile(file, isphoto || (file.type.indexOf('image/') === 0 && file.type !== 'image/gif'));
            });
        }, Promise.resolve());
    }

    function rotate(sheet) {
        return redraw(sheet.dataset.image, true, LONGEST, 0.88).then(function(blob) {
            return replace(sheet, blob);
        });
    }

    function replace(sheet, blob) {
        showImage(sheet, blob);
        setState(sheet, 'waiting', text('state_waiting'));
        changed();
        return keep(sheet).then(function() {
            upload(sheet);
        });
    }

    function view(sheet) {
        var images = sheets().filter(function(one) {
            return one.dataset.image;
        });
        if (images.indexOf(sheet) < 0 || !window.netibViewer) {
            return;
        }
        window.netibViewer.open(images.map(function(one) {
            return {url: one.dataset.image, label: one.querySelector('.nb-sheet-label').textContent, sheet: one};
        }), images.indexOf(sheet), {
            rotate: function(item) {
                rotate(item.sheet).then(function() {
                    window.netibViewer.refresh(item.sheet.dataset.image);
                });
            },
            retake: function(item, file) {
                var source = URL.createObjectURL(file);
                redraw(source, false, LONGEST, QUALITY).then(function(blob) {
                    replace(item.sheet, blob);
                    window.netibViewer.refresh(item.sheet.dataset.image);
                }).catch(function(error) {
                    complain(error.message);
                }).then(function() {
                    URL.revokeObjectURL(source);
                });
            }
        });
    }

    form.addEventListener('change', function(event) {
        var kind = event.target.dataset.add;
        if (kind) {
            // Copied first: emptying the field, so that the same photo can be chosen again, empties its list too.
            var files = Array.prototype.slice.call(event.target.files);
            event.target.value = '';
            addFiles(files, kind !== 'documents');
        }
    });

    form.addEventListener('click', function(event) {
        var control = event.target.closest('[data-act]');
        if (!control) {
            return;
        }
        var act = control.dataset.act;
        var sheet = control.closest('.nb-sheet');
        if (act === 'opentext') {
            document.getElementById('nb-text').classList.remove('nb-closed');
            control.hidden = true;
            answer.focus();
        } else if (act === 'view') {
            view(sheet);
        } else if (act === 'retry') {
            complain('');
            upload(sheet);
        } else if (act === 'rotate') {
            rotate(sheet);
        } else if (act === 'remove') {
            if (window.confirm(text('confirm_removepage', sheet.querySelector('.nb-sheet-label').textContent))) {
                var neighbour = sheet.nextElementSibling || sheet.previousElementSibling;
                sheet.remove();
                renumber();
                rearranged = true;
                if (shelf && sheet.nbKey) {
                    shelf.remove([sheet.nbKey]);
                }
                changed();
                (neighbour ? neighbour.querySelector('.nb-sheet-view') : form.querySelector('input[data-add]')).focus();
                enqueue(function() {
                    return null;
                }).then(autosave);
            }
        } else if (act === 'earlier' || act === 'later') {
            if (act === 'earlier') {
                list.insertBefore(sheet, sheet.previousElementSibling);
            } else {
                list.insertBefore(sheet.nextElementSibling, sheet);
            }
            renumber();
            rearranged = true;
            changed();
            // The buttons of this page moved with it, so the next press moves the same page again.
            (control.disabled ? sheet.querySelector(act === 'earlier' ? '[data-act="later"]' : '[data-act="earlier"]') : control).focus();
            window.clearTimeout(typing);
            typing = window.setTimeout(autosave, 1200);
        }
    });

    var keeping = null;
    if (answer) {
        answer.addEventListener('input', function() {
            changed();
            window.clearTimeout(typing);
            typing = window.setTimeout(autosave, 5000);
            window.clearTimeout(keeping);
            keeping = window.setTimeout(keepanswer, 400);
        });
    }

    form.addEventListener('submit', function(event) {
        event.preventDefault();
        var action = event.submitter ? event.submitter.value : 'submit';
        if (form.dataset.busy) {
            return;
        }
        complain('');
        if (failed().length) {
            complain(text('error_unfinished', failed().length));
            failed()[0].scrollIntoView({block: 'center'});
            return;
        }
        if (action === 'submit' && !sheets().length && !(answer && answer.value.trim())) {
            complain(text('error_empty'));
            return;
        }
        window.clearTimeout(typing);
        form.dataset.busy = '1';
        var buttons = form.querySelectorAll('.nb-savebar button');
        buttons.forEach(function(button) {
            button.setAttribute('aria-disabled', 'true');
        });
        // Pages that are still on their way go first.
        enqueue(function() {
            return null;
        }).then(function() {
            if (unfinished().length) {
                throw new Error(text('error_unfinished', unfinished().length));
            }
            return save(action);
        }).then(function(answered) {
            if (action === 'submit') {
                leaving = true;
                window.clearTimeout(keeping);
                // Not worth waiting long for: what is left is recognised as handed in on the next page.
                return Promise.race([shelf ? shelf.clear().catch(function() {
                    return null;
                }) : null, new Promise(function(resolve) {
                    window.setTimeout(resolve, 1000);
                })]).then(function() {
                    window.location.assign(answered.url);
                });
            }
            return null;
        }).catch(function(error) {
            complain(error.message, error);
            sayunsaved();
        }).then(function() {
            if (!leaving) {
                delete form.dataset.busy;
                buttons.forEach(function(button) {
                    button.removeAttribute('aria-disabled');
                });
            }
        });
    });

    window.addEventListener('online', function() {
        retrydelay = FIRSTRETRY;
        resend();
    });

    /**
     * Puts pages from this device back where they were, and sends them.
     */
    function restore(items) {
        items.filter(function(item) {
            return item.name !== 'text';
        }).sort(function(a, b) {
            return a.facts.position - b.facts.position;
        }).forEach(function(item) {
            var sheet = sheets().filter(function(one) {
                return item.facts.replaces && one.dataset.hash === item.facts.replaces;
            })[0];
            if (!sheet) {
                sheet = document.getElementById('nb-sheet').content.firstElementChild.cloneNode(true);
                sheet.dataset.name = newKey() + '-' + (item.facts.image ? 'page.jpg' : item.facts.label);
                sheet.querySelector('.nb-sheet-label').textContent = item.facts.label;
                list.insertBefore(sheet, list.children[item.facts.position] || null);
            }
            sheet.nbKey = item.name;
            sheet.nbHash = item.facts.hash;
            sheet.nbReplaces = item.facts.replaces;
            if (item.facts.image) {
                showImage(sheet, new Blob([item.content], {type: 'image/jpeg'}));
            } else {
                sheet.removeAttribute('data-image');
                sheet.querySelector('[data-act="rotate"]').hidden = true;
                sheet.querySelector('.nb-filetype').textContent = item.facts.label.split('.').pop().toUpperCase();
                sheet.nbBlob = item.content;
            }
            delete sheet.dataset.hash;
            sheet.dataset.kept = '1';
            changes++;
            upload(sheet);
        });
        renumber();
        items.forEach(function(item) {
            if (item.name === 'text' && answer) {
                item.content.text().then(function(value) {
                    document.getElementById('nb-text').classList.remove('nb-closed');
                    answer.value = value;
                    keptanswer = value;
                    changed();
                    enqueue(function() {
                        return null;
                    }).then(autosave);
                });
            }
        });
    }

    function lookup() {
        if (!shelf) {
            return Promise.resolve();
        }
        return window.netibKeep.missing(box, shelf).then(function(items) {
            // Somebody may have been faster than this and added pages already.
            items = items.filter(function(item) {
                return !own[item.name];
            });
            var room = maxfiles > 0 ? maxfiles - sheets().length : Infinity;
            var fits = items.filter(function(item) {
                if (item.facts.attempt !== form.elements.attempt.value) {
                    return false;
                }
                // Written on another device since then: the student decides.
                return item.name === 'text' ? answer && item.facts.base === answer.value : list && (item.facts.replaces || room-- > 0);
            });
            var others = items.filter(function(item) {
                return fits.indexOf(item) < 0;
            });
            if (fits.length) {
                restore(fits);
                document.getElementById('nb-restored').hidden = false;
            }
            if (others.length) {
                window.netibKeep.show(box, others, shelf, list && others.some(function(item) {
                    return item.name !== 'text';
                }) && room >= others.length ? function(chosen) {
                    restore(chosen.filter(function(item) {
                        return item.name !== 'text';
                    }));
                } : null);
            }
        });
    }

    keepready.then(function() {
        if (!navigator.locks) {
            return lookup();
        }
        // With the assignment open in two windows, only one of them puts pages back. Held until this window closes.
        return navigator.locks.request(['netib', box.dataset.user, box.dataset.place].join('-'), {ifAvailable: true}, function(lock) {
            return lock ? lookup().then(function() {
                return new Promise(function() {
                    return null;
                });
            }) : null;
        });
    }).catch(function() {
        return null;
    });

    // On a slow connection somebody may have typed before this script arrived.
    if (answer && answer.value !== answer.defaultValue) {
        changed();
        keepanswer();
    }

    window.addEventListener('beforeunload', function(event) {
        if (!leaving && (waiting || unfinished().length || changes !== savedchanges)) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    // What the page came with is what the school has.
    sheets().forEach(function(sheet) {
        sheet.dataset.onserver = '1';
    });
    document.documentElement.classList.add('nb-hasjs');
    renumber();
})();
