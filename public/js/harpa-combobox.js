/**
 * HARPA — Searchable Combobox (Ketik + Dropdown, Case-Insensitive)
 * Mengubah dropdown Pasar & Komoditas menjadi kotak ketik yang bisa dicari
 * tanpa peka huruf besar/kecil, sekaligus tetap menjaga ID resmi (<select>).
 */
(function () {
    var TARGET_NAMES = ['market_id', 'commodity_id', 'commodity_id_1', 'commodity_id_2'];

    function norm(str) {
        return String(str || '').toLowerCase().replace(/\s+/g, ' ').trim();
    }

    function enhanceSelect(sel) {
        if (!sel || sel.disabled || sel.multiple || sel.dataset.comboReady === '1') return;
        if (TARGET_NAMES.indexOf(sel.name) === -1 && sel.dataset.searchable !== '1') return;

        var minOpts = sel.name === 'market_id' ? 2 : 5;
        if (sel.options.length < minOpts) return;

        sel.dataset.comboReady = '1';

        var wrap = document.createElement('div');
        wrap.className = 'harpa-combo';
        if (sel.closest('.filter')) {
            wrap.classList.add('is-in-filter');
        }

        var input = document.createElement('input');
        input.type = 'text';
        input.className = 'harpa-combo-input';
        input.autocomplete = 'off';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.placeholder = sel.name === 'market_id' ? 'Ketik atau pilih pasar...' : 'Ketik atau pilih komoditas...';

        var chevron = document.createElement('span');
        chevron.className = 'harpa-combo-arrow';
        chevron.setAttribute('aria-hidden', 'true');
        chevron.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>';

        var list = document.createElement('div');
        list.className = 'harpa-combo-list';
        list.setAttribute('role', 'listbox');
        list.hidden = true;

        sel.parentNode.insertBefore(wrap, sel);
        wrap.appendChild(sel);
        wrap.appendChild(input);
        wrap.appendChild(chevron);
        wrap.appendChild(list);

        sel.classList.add('harpa-combo-native');
        sel.tabIndex = -1;

        // Cegah galat HTML5 "invalid form control is not focusable" pada <select required> yang tersembunyi
        var isRequired = sel.required;
        if (isRequired) {
            sel.required = false;
            var parentForm = sel.closest('form');
            if (parentForm) {
                parentForm.addEventListener('submit', function (e) {
                    if (!sel.value) {
                        e.preventDefault();
                        input.setCustomValidity('Silakan pilih salah satu opsi terlebih dahulu.');
                        input.reportValidity();
                        input.focus();
                        renderList('');
                    } else {
                        input.setCustomValidity('');
                    }
                });
            }
        }

        var activeIndex = -1;
        var filteredItems = [];

        function selectedText() {
            var opt = sel.options[sel.selectedIndex];
            return opt ? opt.textContent.trim() : '';
        }

        function syncInputFromSelect() {
            input.value = selectedText();
        }

        function closeList() {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
        }

        function selectOption(opt) {
            if (!opt) return;
            var changed = sel.value !== opt.value;
            sel.value = opt.value;
            input.setCustomValidity('');
            syncInputFromSelect();
            closeList();
            if (changed) {
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function renderList(query) {
            var q = norm(query);
            list.innerHTML = '';
            filteredItems = [];
            activeIndex = -1;

            Array.prototype.slice.call(sel.options).forEach(function (opt) {
                var label = opt.textContent.trim();
                if (q !== '' && norm(label).indexOf(q) === -1) return;

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'harpa-combo-opt';
                if (opt.value === sel.value) {
                    btn.classList.add('is-selected');
                }
                btn.setAttribute('role', 'option');
                btn.textContent = label;
                btn.addEventListener('mousedown', function (e) {
                    // Cegah blur sebelum klik selesai
                    e.preventDefault();
                    selectOption(opt);
                });

                list.appendChild(btn);
                filteredItems.push({ opt: opt, el: btn });
            });

            if (filteredItems.length === 0) {
                var empty = document.createElement('div');
                empty.className = 'harpa-combo-empty';
                empty.textContent = 'Tidak ditemukan — coba kata kunci lain';
                list.appendChild(empty);
            }

            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }

        function highlight(idx) {
            filteredItems.forEach(function (item, i) {
                item.el.classList.toggle('is-active', i === idx);
                if (i === idx && item.el.scrollIntoView) {
                    item.el.scrollIntoView({ block: 'nearest' });
                }
            });
            activeIndex = idx;
        }

        syncInputFromSelect();

        input.addEventListener('focus', function () {
            input.select();
            renderList('');
        });

        input.addEventListener('click', function () {
            if (list.hidden) {
                renderList('');
            }
        });

        input.addEventListener('input', function () {
            renderList(input.value);
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (list.hidden) renderList(input.value);
                if (filteredItems.length > 0) {
                    highlight((activeIndex + 1) % filteredItems.length);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (filteredItems.length > 0) {
                    highlight((activeIndex - 1 + filteredItems.length) % filteredItems.length);
                }
            } else if (e.key === 'Enter' && !list.hidden) {
                e.preventDefault();
                if (activeIndex >= 0 && filteredItems[activeIndex]) {
                    selectOption(filteredItems[activeIndex].opt);
                } else if (filteredItems.length === 1) {
                    selectOption(filteredItems[0].opt);
                } else {
                    closeList();
                }
            } else if (e.key === 'Escape') {
                closeList();
                syncInputFromSelect();
            }
        });

        input.addEventListener('blur', function () {
            // Cocokkan otomatis tanpa peka huruf besar/kecil jika pengguna selesai mengetik tanpa klik
            var typed = norm(input.value);
            if (typed !== '') {
                var exact = Array.prototype.slice.call(sel.options).find(function (opt) {
                    return norm(opt.textContent) === typed;
                });
                if (exact) {
                    selectOption(exact);
                    return;
                }
            }
            closeList();
            syncInputFromSelect();
        });

        sel.addEventListener('change', syncInputFromSelect);
    }

    function init() {
        document.querySelectorAll('main select').forEach(enhanceSelect);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
