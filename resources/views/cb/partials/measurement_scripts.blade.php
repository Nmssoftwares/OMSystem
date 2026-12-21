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
                                ...this.makeRow(row.type), description: row.description ?? '',
                                rate: numeric(row.rate), length: numeric(row.length),
                                width: numeric(row.width), nung: numeric(row.nung),
                            }));
                            this.charges = saved.charges.map(charge => ({
                                id: this.nextId++, description: charge.description ?? '',
                                qty: numeric(charge.qty), amount: numeric(charge.amount),
                            }));
                        }
                        const form = this.$root.closest('form');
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

                    async saveBill(form) {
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
                        if (this.scanning || this.saving) {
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
                        if (row.type === 'measurement' && (row.nung === '' || row.nung === null)) {
                            row.nung = 1;
                        }
                    },

                    makeRow(type) {
                        return {
                            id: this.nextId++,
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
