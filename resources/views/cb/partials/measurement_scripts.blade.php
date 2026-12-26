<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <script>
        document.addEventListener('alpine:init', () => {
            const areaFormat = new Intl.NumberFormat('en-IN', { maximumFractionDigits: 6 });
            const moneyFormat = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });
            const number = (value) => {
                const parsed = Number(value);
                return Number.isFinite(parsed) ? Math.max(0, parsed) : 0;
            };
            const toPaise = (value) => Math.round((value + value * Number.EPSILON) * 100);

            Alpine.data('cbMeasurements', () => {
                const saved = {{ Illuminate\Support\Js::from($sheet) }};
                const numeric = value => value == null || value === '' ? '' : Number(value);

                return {
                    saving: false,
                    saveMessage: '',
                    saveError: false,
                    rows: [],
                    charges: [],
                    nextId: 1,
                    scanning: false,
                    scanMessage: '',
                    scanError: false,
                    rowNames: {
                        category: 'Category Name',
                        heading: 'Heading',
                        measurement: 'Description',
                    },

                    init() {
                        if (saved === null) {
                            this.rows.push(this.makeRow('category'), this.makeRow('measurement'));
                        } else {
                            this.rows = saved.rows.map(row => ({
                                ...this.makeRow(row.type), category_id: row.category_id ?? null, description: row.description ?? '',
                                rate: numeric(row.rate), length: numeric(row.length),
                                width: numeric(row.width), nung: numeric(row.nung),
                            }));
                            this.charges = saved.charges.map(charge => ({
                                id: this.nextId++, description: charge.description ?? '',
                                qty: numeric(charge.qty), amount: numeric(charge.amount),
                            }));
                        }
                        const form = this.$root.closest('form');
                        const quotation = form.elements.quotation_id;
                        this.loadCategories(quotation.dataset.categoryRates);
                        this.appliedQuotation = quotation.value;
                        this.latestQuotation = quotation.options[1]?.value ?? '';
                        quotation.addEventListener('change', () => this.applyQuotation(quotation));
                        form.addEventListener('input', () => { this.saveMessage = ''; });
                        form.addEventListener('submit', event => {
                            event.preventDefault();
                            this.saveBill(form);
                        });
                        window.addEventListener('beforeprint', () => {
                            for (const field of form.querySelectorAll('#bill_no, #bill_date, #to_name, #to_address')) {
                                const copy = document.createElement('div');
                                copy.className = 'bill-print-value metadata-copy';
                                copy.textContent = field.value;
                                field.after(copy);
                            }
                        });
                        window.addEventListener('afterprint', () => {
                            form.querySelectorAll('.metadata-copy').forEach(node => node.remove());
                        });
                    },

                    quotedCategories: [],
                    activeCategory: null,
                    highlighted: -1,
                    appliedQuotation: '',
                    latestQuotation: '',
                    revisionRates: null,
                    suggestedPrices: {},
                    categoryError: false,

                    async loadCategories(url) {
                        try {
                            const response = await fetch(url, {headers: {Accept: 'application/json'}, cache: 'no-store'});
                            if (!response.ok) throw new Error();
                            this.quotedCategories = await response.json();
                        } catch {
                            this.categoryError = true;
                        }
                    },

                    normalizeName(name) {
                        return (name || '').trim().replace(/\s+/g, ' ').toLowerCase();
                    },

                    suggestions(row) {
                        if (this.activeCategory !== row.id || row.type !== 'category') return [];
                        const term = this.normalizeName(row.description);
                        return this.quotedCategories.filter(entry => this.normalizeName(entry.category_name).includes(term));
                    },

                    rateKey(row) {
                        return row.category_id != null
                            ? 'cat_' + row.category_id : 'custom:' + this.normalizeName(row.description);
                    },

                    setSuggestedPrice(row, rate) {
                        row.rate = rate ? Number(rate.price) : '';
                        if (rate) this.suggestedPrices[row.id] = row.rate;
                        else delete this.suggestedPrices[row.id];
                    },

                    openCategories(row) {
                        this.activeCategory = row.type === 'category' ? row.id : null;
                        this.highlighted = -1;
                    },

                    editCategory(row) {
                        if (row.type !== 'category') return;
                        // A typed label no longer identifies a permanent CS category.
                        row.category_id = null;
                        if (this.suggestedPrices[row.id] === row.rate) row.rate = '';
                        delete this.suggestedPrices[row.id];
                        this.openCategories(row);
                    },

                    categoryKey(row, event) {
                        const choices = this.suggestions(row);
                        if (!choices.length) return;
                        if (event.key === 'Escape') {
                            this.activeCategory = null;
                        } else if (event.key === 'Enter') {
                            event.preventDefault();
                            const exact = choices.filter(entry => this.normalizeName(entry.category_name) === this.normalizeName(row.description));
                            const choice = choices[this.highlighted] || (exact.length === 1 ? exact[0] : null);
                            if (choice) this.chooseCategory(row, choice);
                        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                            event.preventDefault();
                            this.highlighted = Math.min(choices.length - 1, Math.max(0,
                                this.highlighted + (event.key === 'ArrowDown' ? 1 : -1)));
                            this.$nextTick(() => document.getElementById('cb-choice-' + row.id + '-' + this.highlighted)
                                ?.scrollIntoView({block: 'nearest'}));
                        }
                    },

                    chooseCategory(row, category) {
                        row.category_id = category.category_id ?? null;
                        row.description = category.category_name;
                        this.activeCategory = null;
                        this.saveMessage = '';
                        // Manual mode only seeds an empty input. Never replace a typed amount.
                        if (!this.appliedQuotation && row.rate !== '' && row.rate != null
                            && this.suggestedPrices[row.id] !== row.rate) return;

                        const target = this.appliedQuotation || this.latestQuotation;
                        const rate = this.appliedQuotation && this.revisionRates
                            ? this.revisionRates.get(this.rateKey(row))
                            : category.rates.find(entry => String(entry.quotation_id) === target);
                        this.setSuggestedPrice(row, rate);
                    },

                    loadingRates: false,

                    async applyQuotation(select) {
                        const feedback = document.getElementById('quotation-feedback');
                        const option = select.selectedOptions[0];
                        if (this.scanning || this.saving || this.loadingRates) {
                            select.value = this.appliedQuotation;
                            feedback.textContent = 'Finish the current operation before switching rates.';
                            return;
                        }
                        this.saveMessage = '';
                        if (!option.value) {
                            this.appliedQuotation = '';
                            this.revisionRates = null;
                            this.suggestedPrices = {};
                            feedback.textContent = 'Current rates kept for manual editing.';
                            return;
                        }

                        this.loadingRates = true;
                        select.disabled = true;
                        feedback.textContent = 'Loading rates…';
                        try {
                            const response = await fetch(option.dataset.rates, {headers: {Accept: 'application/json'}, cache: 'no-store'});
                            const result = await response.json();
                            if (!response.ok || String(result.project_id) !== select.dataset.project || String(result.letterpad_id) !== select.dataset.letterpad) {
                                throw new Error(result.message || 'Unable to load this quotation.');
                            }

                            const rates = new Map();
                            for (const rate of Object.values(result.rates)) {
                                const key = this.rateKey({category_id: rate.category_id, description: rate.custom_category_name});
                                if (rates.has(key)) throw new Error('Ambiguous category rates. Check the quotation.');
                                rates.set(key, rate);
                            }
                            this.revisionRates = rates;
                            this.appliedQuotation = option.value;
                            let count = 0;
                            let missing = 0;
                            for (const row of this.rows) {
                                if (row.type !== 'category') continue;
                                const key = this.rateKey(row);
                                const rate = rates.get(key);
                                if (rate) {
                                    this.setSuggestedPrice(row, rate);
                                    count++;
                                } else if (row.category_id != null || this.quotedCategories.some(entry => entry.key === key)
                                    || this.suggestedPrices[row.id] !== undefined) {
                                    // Never carry a different revision's price into the selected one.
                                    this.setSuggestedPrice(row, null);
                                    missing++;
                                }
                            }
                            feedback.textContent = count + ' rates updated.' + (missing ? ' ' + missing + ' unavailable in this revision and cleared.' : '');

                        } catch (error) {
                            select.value = this.appliedQuotation;
                            feedback.textContent = error instanceof SyntaxError ? 'Could not load rates. Try again.' : error.message;
                        } finally {
                            select.disabled = false;
                            this.loadingRates = false;
                        }
                    },

                    async saveBill(form) {
                        if (this.loadingRates) {
                            this.saveError = true;
                            this.saveMessage = 'Wait for the quotation rates to load, then save again.';
                            return;
                        }
                        if (this.saving || this.scanning) return;
                        this.saving = true;
                        this.saveError = false;
                        this.saveMessage = '';
                        const payload = Object.fromEntries(new FormData(form));
                        payload.rows = this.rows.map(({id, ...row}) => row);
                        payload.charges = this.charges.map(({id, ...charge}) => charge);
                        try {
                            const response = await fetch(form.action, {
                                method: 'PUT',
                                headers: {'Content-Type': 'application/json', Accept: 'application/json',
                                    'X-CSRF-TOKEN': payload._token},
                                body: JSON.stringify(payload),
                            });
                            const result = await response.json();
                            if (!response.ok || !result.success) throw new Error(result.message || 'Could not save the bill.');
                            this.saveMessage = 'Bill saved. Total ' + this.formatMoney(result.total_amount);
                        } catch (error) {
                            this.saveError = true;
                            this.saveMessage = error instanceof SyntaxError ? 'Could not save. Refresh your session and retry.' : error.message;
                        } finally {
                            this.saving = false;
                        }
                    },

                    async scanPhoto() {
                        if (this.scanning || this.saving || this.loadingRates) {
                            return;
                        }

                        const input = this.$refs.scanImage;
                        const photo = input.files[0];
                        if (!photo) {
                            this.scanError = true;
                            this.scanMessage = 'Choose a measurement sheet first.';
                            return;
                        }

                        this.scanning = true;
                        this.scanError = false;
                        this.scanMessage = '';

                        const form = new FormData();
                        form.append('image', photo);

                        try {
                            const response = await fetch(@json(route('cb.bills.scan', $bill->id)), {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                },
                                body: form,
                            });
                            const result = await response.json().catch(() => null);

                            if (!response.ok || result?.success !== true || !Array.isArray(result.rows)) {
                                throw new Error(result?.message || 'The photo scan failed. Please try again.');
                            }
                            if (result.rows.length === 0) {
                                throw new Error('No measurement rows were found. Try a clearer photo.');
                            }

                            const imported = result.rows.map((row) => ({
                                ...this.makeRow(row.row_type === 'item' ? 'measurement' : row.row_type),
                                description: row.description,
                                length: row.length ?? '',
                                width: row.width ?? '',
                                nung: row.row_type === 'item' ? (row.nung ?? 1) : '',
                                rate: row.rate ?? '',
                            }));

                            const [category, measurement] = this.rows;
                            const hasEmptyStarterRows = saved === null && this.rows.length === 2
                                && category.type === 'category' && measurement.type === 'measurement'
                                && category.id === 1 && category.description === '' && category.rate === ''
                                && measurement.id === 2 && measurement.description === ''
                                && measurement.length === '' && measurement.width === '' && measurement.nung === 1;
                            this.rows = hasEmptyStarterRows ? imported : [...this.rows, ...imported];
                            input.value = '';
                            const count = imported.length;
                            this.scanMessage = `Imported ${count} ${count === 1 ? 'row' : 'rows'}. Use the row dropdown to change any Heading to Category and enter its Rate.`;
                        } catch (error) {
                            this.scanError = true;
                            this.scanMessage = error instanceof TypeError
                                ? 'Could not complete the photo scan. Check your connection and try again.'
                                : error.message;
                        } finally {
                            this.scanning = false;
                        }
                    },

                    onTypeChange(row) {
                        row.category_id = null;
                        delete this.suggestedPrices[row.id];
                        this.activeCategory = null;
                        if (row.type === 'measurement' && (row.nung === '' || row.nung === null)) {
                            row.nung = 1;
                        }
                    },

                    makeRow(type) {
                        return {
                            id: this.nextId++,
                            category_id: null,
                            type,
                            description: '',
                            rate: '',
                            length: '',
                            width: '',
                            nung: type === 'measurement' ? 1 : '',
                        };
                    },

                    addRow(type, position = this.rows.length) {
                        const row = this.makeRow(type);
                        this.rows.splice(position, 0, row);
                        this.$nextTick(() => document.getElementById('bill-row-' + row.id)?.focus());
                    },

                    copyRow(index) {
                        const row = this.rows[index];
                        let position = index + 1;
                        if (row.type === 'category') {
                            while (position < this.rows.length && this.rows[position].type !== 'category') {
                                position++;
                            }
                        }

                        const copy = { ...row, id: this.nextId++ };
                        this.rows.splice(position, 0, copy);
                        this.$nextTick(() => document.getElementById('bill-row-' + copy.id)?.focus());
                    },

                    addCharge() {
                        const charge = { id: this.nextId++, description: '', qty: '', amount: '' };
                        this.charges.push(charge);
                        this.$nextTick(() => document.getElementById('bill-charge-' + charge.id)?.focus());
                    },

                    updateCategoryRate(categoryId, value) {
                        const row = this.rows.find((r) => r.id === categoryId);
                        if (row) {
                            row.rate = value === '' ? '' : Number(value);
                        }
                    },

                    chargeTotal(charge) {
                        const qty = charge.qty === '' || charge.qty === null || charge.qty === undefined ? 1 : number(charge.qty);
                        return toPaise(qty * number(charge.amount)) / 100;
                    },

                    area(row) {
                        return number(row.length) * number(row.width) * number(row.nung);
                    },

                    get summary() {
                        const groups = [];
                        let group;

                        for (const row of this.rows) {
                            if (row.type === 'category') {
                                group = { id: row.id, name: row.description.trim() || 'Untitled category', area: 0, rate: number(row.rate) };
                                groups.push(group);
                            } else if (row.type === 'measurement') {
                                if (!group) {
                                    group = { id: 'uncategorized', name: 'Uncategorized', area: 0, rate: 0 };
                                    groups.push(group);
                                }
                                group.area += this.area(row);
                            }
                        }

                        return groups.map((group) => ({ ...group, amount: toPaise(group.area * group.rate) / 100 }));
                    },

                    get grandTotal() {
                        const categoryPaise = this.summary.reduce((total, group) => total + toPaise(group.amount), 0);
                        const chargePaise = this.charges.reduce((total, charge) => total + toPaise(this.chargeTotal(charge)), 0);
                        return (categoryPaise + chargePaise) / 100;
                    },

                    formatArea(value) {
                        return areaFormat.format(value);
                    },

                    formatMoney(value) {
                        return moneyFormat.format(value);
                    },
                };
            });
        });
    </script>
