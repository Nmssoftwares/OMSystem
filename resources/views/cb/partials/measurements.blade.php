<div id="cbSheet" class="mt-4" x-data="cbMeasurements">
    <section x-cloak aria-labelledby="summary-title">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h2 id="summary-title" class="font-bold">Grand Total Summary</h2>
            <button type="button" x-on:click="addCharge()"
                class="bill-no-print font-semibold text-teal-800">
                + Add Extra / Fixed Item
            </button>
        </div>

        <div class="bill-table-wrap" tabindex="0" role="region" aria-label="Grand total summary table">
            <table class="w-full">
                <thead class="font-semibold">
                    <tr>
                        <th scope="col" class="w-16 text-center">Sr No.</th>
                        <th scope="col" class="text-left">Item Description</th>
                        <th scope="col" class="w-28 text-right">Total</th>
                        <th scope="col" class="w-28 text-right">Rate</th>
                        <th scope="col" class="w-32 text-right">Amount</th>
                        <th scope="col" class="bill-no-print w-20 text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(group, idx) in summary" :key="group.id">
                        <tr>
                            <td class="text-center font-semibold" x-text="idx + 1"></td>
                            <th scope="row" class="text-left font-semibold" x-text="group.name"></th>
                            <td class="text-right" x-text="formatArea(group.area)"></td>
                            <td class="text-right">
                                <input type="number" min="0" step="any" inputmode="decimal"
                                    :value="group.rate || ''" :disabled="group.id === 'uncategorized'"
                                    x-on:input="updateCategoryRate(group.id, $event.target.value)"
                                    placeholder="0"
                                    :aria-label="'Rate for ' + group.name"
                                    class="bill-no-print w-20 text-right">
                                <span class="bill-print-value" x-text="formatMoney(group.rate)"></span>
                            </td>
                            <td class="text-right font-semibold" x-text="formatMoney(group.amount)"></td>
                            <td class="bill-no-print text-center text-slate-400">Auto</td>
                        </tr>
                    </template>

                    <template x-for="(charge, cIdx) in charges" :key="charge.id">
                        <tr>
                            <td class="text-center font-semibold" x-text="summary.length + cIdx + 1"></td>
                            <td>
                                <input type="text" maxlength="1000" aria-label="Extra item description" x-model="charge.description" placeholder="e.g. Machine return tempo rent"
                                    :id="'bill-charge-' + charge.id"
                                    class="bill-no-print w-full">
                                <span class="bill-print-value font-semibold" x-text="charge.description"></span>
                            </td>
                            <td class="text-right">
                                <input type="number" min="0" step="any" inputmode="decimal" aria-label="Extra quantity" x-model.number="charge.qty"
                                    placeholder="1"
                                    class="bill-no-print w-20 text-right">
                                <span class="bill-print-value" x-text="charge.qty || ''"></span>
                            </td>
                            <td class="text-right">
                                <input type="number" min="0" step="any" inputmode="decimal" aria-label="Fixed amount or unit rate" x-model.number="charge.amount"
                                    placeholder="Rate/Amt"
                                    class="bill-no-print w-20 text-right">
                                <span class="bill-print-value" x-text="formatMoney(charge.amount)"></span>
                            </td>
                            <td class="text-right font-semibold" x-text="formatMoney(chargeTotal(charge))"></td>
                            <td class="bill-no-print text-center">
                                <button type="button" x-on:click="charges.splice(cIdx, 1)"
                                    class="font-semibold text-red-700">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
                <tfoot>
                    <tr class="bill-grand-total font-bold text-white">
                        <td colspan="4" class="text-right">Total Amount</td>
                        <td class="text-right" x-text="formatMoney(grandTotal)"></td>
                        <td class="bill-no-print"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <section x-cloak aria-labelledby="measurements-title">
        <small x-show="categoryError" class="bill-no-print">Quotation suggestions unavailable. You can still enter rates manually.</small>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 id="measurements-title" class="font-bold">Measurements</h2>
            <div class="bill-no-print flex flex-wrap gap-2">
                <button type="button" x-on:click="addRow('category')" class="font-semibold text-teal-800">+ Add Category</button>
                <button type="button" x-on:click="addRow('heading')" class="font-semibold">+ Add Heading</button>
                <button type="button" x-on:click="addRow('measurement')" class="bg-teal-800 font-semibold text-white">+ Add Measurement</button>
            </div>
        </div>

        <div class="bill-no-print mb-4">
            <div class="flex flex-wrap items-end gap-3">
                <label class="grid flex-1 gap-1 font-semibold">
                    Rough measurement sheet <small>JPG, PNG or WebP up to 5 MB. Scanning sends this photo to Gemini.</small>
                    <input type="file" accept="image/jpeg,image/png,image/webp"
                        x-ref="scanImage" :disabled="scanning"
                        x-on:change="scanMessage = ''"
                        class="w-full font-normal">
                </label>
                <button type="button" x-on:click="scanPhoto()" :disabled="scanning" :aria-busy="scanning"
                    class="inline-flex items-center gap-2 font-semibold text-teal-800">
                    <span x-show="scanning" aria-hidden="true" class="spinner-border spinner-border-sm"></span>
                    <span x-text="scanning ? 'Scanning…' : 'Scan Rough Page'">Scan Rough Page</span>
                </button>
            </div>
            <div role="status" aria-live="polite">
                <p x-show="scanMessage" x-text="scanMessage"
                    :class="scanError ? 'bg-red-50 text-red-800' : 'bg-teal-50 text-teal-900'"
                    class="mt-3"></p>
            </div>
        </div>

        <div class="bill-table-wrap" tabindex="0" role="region" aria-label="Measurement table">
            <table class="w-full">
                <thead class="text-left font-semibold">
                    <tr>
                        <th scope="col" class="w-full">Description</th>
                        <th scope="col" class="text-right">Length</th>
                        <th scope="col" class="text-right">Width</th>
                        <th scope="col" class="text-right">Nung</th>
                        <th scope="col" class="text-right">Total</th>
                        <th scope="col" class="bill-no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, index) in rows" :key="row.id">
                        <tr :class="{
                            'bill-section-row': row.type !== 'measurement',
                            'bg-teal-50 font-bold text-teal-950': row.type === 'category',
                            'bg-slate-50 font-semibold text-slate-700': row.type === 'heading',
                        }">
                            <td>
                                <div class="flex items-center gap-2">
                                    <select x-model="row.type" x-on:change="onTypeChange(row)"
                                        :aria-label="'Row type, row ' + (index + 1)"
                                        class="bill-no-print shrink-0 font-semibold">
                                        <option value="category">Category</option>
                                        <option value="heading">Heading</option>
                                        <option value="measurement">Item</option>
                                    </select>
                                    <input type="text" maxlength="1000" x-model="row.description" autocomplete="off"
                                        x-on:focus="openCategories(row)" x-on:input="editCategory(row)"
                                        x-on:keydown="categoryKey(row, $event)" x-on:blur="activeCategory = null"
                                        :role="row.type === 'category' ? 'combobox' : null"
                                        :aria-expanded="suggestions(row).length > 0"
                                        :aria-controls="'cb-choices-' + row.id"
                                        :aria-activedescendant="activeCategory === row.id && highlighted >= 0 ? 'cb-choice-' + row.id + '-' + highlighted : null" :id="'bill-row-' + row.id"
                                        :placeholder="row.type === 'heading' ? 'e.g. First Floor / Room 1' : rowNames[row.type]"
                                        :aria-label="rowNames[row.type] + ', row ' + (index + 1)"
                                        class="w-full">
                                </div>
                                <div class="bill-no-print cb-choices" role="listbox" :id="'cb-choices-' + row.id"
                                    x-show="suggestions(row).length">
                                    <template x-for="(entry, pos) in suggestions(row)" :key="entry.key">
                                        <button type="button" role="option" tabindex="-1" :id="'cb-choice-' + row.id + '-' + pos"
                                            :aria-selected="highlighted === pos" x-on:mousedown.prevent
                                            x-on:click="chooseCategory(row, entry)">
                                            <span x-text="entry.category_name"></span>
                                            <small x-text="entry.unit + (entry.category_id == null ? ' · Custom' : '')"></small>
                                        </button>
                                    </template>
                                </div>
                                <span class="bill-print-value" x-text="row.description"></span>
                            </td>
                            <td x-show="row.type !== 'category'">
                                <input type="number" min="0" step="any" inputmode="decimal"
                                    x-model.number="row.length" :disabled="row.type !== 'measurement'" :aria-label="'Length, row ' + (index + 1)"
                                    class="w-20 text-right">
                                <span class="bill-print-value" x-text="row.type === 'measurement' ? row.length : ''"></span>
                            </td>
                            <td x-show="row.type !== 'category'">
                                <input type="number" min="0" step="any" inputmode="decimal"
                                    x-model.number="row.width" :disabled="row.type !== 'measurement'" :aria-label="'Width, row ' + (index + 1)"
                                    class="w-20 text-right">
                                <span class="bill-print-value" x-text="row.type === 'measurement' ? row.width : ''"></span>
                            </td>
                            <td x-show="row.type !== 'category'">
                                <input type="number" min="0" step="any" inputmode="decimal"
                                    x-model.number="row.nung" :disabled="row.type !== 'measurement'" :aria-label="'Nung, row ' + (index + 1)"
                                    x-on:keydown.enter.prevent="addRow('measurement', index + 1)"
                                    class="w-20 text-right">
                                <span class="bill-print-value" x-text="row.type === 'measurement' ? row.nung : ''"></span>
                            </td>
                            <td class="text-right" :colspan="row.type === 'category' ? 4 : 1">
                                <div x-show="row.type === 'category'" class="bill-no-print flex items-center justify-end gap-1">
                                    Rate
                                    <input type="number" min="0" step="any" inputmode="decimal" x-model.number="row.rate" x-on:input="delete suggestedPrices[row.id]"
                                        :aria-label="'Rate, row ' + (index + 1)"
                                        class="w-20 text-right">
                                </div>
                                <span class="bill-print-value" x-text="row.type === 'category' && row.rate !== '' ? 'Rate ' + formatMoney(row.rate) : ''"></span>
                                <output x-show="row.type === 'measurement'" x-text="formatArea(area(row))"></output>
                            </td>
                            <td class="bill-no-print">
                                <div class="flex gap-1 font-semibold">
                                    <button type="button" x-on:click="addRow('measurement', index + 1)" title="Add row below"
                                        :aria-label="'Add measurement below row ' + (index + 1)"
                                        class="text-teal-800">+</button>
                                    <button type="button" x-on:click="copyRow(index)" :aria-label="'Copy row ' + (index + 1)">Copy</button>
                                    <button type="button" x-on:click="rows.splice(index, 1)" :aria-label="'Delete row ' + (index + 1)"
                                        class="text-red-700">Delete</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>
    <div x-cloak class="bill-no-print d-flex flex-wrap justify-content-end align-items-center gap-2">
        <span role="status" x-text="saveMessage" :class="saveError ? 'text-red-700' : 'text-success'"></span>
        <button type="button" x-on:click="window.print()" class="font-semibold" style="color: #0f2a52; border-color: #0f2a52;">Print / Save as PDF</button>
        <button class="save-bill" type="submit" :disabled="saving || scanning">
            <i class="bi bi-floppy me-1"></i><span x-text="saving ? 'Saving...' : 'Save Bill'">Save Bill</span>
        </button>
    </div>
</div>
