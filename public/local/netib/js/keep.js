// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version. See http://www.gnu.org/licenses/.

/**
 * Keeps homework that the school does not have yet on this device, so that closing the browser does not lose it.
 *
 * Everything is encrypted with a key that the server gives only to the student it belongs to, after login. On a shared computer
 * the next person finds nothing readable. Work leaves the device when the server has confirmed it, when the student logs out, and
 * after a week.
 *
 * Used by work.js, and by the login page to clean up after a logout.
 *
 * @copyright 2026 2Netib
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    var DATABASE = 'netib-work';
    var WEEK = 7 * 24 * 60 * 60 * 1000;
    // Encrypting needs the whole file in memory at once, which a phone cannot do with a long video.
    var LARGEST = 25 * 1048576;
    var COUNTS = 'netib-kept';
    var LOGGEDOUT = 'netib_loggedout';

    function open() {
        return new Promise(function(resolve, reject) {
            var request = window.indexedDB.open(DATABASE, 1);
            request.onupgradeneeded = function() {
                request.result.createObjectStore('items', {keyPath: 'id'}).createIndex('user', 'user');
            };
            request.onsuccess = function() {
                resolve(request.result);
            };
            request.onerror = request.onblocked = function() {
                reject(request.error || new Error('blocked'));
            };
        });
    }

    /**
     * Runs one transaction. Resolves only when the browser has written it, not when it has accepted it.
     */
    function run(mode, work) {
        return open().then(function(database) {
            return new Promise(function(resolve, reject) {
                var transaction = database.transaction('items', mode, {durability: 'strict'});
                var result = work(transaction.objectStore('items'));
                transaction.oncomplete = function() {
                    resolve(result && 'result' in result ? result.result : undefined);
                };
                transaction.onerror = transaction.onabort = function() {
                    reject(transaction.error || new Error('aborted'));
                };
            }).finally(function() {
                database.close();
            });
        });
    }

    // How many pages of whom wait here. Read by every page, to warn before logging out.
    function count() {
        return run('readonly', function(store) {
            return store.getAll();
        }).then(function(items) {
            var counts = {};
            items.forEach(function(item) {
                counts[item.user] = (counts[item.user] || 0) + 1;
            });
            window.localStorage.setItem(COUNTS, JSON.stringify(counts));
        });
    }

    function removeWhere(test) {
        return run('readwrite', function(store) {
            store.openCursor().onsuccess = function(event) {
                var cursor = event.target.result;
                if (cursor) {
                    if (test(cursor.value)) {
                        cursor.delete();
                    }
                    cursor.continue();
                }
            };
        }).then(count);
    }

    /**
     * Removes what is too old, and what belongs to people who logged out on this device.
     */
    function clean() {
        var cookie = document.cookie.match(new RegExp('(?:^|; )' + LOGGEDOUT + '=([\\d.]+)'));
        var gone = cookie ? cookie[1].split('.') : [];
        gone.forEach(function(user) {
            // Unsaved grades and comments, kept by grading.js.
            Object.keys(window.localStorage).forEach(function(key) {
                if (key.indexOf('netib-grade-' + user + '-') === 0) {
                    window.localStorage.removeItem(key);
                }
            });
        });
        return removeWhere(function(item) {
            return gone.indexOf(String(item.user)) >= 0 || item.time < Date.now() - WEEK;
        }).then(function() {
            if (cookie) {
                document.cookie = LOGGEDOUT + '=; Max-Age=0; path=/';
            }
        });
    }

    function bytes(base64) {
        return Uint8Array.from(window.atob(base64), function(letter) {
            return letter.charCodeAt(0);
        });
    }

    /**
     * Opens the store for one student and one assignment.
     *
     * @param {String} user Number of the student.
     * @param {String} place Number of the assignment.
     * @param {String} secret Key of this student, from the server.
     * @return {Promise} Rejects where the browser offers no storage or no encryption, for example without https.
     */
    function store(user, place, secret) {
        if (!window.indexedDB || !window.crypto || !window.crypto.subtle) {
            return Promise.reject(new Error('unavailable'));
        }
        var subtle = window.crypto.subtle;
        return clean().then(function() {
            return subtle.importKey('raw', bytes(secret), 'AES-GCM', false, ['encrypt', 'decrypt']);
        }).then(function(key) {
            function encrypt(data) {
                var iv = window.crypto.getRandomValues(new Uint8Array(12));
                return subtle.encrypt({name: 'AES-GCM', iv: iv}, key, data).then(function(sealed) {
                    return {iv: iv, data: sealed};
                });
            }
            function decrypt(sealed) {
                return subtle.decrypt({name: 'AES-GCM', iv: sealed.iv}, key, sealed.data);
            }
            return {
                /** Keeps a file or text (content) with some facts about it. Keeping the same name again replaces it. */
                put: function(name, facts, content) {
                    if (content.size > LARGEST) {
                        return Promise.reject(new Error('toolarge'));
                    }
                    return new Response(content).arrayBuffer().then(function(data) {
                        return Promise.all([encrypt(new TextEncoder().encode(JSON.stringify(facts))), encrypt(data)]);
                    }).then(function(sealed) {
                        return run('readwrite', function(items) {
                            items.put({id: [user, place, name].join(':'), user: user, place: place, name: name, time: Date.now(),
                                facts: sealed[0], content: sealed[1]});
                        });
                    }).then(count);
                },
                /** Everything kept for this assignment. What cannot be read any more is left out. */
                list: function() {
                    return run('readonly', function(items) {
                        return items.index('user').getAll(user);
                    }).then(function(items) {
                        return Promise.all(items.filter(function(item) {
                            return item.place === place;
                        }).map(function(item) {
                            return Promise.all([decrypt(item.facts), decrypt(item.content)]).then(function(opened) {
                                return {name: item.name, facts: JSON.parse(new TextDecoder().decode(opened[0])),
                                    content: new Blob([opened[1]])};
                            }, function() {
                                return null;
                            });
                        }));
                    }).then(function(items) {
                        return items.filter(Boolean);
                    });
                },
                /** Forgets everything for this assignment, once it was handed in. */
                clear: function() {
                    return removeWhere(function(item) {
                        return item.user === user && item.place === place;
                    });
                },
                remove: function(names) {
                    return removeWhere(function(item) {
                        return item.user === user && item.place === place && names.indexOf(item.name) >= 0;
                    });
                }
            };
        });
    }

    /** The fingerprint that Moodle uses for stored files. */
    function fingerprint(content) {
        return new Response(content).arrayBuffer().then(function(data) {
            return window.crypto.subtle.digest('SHA-1', data);
        }).then(function(digest) {
            return Array.prototype.map.call(new Uint8Array(digest), function(byte) {
                return ('0' + byte.toString(16)).slice(-2);
            }).join('');
        });
    }

    /**
     * Shows work that never reached the school and has no place in the form, so that the student decides about it.
     *
     * @param {HTMLElement} box
     * @param {Array} items From list().
     * @param {Object} shelf
     * @param {Function|null} add Puts the pages into the form, where that is possible.
     */
    function show(box, items, shelf, add) {
        var strings = JSON.parse(box.dataset.strings);
        var list = document.createElement('ul');
        list.className = 'nb-pages';
        items.forEach(function(item) {
            var entry = document.createElement('li');
            if (item.name === 'text') {
                var text = document.createElement('textarea');
                text.readOnly = true;
                text.rows = 4;
                text.setAttribute('aria-label', strings.typedanswer);
                item.content.text().then(function(value) {
                    text.value = value;
                });
                entry.appendChild(text);
            } else {
                var link = document.createElement('a');
                link.href = URL.createObjectURL(item.facts.image ? new Blob([item.content], {type: 'image/jpeg'}) : item.content);
                link.download = item.facts.label;
                if (item.facts.image) {
                    var image = document.createElement('img');
                    image.src = link.href;
                    image.alt = '';
                    link.appendChild(image);
                }
                link.appendChild(document.createTextNode(item.facts.label));
                entry.appendChild(link);
            }
            list.appendChild(entry);
        });
        function button(label, style, act) {
            var control = document.createElement('button');
            control.type = 'button';
            control.className = style;
            control.textContent = label;
            control.addEventListener('click', act);
            return control;
        }
        function names() {
            return items.map(function(item) {
                return item.name;
            });
        }
        var actions = document.createElement('p');
        actions.className = 'nb-actions';
        if (add) {
            actions.appendChild(button(strings.kept_add, 'btn btn-primary', function() {
                box.hidden = true;
                add(items);
            }));
        }
        actions.appendChild(button(strings.kept_delete, 'btn', function() {
            shelf.remove(names()).then(function() {
                box.hidden = true;
            });
        }));
        box.replaceChildren(document.createElement('p'), list, actions);
        box.firstChild.textContent = strings.kept_leftover;
        box.hidden = false;
    }

    /**
     * What is kept for this assignment and is not at the school yet. Forgets what is.
     */
    function missing(box, shelf) {
        var known = JSON.parse(box.dataset.hashes);
        return shelf.list().then(function(items) {
            return Promise.all(items.map(function(item) {
                return item.name === 'text' ? item.content.text().then(function(text) {
                    return text.trim() === box.dataset.answer.trim();
                }) : known.indexOf(item.facts.hash) >= 0;
            })).then(function(arrived) {
                var done = items.filter(function(item, index) {
                    return arrived[index];
                });
                return (done.length ? shelf.remove(done.map(function(item) {
                    return item.name;
                })) : Promise.resolve()).then(function() {
                    return items.filter(function(item) {
                        return done.indexOf(item) < 0;
                    });
                });
            });
        });
    }

    window.netibKeep = {store: store, clean: clean, fingerprint: fingerprint, show: show, missing: missing};

    // An assignment that is closed or handed in has no form, but may still have work waiting here.
    var place = document.getElementById('nb-kept');
    if (place && !document.getElementById('nb-handin')) {
        store(place.dataset.user, place.dataset.place, place.dataset.secret).then(function(shelf) {
            return missing(place, shelf).then(function(items) {
                if (items.length) {
                    show(place, items, shelf, null);
                }
            });
        }).catch(function() {
            return null;
        });
    }

    if (document.currentScript && document.currentScript.dataset.clean) {
        clean().catch(function() {
            return null;
        });
    }
})();
