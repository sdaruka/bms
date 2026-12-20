// public/js/offline-db.js

const db = new Dexie("BTMS_OfflineDB");

// Version 1 - Original schema
db.version(1).stores({
    customers: 'id, name, phone',
    products: 'id, name',
    measurements: 'id, name',
    customer_groups: 'id, name',
    orders: 'id, order_number, status',
    previous_measurements: 'user_id',
    pending_orders: '++id, data, status',
    pending_customers: '++id, data, status',
    pending_products: '++id, data, status',
    tailors: 'id, name',
    accounts: 'id, name',
});

// Version 2 - Add financial data and reports with improved indexes
db.version(2).stores({
    customers: 'id, name, phone',
    products: 'id, name',
    measurements: 'id, name',
    customer_groups: 'id, name',
    orders: 'id, order_number, user_id, status, order_date', // Added indexes
    previous_measurements: 'user_id',
    pending_orders: '++id, data, status, timestamp',
    pending_customers: '++id, data, status, timestamp',
    pending_products: '++id, data, status, timestamp',
    tailors: 'id, name',
    accounts: 'id, name',
    // Financial Data
    chart_of_accounts: 'id, code, name, type',
    journal_entries: 'id, date, reference_number',
    // Pre-calculated Reports
    report_outstanding_orders: 'id, order_number, status',
    report_customer_balances: 'id, name, balance'
});

// Log schema version on load
db.on('ready', () => {
    // console.log('[OfflineDB] Database ready, version:', db.verno);
});

db.on('versionchange', () => {
    // console.log('[OfflineDB] Schema upgrade detected');
});

const OfflineDB = {
    async saveCustomers(customers) {
        const sanitized = JSON.parse(JSON.stringify(customers));
        return await db.customers.bulkPut(sanitized);
    },

    async getCustomers() {
        return await db.customers.toArray();
    },

    async saveProducts(products) {
        const sanitized = JSON.parse(JSON.stringify(products));
        return await db.products.bulkPut(sanitized);
    },

    async getProducts() {
        return await db.products.toArray();
    },

    async addPendingOrder(orderData) {
        // If orderData is FormData, we can't stringify it easily. 
        // But for now, let's assume it's an object if it's coming from our new logic.
        // If it's FormData, we'll just store it as is and hope Dexie handles it (it should if it's not a Proxy).
        return await db.pending_orders.add({
            data: orderData,
            status: 'pending',
            timestamp: Date.now()
        });
    },

    async getPendingOrders() {
        return await db.pending_orders.where('status').equals('pending').toArray();
    },

    async markAsSyncing(id) {
        return await db.transaction('rw', db.pending_orders, async () => {
            const item = await db.pending_orders.get(id);
            if (item && item.status === 'pending') {
                await db.pending_orders.update(id, { status: 'syncing' });
                return true;
            }
            return false;
        });
    },

    async markAsFailed(id) {
        return await db.pending_orders.update(id, { status: 'failed' });
    },

    async removeSyncedOrder(id) {
        return await db.pending_orders.delete(id);
    },

    async addPendingCustomer(customerData) {
        const sanitized = JSON.parse(JSON.stringify(customerData));
        return await db.pending_customers.add({
            data: sanitized,
            status: 'pending',
            timestamp: Date.now()
        });
    },

    async getPendingCustomers() {
        return await db.pending_customers.where('status').equals('pending').toArray();
    },

    async markCustomerAsSyncing(id) {
        return await db.transaction('rw', db.pending_customers, async () => {
            const item = await db.pending_customers.get(id);
            if (item && item.status === 'pending') {
                await db.pending_customers.update(id, { status: 'syncing' });
                return true;
            }
            return false;
        });
    },

    async markCustomerAsFailed(id) {
        return await db.pending_customers.update(id, { status: 'failed' });
    },

    async removeSyncedCustomer(id) {
        return await db.pending_customers.delete(id);
    },

    async saveOrders(orders) {
        const sanitized = JSON.parse(JSON.stringify(orders));
        return await db.orders.bulkPut(sanitized);
    },

    async getOrders() {
        return await db.orders.toArray();
    },

    async saveMeasurements(measurements) {
        const sanitized = JSON.parse(JSON.stringify(measurements));
        return await db.measurements.bulkPut(sanitized);
    },

    async getMeasurements() {
        return await db.measurements.toArray();
    },

    async saveCustomerGroups(groups) {
        const sanitized = JSON.parse(JSON.stringify(groups));
        return await db.customer_groups.bulkPut(sanitized);
    },

    async getCustomerGroups() {
        return await db.customer_groups.toArray();
    },

    async savePreviousMeasurements(userId, data) {
        const sanitized = JSON.parse(JSON.stringify(data));
        return await db.previous_measurements.put({ user_id: userId, data: sanitized });
    },

    async getPreviousMeasurements(userId) {
        const result = await db.previous_measurements.get(userId);
        return result ? result.data : null;
    },

    async addPendingProduct(productData) {
        // productData might be FormData, handle carefully
        return await db.pending_products.add({
            data: productData,
            status: 'pending',
            timestamp: Date.now()
        });
    },

    async getPendingProducts() {
        return await db.pending_products.where('status').equals('pending').toArray();
    },

    async markProductAsSyncing(id) {
        return await db.transaction('rw', db.pending_products, async () => {
            const item = await db.pending_products.get(id);
            if (item && item.status === 'pending') {
                await db.pending_products.update(id, { status: 'syncing' });
                return true;
            }
            return false;
        });
    },

    async markProductAsFailed(id) {
        return await db.pending_products.update(id, { status: 'failed' });
    },

    async removeSyncedProduct(id) {
        return await db.pending_products.delete(id);
    },

    async saveTailors(tailors) {
        const sanitized = JSON.parse(JSON.stringify(tailors));
        return await db.tailors.bulkPut(sanitized);
    },

    async getTailors() {
        return await db.tailors.toArray();
    },

    async saveAccounts(accounts) {
        const sanitized = JSON.parse(JSON.stringify(accounts));
        return await db.accounts.bulkPut(sanitized);
    },

    async getAccounts() {
        return await db.accounts.toArray();
    },

    async saveOrders(orders) {
        const sanitized = JSON.parse(JSON.stringify(orders));
        return await db.orders.bulkPut(sanitized);
    },

    async getOrders() {
        return await db.orders.toArray();
    },

    // Financial Data Methods
    async saveChartOfAccounts(accounts) {
        const sanitized = JSON.parse(JSON.stringify(accounts));
        return await db.chart_of_accounts.bulkPut(sanitized);
    },

    async getChartOfAccounts() {
        return await db.chart_of_accounts.toArray();
    },

    async saveJournalEntries(entries) {
        const sanitized = JSON.parse(JSON.stringify(entries));
        return await db.journal_entries.bulkPut(sanitized);
    },

    async getJournalEntries() {
        return await db.journal_entries.toArray();
    },

    // Report Data Methods
    async saveReportOutstandingOrders(orders) {
        const sanitized = JSON.parse(JSON.stringify(orders));
        return await db.report_outstanding_orders.bulkPut(sanitized);
    },

    async getReportOutstandingOrders() {
        return await db.report_outstanding_orders.toArray();
    },

    async saveReportCustomerBalances(balances) {
        const sanitized = JSON.parse(JSON.stringify(balances));
        return await db.report_customer_balances.bulkPut(sanitized);
    },

    async getReportCustomerBalances() {
        return await db.report_customer_balances.toArray();
    },

    async syncAllData() {
        try {
            // console.log('[OfflineDB] Starting full sync...');
            const baseUrl = window.APP_URL || '';
            const syncUrl = `${baseUrl}/api/sync-all`;
            // console.log('[OfflineDB] Fetching from:', syncUrl);

            const response = await fetch(syncUrl);
            if (!response.ok) {
                console.error('[OfflineDB] Sync failed with status:', response.status);
                throw new Error('Sync failed');
            }

            const data = await response.json();
            // console.log('[OfflineDB] Received data:', {
            //     customers: data.customers?.length || 0,
            //     products: data.products?.length || 0,
            //     orders: data.recentOrders?.length || 0,
            //     accounts: data.financial?.chart_of_accounts?.length || 0,
            //     journalEntries: data.financial?.journal_entries?.length || 0
            // });

            // console.log('[OfflineDB] Saving data to IndexedDB...');
            await Promise.all([
                this.saveCustomers(data.customers),
                this.saveProducts(data.products),
                this.saveMeasurements(data.measurements),
                this.saveCustomerGroups(data.customerGroups),
                this.saveTailors(data.tailors),
                this.saveOrders(data.recentOrders),
                this.saveAccounts(data.accounts),
                // Financial Data
                this.saveChartOfAccounts(data.financial.chart_of_accounts),
                this.saveJournalEntries(data.financial.journal_entries),
                // Report Data
                this.saveReportOutstandingOrders(data.reports.outstanding_orders),
                this.saveReportCustomerBalances(data.reports.customer_balances)
            ]);

            // console.log('[OfflineDB] All data saved successfully');
            // console.log('[OfflineDB] Full sync completed at', data.timestamp);

            // Trigger page pre-caching
            if (navigator.serviceWorker && navigator.serviceWorker.controller) {
                navigator.serviceWorker.controller.postMessage({
                    action: 'preCachePages',
                    baseUrl: baseUrl
                });
                // console.log('[OfflineDB] Triggered page pre-caching');
            }

            return { success: true, timestamp: data.timestamp };
        } catch (error) {
            console.error('[OfflineDB] Full sync failed:', error);
            console.error('[OfflineDB] Error stack:', error.stack);
            return { success: false, error: error.message };
        }
    }
};

window.db = db;
window.OfflineDB = OfflineDB;
window.OfflineDB_Version = "1.1"; // For debugging
