// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version. See http://www.gnu.org/licenses/.

/**
 * The grading workspace: looks at pages, and saves grades without losing them on a broken connection.
 *
 * Nothing moves to the next student until the server has confirmed the grade.
 *
 * @copyright 2026 2Netib
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    document.documentElement.classList.add('nb-hasjs');

    // Pages of the student's work.
    var stage = document.getElementById('nb-stage');
    var tools = document.getElementById('nb-worktools');
    var figures = Array.prototype.slice.call(stage.querySelectorAll('figure[data-page]'));
    var ZOOMS = [50, 75, 100, 150, 200, 300];
    var zoom = 100;
    var turns = {};
    // The page that was asked for with the buttons, until the teacher scrolls by hand.
    var wanted = null;

    function layout(figure) {
        var box = figure.querySelector('.nb-turn');
        var image = figure.querySelector('img');
        if (!image.naturalWidth) {
            return;
        }
        var turn = turns[figure.dataset.page] || 0;
        // "100 %" fits the width of the panel, up to a size at which handwriting is comfortable to read.
        var fit = Math.min(stage.clientWidth - 24, 860);
        var width = Math.round(fit * zoom / 100);
        box.style.width = width + 'px';
        if (turn % 2) {
            var scale = width / image.naturalHeight;
            image.style.width = Math.round(image.naturalWidth * scale) + 'px';
            box.style.height = Math.round(image.naturalWidth * scale) + 'px';
        } else {
            image.style.width = width + 'px';
            box.style.height = 'auto';
        }
        image.style.display = 'block';
        image.style.transformOrigin = '0 0';
        image.style.transform = ['none', 'translateX(' + width + 'px) rotate(90deg)',
            'translate(' + width + 'px, ' + Math.round(width * image.naturalHeight / image.naturalWidth) + 'px) rotate(180deg)',
            'translateY(' + box.style.height + ') rotate(270deg)'][turn];
        box.style.minHeight = '';
    }

    function current() {
        if (wanted !== null) {
            return wanted;
        }
        var middle = stage.getBoundingClientRect().top + stage.clientHeight / 3;
        var found = 0;
        figures.forEach(function(figure, index) {
            if (figure.getBoundingClientRect().top <= middle) {
                found = index;
            }
        });
        return found;
    }

    function count() {
        document.getElementById('nb-pagecount').textContent = (current() + 1) + ' / ' + figures.length;
    }

    function go(index) {
        wanted = Math.max(0, Math.min(index, figures.length - 1));
        var figure = figures[wanted];
        stage.scrollTop += figure.getBoundingClientRect().top - stage.getBoundingClientRect().top - 8;
        count();
    }

    if (tools) {
        figures.forEach(function(figure) {
            var image = figure.querySelector('img');
            figure.querySelector('.nb-turn').style.minHeight = '20rem';
            if (image.complete) {
                layout(figure);
            }
            image.addEventListener('load', function() {
                layout(figure);
                // A picture that arrives later pushes the following ones down.
                if (wanted !== null) {
                    go(wanted);
                }
                count();
            });
        });
        ['wheel', 'touchmove', 'pointerdown', 'keydown'].forEach(function(name) {
            stage.addEventListener(name, function() {
                wanted = null;
            }, {passive: true});
        });
        window.addEventListener('resize', function() {
            figures.forEach(layout);
        });
        stage.addEventListener('scroll', count, {passive: true});
        count();
        tools.addEventListener('click', function(event) {
            var control = event.target.closest('[data-tool]');
            if (!control) {
                return;
            }
            var tool = control.dataset.tool;
            var page = current();
            if (tool === 'up') {
                go(page - 1);
            } else if (tool === 'down') {
                go(page + 1);
            } else if (tool === 'rotate') {
                var number = figures[page].dataset.page;
                turns[number] = ((turns[number] || 0) + 1) % 4;
                layout(figures[page]);
            } else if (tool === 'full') {
                if (document.fullscreenElement) {
                    document.exitFullscreen();
                } else if (stage.requestFullscreen) {
                    stage.requestFullscreen();
                }
            } else {
                var step = ZOOMS.indexOf(zoom) + (tool === 'in' ? 1 : -1);
                zoom = ZOOMS[Math.max(0, Math.min(step, ZOOMS.length - 1))];
                figures.forEach(layout);
                go(page);
            }
        });
    }

    // Moodle sends student files as downloads, for safety. The browser's own viewer may show a PDF from memory.
    stage.addEventListener('click', function(event) {
        var control = event.target.closest('[data-pdf]');
        if (!control) {
            return;
        }
        control.disabled = true;
        window.fetch(control.dataset.pdf).then(function(response) {
            if (!response.ok) {
                throw new Error();
            }
            return response.blob();
        }).then(function(blob) {
            var frame = document.createElement('iframe');
            frame.title = control.closest('.nb-paper').querySelector('strong').textContent;
            frame.src = URL.createObjectURL(new Blob([blob], {type: 'application/pdf'}));
            control.closest('.nb-paper').appendChild(frame);
            control.remove();
        }).catch(function() {
            control.disabled = false;
        });
    });

    var stepper = document.querySelector('.nb-stepper');
    stepper.addEventListener('change', function() {
        stepper.submit();
    });

    var form = document.getElementById('nb-grading');
    if (!form) {
        return;
    }
    var strings = JSON.parse(form.dataset.strings);
    var state = document.getElementById('nb-gradestate');
    var problem = document.getElementById('nb-gradeerror');
    var grade = document.getElementById('nb-gradefield');
    var comment = document.getElementById('nb-comment');
    var key = form.dataset.key;
    var busy = false;
    var leaving = false;

    function values() {
        var list = [];
        new FormData(form).forEach(function(value, name) {
            if (name !== 'token' && name !== 'sesskey') {
                list.push([name, value]);
            }
        });
        return JSON.stringify(list);
    }

    var saved = values();

    // The browser may refuse storage. Then the page still works, without the extra copy.
    function store(value) {
        try {
            if (value === null) {
                window.localStorage.removeItem(key);
            } else {
                window.localStorage.setItem(key, value);
            }
        } catch (error) {
            return false;
        }
        return true;
    }

    function restore() {
        var kept = null;
        try {
            kept = JSON.parse(window.localStorage.getItem(key));
        } catch (error) {
            return;
        }
        if (!kept) {
            return;
        }
        kept.forEach(function(pair) {
            var fields = form.elements[pair[0]];
            if (!fields) {
                return;
            }
            if (fields instanceof RadioNodeList || fields.type === 'checkbox') {
                (fields.length ? Array.prototype.slice.call(fields) : [fields]).forEach(function(field) {
                    field.checked = field.checked || field.value === pair[1];
                });
            } else {
                fields.value = pair[1];
            }
        });
        state.textContent = strings.gradestate_restored;
    }

    function isChanged() {
        return values() !== saved;
    }

    function complain(message) {
        problem.textContent = message || '';
        problem.hidden = !message;
    }

    function setBusy(on) {
        busy = on;
        form.querySelectorAll('.nb-gradebar button').forEach(function(button) {
            if (on) {
                button.setAttribute('aria-disabled', 'true');
            } else {
                button.removeAttribute('aria-disabled');
            }
        });
    }

    function save(action) {
        if (busy) {
            return;
        }
        setBusy(true);
        complain('');
        state.textContent = strings.gradestate_saving;
        var sending = values();
        var data = new FormData(form);
        data.set('action', action);
        data.append('ajax', '1');
        var stopper = window.AbortController ? new AbortController() : null;
        var timer = window.setTimeout(function() {
            if (stopper) {
                stopper.abort();
            }
        }, 60000);
        // Not form.action: the buttons are called "action" too.
        window.fetch(form.getAttribute('action'), {method: 'POST', body: data, signal: stopper ? stopper.signal : undefined})
        .then(function(response) {
            return response.text();
        }, function() {
            throw new Error(strings.error_offline_grade);
        }).then(function(body) {
            var result;
            try {
                result = JSON.parse(body);
            } catch (error) {
                throw new Error(strings.error_loggedout_grade);
            }
            if (!result.ok) {
                throw new Error(result.error);
            }
            saved = sending;
            store(null);
            form.elements.token.value = result.token;
            state.textContent = strings.gradestate_saved.replace('{a}', result.time);
            if (action === 'next' || result.reload) {
                leaving = true;
                window.location.assign(result.url);
                return;
            }
            setBusy(false);
        }).catch(function(error) {
            state.textContent = store(sending) ? strings.gradestate_kept : strings.gradestate_unsaved;
            complain(error.message);
            setBusy(false);
        }).then(function() {
            window.clearTimeout(timer);
        });
    }

    form.addEventListener('submit', function(event) {
        event.preventDefault();
        save(event.submitter ? event.submitter.value : 'next');
    });
    form.addEventListener('input', function() {
        state.textContent = isChanged() ? strings.gradestate_unsaved : '';
    });
    form.addEventListener('click', function(event) {
        var phrase = event.target.closest('.nb-phrases button');
        if (phrase) {
            comment.value = (comment.value.trim() ? comment.value.trim() + '\n' : '') + phrase.textContent;
            state.textContent = strings.gradestate_unsaved;
            comment.focus();
        }
    });
    document.addEventListener('keydown', function(event) {
        var command = event.ctrlKey || event.metaKey;
        if (command && event.key === 'Enter') {
            event.preventDefault();
            save('next');
        } else if (command && event.key.toLowerCase() === 's') {
            event.preventDefault();
            save('save');
        } else if (event.altKey && !command) {
            var target = {KeyN: 'nb-next', KeyP: 'nb-previous'}[event.code];
            if (target && document.getElementById(target)) {
                event.preventDefault();
                document.getElementById(target).click();
            } else if (event.code === 'KeyG' && grade) {
                event.preventDefault();
                grade.focus();
            }
        }
    });
    window.addEventListener('beforeunload', function(event) {
        if (!leaving && (busy || isChanged())) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    // On a slow connection somebody may have typed before this script arrived. That is not saved, and not to be replaced.
    var isearly = Array.prototype.some.call(form.elements, function(field) {
        if (field.type === 'checkbox' || field.type === 'radio') {
            return field.checked !== field.defaultChecked;
        }
        if (field.tagName === 'SELECT') {
            var original = Array.prototype.filter.call(field.options, function(option) {
                return option.defaultSelected;
            })[0] || field.options[0];
            return original && field.value !== original.value;
        }
        return field.type !== 'hidden' && field.defaultValue !== undefined && field.value !== field.defaultValue;
    });
    if (isearly) {
        saved = '';
        state.textContent = strings.gradestate_unsaved;
    } else {
        restore();
    }
    // On a phone the keyboard would cover the work.
    if (grade && !isearly && window.matchMedia('(min-width: 62rem)').matches) {
        grade.focus();
        if (grade.select) {
            grade.select();
        }
    }
})();
