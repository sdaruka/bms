{{--
    Measurement Picker Modal — shared partial
    Included in create.blade.php and edit.blade.php OUTSIDE the <form> tag.
    Controlled entirely by Alpine.js x-show="showMeasPickerModal".
    No Bootstrap `.modal` class on root — prevents Bootstrap JS auto-init on page load.
--}}
<div
    x-show="showMeasPickerModal"
    tabindex="-1"
    @keydown.escape.window="showMeasPickerModal = false; measPickerTargetItemUid = null;"
    style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.8); z-index: 1070; overflow-y: auto;"
>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" style="margin: 1.75rem auto;">
        <div class="modal-content border-0 shadow-lg" style="background: #141922; color: #e0e6f0;">

            {{-- Header --}}
            <div class="modal-header" style="background: #1a2235; border-bottom: 1px solid rgba(99,102,241,0.3);">
                <div>
                    <h5 class="modal-title mb-0 fw-semibold" style="color: #818cf8;">
                        <i class="fa-solid fa-ruler-combined me-2"></i>Pick Previous Measurements
                    </h5>
                    <p class="small mb-0 mt-1" style="color: #94a3b8;">
                        Click a record to pre-fill measurements, or skip to fill manually.
                    </p>
                </div>
                <button type="button" class="btn-close btn-close-white"
                    @click="showMeasPickerModal = false; measPickerTargetItemUid = null;"></button>
            </div>

            {{-- Body --}}
            <div class="modal-body p-3">

                {{-- Loading --}}
                <template x-if="measPickerLoading">
                    <div class="text-center py-5">
                        <div class="spinner-border" style="color: #818cf8;" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 small" style="color: #94a3b8;">Loading measurement history…</p>
                    </div>
                </template>

                {{-- Empty state --}}
                <template x-if="!measPickerLoading && measPickerList.length === 0">
                    <div class="text-center py-5">
                        <i class="fa-solid fa-ruler fa-2x mb-3" style="color: #334155;"></i>
                        <p class="mb-1" style="color: #94a3b8;">No previous measurements found for this customer.</p>
                        <p class="small" style="color: #64748b;">Click <strong style="color: #e0e6f0;">Skip</strong> below to fill manually.</p>
                    </div>
                </template>

                {{-- Records --}}
                <template x-if="!measPickerLoading && measPickerList.length > 0">
                    <div class="d-flex flex-column gap-2">
                        <template x-for="record in measPickerList" :key="record.order_item_id">
                            <div
                                class="rounded-3 p-3"
                                style="background: #1e2a3a; border: 1px solid rgba(99,102,241,0.2); cursor: pointer; transition: border-color 0.15s, background 0.15s;"
                                @click="applyPickedMeasurements(record)"
                                @mouseenter="$el.style.borderColor='rgba(129,140,248,0.7)'; $el.style.background='#243044';"
                                @mouseleave="$el.style.borderColor='rgba(99,102,241,0.2)'; $el.style.background='#1e2a3a';"
                            >
                                {{-- Row header: product name + date --}}
                                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-1">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-semibold" style="color: #e0e6f0;" x-text="record.product_name"></span>
                                        <template x-if="record.order_number">
                                            <span class="badge small" style="background: rgba(99,102,241,0.15); color: #818cf8; border: 1px solid rgba(99,102,241,0.3);"
                                                x-text="'#' + record.order_number"></span>
                                        </template>
                                    </div>
                                    <span class="badge small" style="background: rgba(99,102,241,0.2); color: #a5b4fc; border: 1px solid rgba(99,102,241,0.35);"
                                        x-text="record.order_date || 'N/A'"></span>
                                </div>

                                {{-- Measurement chips --}}
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    <template x-for="m in record.measurements" :key="m.id">
                                        <span class="badge" style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); color: #cbd5e1; font-size: 0.75rem; padding: 4px 8px;">
                                            <span style="color: #94a3b8;" x-text="m.name + ':'"></span>
                                            <span class="ms-1 fw-bold" style="color: #e2e8f0;" x-text="m.value"></span>
                                        </span>
                                    </template>
                                </div>

                                {{-- Apply hint --}}
                                <div class="text-end">
                                    <span class="small" style="color: #818cf8;">
                                        <i class="fa-solid fa-arrow-right me-1"></i>Apply these measurements
                                    </span>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

            </div>

            {{-- Footer --}}
            <div class="modal-footer" style="background: #1a2235; border-top: 1px solid rgba(99,102,241,0.2);">
                <p class="small mb-0 me-auto" style="color: #64748b;">
                    <i class="fa-solid fa-circle-info me-1"></i>Clicking a record pre-fills the new item's measurements.
                </p>
                <button type="button" class="btn btn-sm"
                    style="background: rgba(255,255,255,0.07); color: #94a3b8; border: 1px solid rgba(255,255,255,0.15);"
                    @click="showMeasPickerModal = false; measPickerTargetItemUid = null;">
                    <i class="fa-solid fa-pen-to-square me-1"></i>Skip / Fill Manually
                </button>
            </div>

        </div>
    </div>
</div>
{{-- /Measurement Picker Modal --}}
