<script>
    window.orderForm = function(isEdit = false) {
        const products = @json($productsJson);
        const oldItems = @json(old('items') ?? ($orderItemsForAlpine ?? []));
        const customers = Array.from(
            new Map(@json($customers).map(c => [c.id, c])).values()
        );
        const customerGroups = @json($customerGroups ?? []);
        const tailors = @json($tailors ?? []);
        const measurements = @json($measurements ?? []);

        return {
            // ---- Component State ----
            isEdit,
            products,
            customers,
            customerGroups,
            tailors,
            measurements,
            items: [],
            previousMeasurements: {},
            selectedUserId: @json(old('user_id') ?? ($order->user_id ?? '')),
            selectedProduct: '',
            remarks: '',
            discount: @json(old('discount', $order->discount ?? 0)),
            design_charge: @json(old('design_charge', $order->design_charge ?? 0)),
            received: @json(old('received', $order->received ?? 0)),
            customerJustChanged: false,
            hoveredPreview: null,

            // ---- Modal State ----
            showModal: false,
            isLoading: false,
            customerErrors: {},
            customerErrorMessage: '',
            newCustomer: {
                name: '',
                phone: '',
                country_code: '+91',
                customer_group_id: customerGroups.length > 0 ? customerGroups[0].id : ''
            },
            showItemModal: false,
            productErrorMessage: '',
            productErrors: {},
            newProduct: {
                name: '',
                description: '',
                rate: '',
                effective_date: new Date().toISOString().slice(0, 10),
                measurement_ids: [],
                images: null
            },

            // ---- Camera State ----
            showCameraModal: false,
            videoStream: null,
            capturedImage: null,
            currentItemIndexForCamera: null,
            cameraFacingMode: 'environment',
            hasMultipleCameras: false,
            showDesignSelectorModal: false,
            currentItemIndexForDesignModal: null,
            tempSelectedDesignIds: [],
            isSyncingPending: false,

            // ---- Measurement Picker Modal State ----
            showMeasPickerModal: false,
            measPickerList: [],
            measPickerLoading: false,
            measPickerTargetItemUid: null,

            // ---- Initialization ----
            async init() {
                if (navigator.onLine) {
                    if (window.OfflineDB) {
                        OfflineDB.saveProducts(this.products);
                        OfflineDB.saveCustomers(this.customers);
                        OfflineDB.saveMeasurements(this.measurements);
                        OfflineDB.saveCustomerGroups(this.customerGroups);
                        OfflineDB.saveTailors(this.tailors);
                    }
                } else if (window.OfflineDB) {
                    const offlineProducts = await OfflineDB.getProducts();
                    const offlineCustomers = await OfflineDB.getCustomers();
                    const offlineMeasurements = await OfflineDB.getMeasurements();
                    const offlineGroups = await OfflineDB.getCustomerGroups();
                    const offlineTailors = await OfflineDB.getTailors();

                    if (offlineProducts.length > 0) this.products = offlineProducts;
                    if (offlineCustomers.length > 0) this.customers = offlineCustomers;
                    if (offlineMeasurements.length > 0) this.measurements = offlineMeasurements;
                    if (offlineGroups.length > 0) this.customerGroups = offlineGroups;
                    if (offlineTailors.length > 0) this.tailors = offlineTailors;
                }

                this.items = oldItems.map(item => {
                    const prod = item.product ?? {};
                    const productData = this.products.find(p => p.id === (item.product_id ?? item.product?.id));
                    const mappedItem = {
                        uid: Date.now() + '-' + Math.random(),
                        order_item_id: item.id ?? null,
                        product_id: item.product_id ?? prod?.id ?? null,
                        name: prod?.name ?? item.name ?? '',
                        rate: item.rate ?? 0,
                        quantity: item.quantity || 1,
                        narration: item.narration || '',
                        designs: (productData?.designs || []).map(d => ({
                            id: d.id,
                            design_title: d.design_title,
                            image_url: d.image_url ?? '/placeholder.jpg'
                        })),
                        selectedDesignIds: item.designs?.map(d => d.id) || [],
                        custom_design_title: item.custom_design_title || '',
                        existing_custom_designs: item.existing_custom_designs || [],
                        measurements: (item.measurements || []).map(m => ({
                            id: m.id,
                            name: m.name,
                            pivot: {
                                value: m.pivot?.value || m.value || 0
                            }
                        })),
                        isCollapsed: false,
                        duplicate: false
                    };
                    mappedItem.customDesignFiles = [];
                    return mappedItem;
                });

                this.$watch('selectedUserId', () => {
                    if (this.selectedUserId === '') {
                        this.resetOrder();
                        this.previousMeasurements = {};
                    } else if (this.customerJustChanged) {
                        this.resetOrder();
                        this.customerJustChanged = false;
                        this.fetchPreviousMeasurements(); // reload after customer change
                    } else {
                        this.fetchPreviousMeasurements(); // load on initial selection
                    }
                });

                // For new orders: if customer is pre-selected (e.g. via old() data),
                // fetch measurements immediately so addItem() can auto-fill
                if (!this.isEdit && this.selectedUserId) {
                    this.fetchPreviousMeasurements();
                }

                if (this.isEdit && this.selectedUserId) {
                    this.fetchPreviousMeasurements();
                }

            },

            async syncPendingOrders() {
                if (!navigator.onLine || this.isSyncingPending || !window.OfflineDB) return;
                this.isSyncingPending = true;

                try {
                    const pendingCustomers = await OfflineDB.getPendingCustomers();
                    const idMap = {};
                    const prodIdMap = {};

                    for (const customer of pendingCustomers) {
                        try {
                            const success = await OfflineDB.markCustomerAsSyncing(customer.id);
                            if (!success) continue;

                            const response = await fetch('{{ route('customers.store.simple') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                                },
                                body: JSON.stringify(customer.data)
                            });
                            if (response.ok) {
                                const data = await response.json();
                                if (customer.data.id) {
                                    idMap[customer.data.id] = data.user.id;
                                }
                                await OfflineDB.removeSyncedCustomer(customer.id);
                            } else if (response.status === 422) {
                                const errorData = await response.json();
                                if (errorData.errors && errorData.errors.phone) {
                                    const existing = this.customers.find(c => c.phone === customer.data.phone);
                                    if (existing) {
                                        idMap[customer.data.id] = existing.id;
                                        await OfflineDB.removeSyncedCustomer(customer.id);
                                        continue;
                                    }
                                }
                                await OfflineDB.markCustomerAsFailed(customer.id);
                            } else {
                                await OfflineDB.markCustomerAsFailed(customer.id);
                            }
                        } catch (e) {
                            await OfflineDB.markCustomerAsFailed(customer.id);
                        }
                    }

                    const pendingProducts = await OfflineDB.getPendingProducts();
                    for (const product of pendingProducts) {
                        try {
                            const success = await OfflineDB.markProductAsSyncing(product.id);
                            if (!success) continue;

                            const formData = new FormData();
                            formData.append('name', product.data.name);
                            formData.append('description', product.data.description);
                            formData.append('rate', product.data.rate);
                            formData.append('effective_date', product.data.effective_date);
                            product.data.measurement_ids.forEach(id => formData.append('measurement_ids[]', id));

                            const response = await fetch('{{ route('products.store') }}', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                                },
                                body: formData
                            });
                            if (response.ok) {
                                const data = await response.json();
                                if (product.data.id) {
                                    prodIdMap[product.data.id] = data.id;
                                }
                                await OfflineDB.removeSyncedProduct(product.id);
                            } else {
                                await OfflineDB.markProductAsFailed(product.id);
                            }
                        } catch (e) {
                            await OfflineDB.markProductAsFailed(product.id);
                        }
                    }

                    const pending = await OfflineDB.getPendingOrders();
                    for (const order of pending) {
                        try {
                            const success = await OfflineDB.markAsSyncing(order.id);
                            if (!success) continue;

                            let body = order.data;

                            for (const key in body) {
                                if (key === 'user_id' && idMap[body[key]]) {
                                    body[key] = idMap[body[key]];
                                }
                                if (key.includes('[product_id]') && prodIdMap[body[key]]) {
                                    body[key] = prodIdMap[body[key]];
                                }
                            }

                            if (!(body instanceof FormData)) {
                                const fd = new FormData();
                                for (const key in body) {
                                    if (Array.isArray(body[key])) {
                                        body[key].forEach(val => fd.append(key, val));
                                    } else {
                                        fd.append(key, body[key]);
                                    }
                                }
                                body = fd;
                            }

                            const response = await fetch('{{ route('orders.store') }}', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                                },
                                body: body
                            });
                            if (response.ok) {
                                await OfflineDB.removeSyncedOrder(order.id);
                            } else {
                                await OfflineDB.markAsFailed(order.id);
                            }
                        } catch (e) {
                            await OfflineDB.markAsFailed(order.id);
                        }
                    }
                } finally {
                    this.isSyncingPending = false;
                }
            },

            resetNewCustomerForm() {
                const regularGroup = this.customerGroups.find(
                    group => group.name.toLowerCase() === 'regular'
                );
                const defaultGroupId = regularGroup
                    ? regularGroup.id
                    : (this.customerGroups.length > 0 ? this.customerGroups[0].id : '');
                this.newCustomer = {
                    name: '',
                    phone: '',
                    country_code: '+91',
                    customer_group_id: defaultGroupId
                };
                this.customerErrors = {};
                this.customerErrorMessage = '';
            },

            async createCustomer() {
                this.isLoading = true;
                this.customerErrors = {};
                this.customerErrorMessage = '';

                if (!navigator.onLine && window.OfflineDB) {
                    const tempId = 'temp-' + Date.now();
                    const customerData = { ...this.newCustomer, id: tempId };
                    await OfflineDB.addPendingCustomer(customerData);
                    this.customers.push(customerData);
                    this.selectedUserId = tempId;
                    this.showModal = false;
                    this.resetNewCustomerForm();
                    this.isLoading = false;
                    alert('You are offline. Saved locally.');
                    return;
                }

                try {
                    const response = await fetch('{{ route('customers.store.simple') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify(this.newCustomer)
                    });
                    const data = await response.json();
                    if (!response.ok) {
                        if (response.status === 422) {
                            this.customerErrors = data.errors;
                        } else {
                            this.customerErrorMessage = data.message || 'Error.';
                        }
                        return;
                    }
                    this.customers.push(data.user);
                    this.selectedUserId = String(data.user.id);
                    this.showModal = false;
                    this.resetNewCustomerForm();
                } catch (error) {
                    this.customerErrorMessage = 'Connection error.';
                } finally {
                    this.isLoading = false;
                }
            },

            resetOrder() {
                this.items = [];
                this.selectedProduct = '';
                this.showItemModal = false;
                this.discount = 0;
                this.design_charge = 0;
                this.received = 0;
                this.hoveredPreview = null;
            },

            addItem() {
                if (!this.selectedUserId) {
                    alert("Select a customer first.");
                    return;
                }
                const prod = this.products.find(p => p.id == this.selectedProduct);
                if (!prod) return;

                const newItem = {
                    uid: Date.now() + '-' + Math.random(),
                    order_item_id: null,
                    product_id: prod.id,
                    name: prod.name,
                    rate: prod.current_rate ?? 0,
                    quantity: 1,
                    narration: '',
                    designs: (prod?.designs || []).map(d => ({
                        id: d.id,
                        design_title: d.design_title,
                        image_url: d.image_url ?? '/placeholder.jpg'
                    })),
                    selectedDesignIds: [],
                    custom_design_title: '',
                    measurements: (prod.measurements || []).map(m => ({
                        id: m.id,
                        name: m.name,
                        pivot: {
                            value: 0
                        }
                    })),
                    isCollapsed: this.items.length > 0,
                    duplicate: this.items.some(i => i.product_id == prod.id),
                    customDesignFiles: []
                };

                const previousData = this.previousMeasurements[prod.id];
                if (previousData && previousData.length > 0) {
                    const latestItem = previousData[0];
                    if (latestItem.measurements) {
                        const previousValues = new Map(
                            latestItem.measurements.map(m => [m.id, m.pivot.value])
                        );
                        newItem.measurements.forEach(meas => {
                            if (previousValues.has(meas.id)) {
                                meas.pivot.value = previousValues.get(meas.id);
                            }
                        });
                    }
                    this.items.push(newItem);
                } else {
                    // No previous measurements for this product — open picker modal
                    this.items.push(newItem);
                    this.measPickerTargetItemUid = newItem.uid;
                    this.showMeasPickerModal = true;
                    this.fetchAllMeasurements();
                }
                this.selectedProduct = '';
            },

            removeItem(index) {
                this.items.splice(index, 1);
            },

            resetNewProductForm() {
                this.newProduct = {
                    name: '',
                    description: '',
                    rate: '',
                    effective_date: new Date().toISOString().slice(0, 10),
                    measurement_ids: [],
                    images: null
                };
                this.productErrorMessage = '';
                this.productErrors = {};
            },

            async createProduct() {
                this.isLoading = true;
                this.productErrorMessage = '';
                this.productErrors = {};

                if (!navigator.onLine && window.OfflineDB) {
                    const tempId = 'temp-prod-' + Date.now();
                    const productData = {
                        id: tempId,
                        name: this.newProduct.name,
                        description: this.newProduct.description,
                        current_rate: parseFloat(this.newProduct.rate) || 0,
                        measurements: this.measurements.filter(m => this.newProduct.measurement_ids.includes(String(m.id))),
                        designs: []
                    };

                    const productDataForPending = { ...this.newProduct, id: tempId };
                    await OfflineDB.addPendingProduct(productDataForPending);
                    this.products.push(productData);
                    this.selectedProduct = tempId;
                    this.showItemModal = false;
                    this.resetNewProductForm();
                    this.isLoading = false;
                    alert('You are offline. Saved locally.');
                    return;
                }

                const formData = new FormData();
                formData.append('name', this.newProduct.name);
                formData.append('description', this.newProduct.description);
                formData.append('rate', this.newProduct.rate);
                formData.append('effective_date', this.newProduct.effective_date);
                this.newProduct.measurement_ids.forEach(id => formData.append('measurement_ids[]', id));

                if (this.newProduct.images) {
                    for (let i = 0; i < this.newProduct.images.length; i++) {
                        formData.append('images[]', this.newProduct.images[i]);
                    }
                }

                try {
                    const response = await fetch('{{ route('products.store') }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: formData
                    });

                    const data = await response.json();
                    if (!response.ok) {
                        if (response.status === 422) {
                            this.productErrors = data.errors || {};
                            this.productErrorMessage = data.message || 'Validation failed';
                        } else {
                            this.productErrorMessage = data.message || 'Error.';
                        }
                        return;
                    }

                    const newProd = {
                        id: data.id,
                        name: data.name,
                        current_rate: data.rate,
                        designs: data.designs,
                        measurements: data.measurements
                    };

                    this.products.push(newProd);
                    this.selectedProduct = newProd.id;
                    this.showItemModal = false;
                    this.resetNewProductForm();
                } catch (error) {
                    this.productErrorMessage = 'Connection error.';
                } finally {
                    this.isLoading = false;
                }
            },

            handleCustomDesignUpload(itemIndex, event) {
                const newFiles = Array.from(event.target.files);
                newFiles.forEach(file => {
                    if (!this.items[itemIndex].customDesignFiles.some(f => f.name === file.name && f.size === file.size)) {
                        this.items[itemIndex].customDesignFiles.push(file);
                    }
                });
                event.target.value = null;
            },

            removeCustomDesign(itemIndex, fileIndex) {
                this.items[itemIndex].customDesignFiles.splice(fileIndex, 1);
            },

            openCamera(itemIndex) {
                if (this.videoStream) {
                    this.videoStream.getTracks().forEach(track => track.stop());
                }
                this.currentItemIndexForCamera = itemIndex;
                this.showCameraModal = true;
                this.capturedImage = null;

                navigator.mediaDevices.getUserMedia({
                    video: { facingMode: this.cameraFacingMode },
                    audio: false
                })
                .then(stream => {
                    this.videoStream = stream;
                    this.$refs.videoElement.srcObject = stream;
                    return navigator.mediaDevices.enumerateDevices();
                })
                .then(devices => {
                    const videoInputs = devices.filter(device => device.kind === 'videoinput');
                    this.hasMultipleCameras = videoInputs.length > 1;
                })
                .catch(err => {
                    console.error("Camera error:", err);
                    this.closeCamera();
                });
            },

            switchCamera() {
                this.cameraFacingMode = this.cameraFacingMode === 'environment' ? 'user' : 'environment';
                this.openCamera(this.currentItemIndexForCamera);
            },

            captureImage() {
                const video = this.$refs.videoElement;
                const canvas = this.$refs.canvasElement;
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0, video.videoWidth, video.videoHeight);
                this.capturedImage = canvas.toDataURL('image/png');
            },

            attachCapturedImage() {
                if (!this.capturedImage) return;
                fetch(this.capturedImage)
                    .then(res => res.blob())
                    .then(blob => {
                        const fileName = `camera-shot-${Date.now()}.png`;
                        const file = new File([blob], fileName, { type: "image/png" });
                        this.items[this.currentItemIndexForCamera].customDesignFiles.push(file);
                        this.closeCamera();
                    });
            },

            closeCamera() {
                if (this.videoStream) {
                    this.videoStream.getTracks().forEach(track => track.stop());
                }
                this.showCameraModal = false;
                this.capturedImage = null;
                this.videoStream = null;
                this.currentItemIndexForCamera = null;
            },

            get subtotal() {
                return this.items.reduce((sum, item) => (sum + (parseInt(item.quantity) || 1) * (parseFloat(item.rate) || 0)), 0);
            },

            get totalAmount() {
                return Math.max(0, this.subtotal - parseFloat(this.discount || 0) + parseFloat(this.design_charge || 0));
            },

            get balance() {
                return Math.max(0, this.totalAmount - parseFloat(this.received || 0));
            },

            async fetchAllMeasurements() {
                if (!this.selectedUserId) return;
                this.measPickerLoading = true;
                this.measPickerList = [];
                try {
                    const res = await fetch(`{{ url('/orders/measurements') }}/${this.selectedUserId}/all`);
                    if (res.ok) {
                        this.measPickerList = await res.json();
                    }
                } catch (e) {
                    console.error('Failed to load measurements:', e);
                } finally {
                    this.measPickerLoading = false;
                }
            },

            applyPickedMeasurements(record) {
                const item = this.items.find(i => i.uid === this.measPickerTargetItemUid);
                if (item && record.measurements) {
                    const pickedMap = new Map(record.measurements.map(m => [m.id, m.value]));

                    if (item.measurements.length > 0) {
                        // Reassign entire array so Alpine detects the change reactively
                        item.measurements = item.measurements.map(meas => {
                            if (pickedMap.has(meas.id)) {
                                return { ...meas, pivot: { value: pickedMap.get(meas.id) } };
                            }
                            return meas;
                        });
                    } else {
                        // No measurements on this product — inject all from picked record
                        item.measurements = record.measurements.map(m => ({
                            id: m.id,
                            name: m.name,
                            pivot: { value: m.value }
                        }));
                    }
                }
                this.showMeasPickerModal = false;
                this.measPickerTargetItemUid = null;
            },

            async fetchPreviousMeasurements() {
                if (!this.selectedUserId) return;

                if (!navigator.onLine && window.OfflineDB) {
                    const cached = await OfflineDB.getPreviousMeasurements(this.selectedUserId);
                    if (cached) this.previousMeasurements = cached;
                    return;
                }

                try {
                    const res = await fetch(`{{ url('/orders/measurements') }}/${this.selectedUserId}`);
                    if (res.ok) {
                        const data = await res.json();
                        this.previousMeasurements = data;
                        if (window.OfflineDB) {
                            await OfflineDB.savePreviousMeasurements(this.selectedUserId, data);
                        }
                    }
                } catch (e) {
                    if (window.OfflineDB) {
                        const cached = await OfflineDB.getPreviousMeasurements(this.selectedUserId);
                        if (cached) this.previousMeasurements = cached;
                    }
                }
            },

            getOfflineOrderData(formData) {
                const orderData = {};
                formData.forEach((value, key) => {
                    if (key.includes('[]')) {
                        if (!orderData[key]) orderData[key] = [];
                        if (!(value instanceof File)) orderData[key].push(value);
                    } else {
                        if (!(value instanceof File)) orderData[key] = value;
                    }
                });
                return orderData;
            },

            async submitForm() {
                this.isLoading = true;
                const formData = new FormData(this.$refs.orderForm);

                this.items.forEach((item, itemIndex) => {
                    if (item.customDesignFiles.length > 0) {
                        item.customDesignFiles.forEach(file => {
                            formData.append(`items[${itemIndex}][custom_design_images][]`, file);
                        });
                    }
                });

                if (!navigator.onLine && window.OfflineDB) {
                    const orderData = this.getOfflineOrderData(formData);
                    await OfflineDB.addPendingOrder(orderData);
                    alert('Offline. Saved locally.');
                    window.location.href = '{{ route('orders.index') }}';
                    return;
                }

                try {
                    const response = await fetch(this.$refs.orderForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: formData
                    });

                    if (response.ok) {
                        window.location.href = response.url;
                    } else {
                        const errorData = await response.json();
                        alert('Failed: ' + (errorData.message || 'Check inputs.'));
                    }
                } catch (error) {
                    if (window.OfflineDB) {
                        const orderData = this.getOfflineOrderData(formData);
                        await OfflineDB.addPendingOrder(orderData);
                        alert('Network error. Saved locally.');
                        window.location.href = '{{ route('orders.index') }}';
                    } else {
                        alert('Network error.');
                    }
                } finally {
                    this.isLoading = false;
                }
            }
        };
    };

    document.addEventListener('alpine:init', () => {
        Alpine.data('orderForm', window.orderForm);
    });
</script>
