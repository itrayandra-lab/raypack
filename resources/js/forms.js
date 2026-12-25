// Komponen Alpine untuk form dengan baris dinamis dan pratinjau hitungan.
const rupiah = (value) => 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');

export function registerForms(Alpine) {
    Alpine.magic('rp', () => rupiah);

    let key = 0;
    const keyed = (rows) => rows.map((row) => ({ ...row, key: ++key }));

    Alpine.data('quotationForm', ({ rows, products, customerId, minMargin, previousUrl, excludeId, schedule }) => ({
        rows: keyed(rows),
        schedule: keyed(schedule),
        addTerm() {
            this.schedule.push({ percent: Math.max(0, 100 - this.percentTotal()) || '', label: '', key: ++key });
        },
        percentTotal() {
            return Math.round(this.schedule.reduce((sum, t) => sum + (Number(t.percent) || 0), 0) * 100) / 100;
        },
        pickProduct(row) {
            row.specification = this.product(row)?.spec ?? '';
            this.loadPrevious(row);
        },
        products,
        customerId: String(customerId ?? ''),
        minMargin,
        previous: {},
        init() {
            this.rows.forEach((row) => this.loadPrevious(row));
            this.$watch('customerId', () => this.rows.forEach((row) => this.loadPrevious(row)));
        },
        add() {
            this.rows.push({ product_id: '', qty: 1, margin: this.minMargin || 0, specification: '', note: '', is_option: false, key: ++key });
        },
        product(row) {
            return this.products.find((p) => String(p.id) === String(row.product_id));
        },
        price(row) {
            const product = this.product(row);
            return product ? product.base + (Number(row.margin) || 0) : 0;
        },
        subtotal(row) {
            return this.price(row) * (Number(row.qty) || 0);
        },
        total() {
            return this.rows.reduce((sum, row) => sum + (row.is_option ? 0 : this.subtotal(row)), 0);
        },
        belowMoq(row) {
            const product = this.product(row);
            return product && Number(row.qty) < product.moq;
        },
        belowMargin(row) {
            return row.product_id && Number(row.margin) < this.minMargin;
        },
        previousFor(row) {
            return this.previous[`${this.customerId}:${row.product_id}`];
        },
        async loadPrevious(row) {
            const cacheKey = `${this.customerId}:${row.product_id}`;
            if (!this.customerId || !row.product_id || cacheKey in this.previous) return;
            this.previous[cacheKey] = null;
            const params = new URLSearchParams({ customer_id: this.customerId, product_id: row.product_id });
            if (excludeId) params.set('exclude', excludeId);
            const response = await fetch(`${previousUrl}?${params}`, { headers: { Accept: 'application/json' } });
            if (response.ok) {
                const data = await response.json();
                this.previous[cacheKey] = data && data.price !== undefined ? data : null;
            }
        },
    }));

    Alpine.data('poSupplierForm', ({ rows, suppliers, supplierId, rate, freight, duty }) => ({
        rows: keyed(rows),
        suppliers,
        supplierId: String(supplierId ?? ''),
        rate,
        freight,
        duty,
        add() {
            this.rows.push({ po_customer_item_id: '', product_id: '', qty: 1, unit_cost: 0, key: ++key });
        },
        supplier() {
            return this.suppliers.find((s) => String(s.id) === this.supplierId);
        },
        currency() {
            return this.supplier()?.currency ?? 'IDR';
        },
        pickSupplier() {
            this.rate = this.supplier()?.rate ?? 1;
        },
        subtotal() {
            return this.rows.reduce((sum, r) => sum + (Number(r.qty) || 0) * (Number(r.unit_cost) || 0), 0);
        },
        total() {
            return this.subtotal() * (Number(this.rate) || 0) + (Number(this.freight) || 0) + (Number(this.duty) || 0);
        },
    }));

    Alpine.data('addressRows', (rows) => ({
        rows: keyed(rows),
        add() {
            this.rows.push({ label: '', address: '', key: ++key });
        },
    }));

    Alpine.data('invoiceForm', ({ values, selected, dp, isPkp, basis, poValue }) => ({
        values,
        selected,
        dp,
        basis,
        subtotal() {
            if (this.basis === 'PO') return poValue;
            return this.selected.reduce((sum, id) => sum + (this.values[id] || 0), 0);
        },
        tax() {
            return isPkp ? Math.round(this.subtotal() * 11) / 100 : 0;
        },
        total() {
            return this.subtotal() + this.tax() - (this.basis === 'SJ' ? Number(this.dp) || 0 : 0);
        },
    }));

    Alpine.data('extraRows', (rows) => ({
        rows: keyed(rows),
        add(kind) {
            this.rows.push({ kind, description: '', qty: '', qty_per_carton: '', key: ++key });
        },
    }));
}
