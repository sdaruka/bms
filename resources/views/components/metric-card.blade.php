@props(['title', 'value', 'note' => null, 'total' => null, 'wholesale' => null, 'regular' => null, 'icon' => 'fa-chart-bar'])

<div {{ $attributes->class(['card', 'metric-card', 'h-100', 'position-relative']) }}>
    @if ($total)
        <div class="position-absolute top-0 end-0 m-2">
            <span class="badge bg-warning-subtle text-secondary fw-semibold">
                Total: {{ $total }}
            </span>
        </div>
    @endif

    <div class="position-absolute top-0 end-0 m-2 d-flex flex-column align-items-end">

    @if ($wholesale)
        <span class="badge bg-warning-subtle text-secondary fw-semibold mb-1">
            Wholesale: {{ $wholesale }}
        </span>
    @endif

    @if ($regular)
        <span class="badge bg-info-subtle text-secondary fw-semibold">
            Regular: {{ $regular }}
        </span>
    @endif

</div>

    <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-3">
            <span class="metric-card__icon">
                <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
            </span>
            <h6 class="card-title text-muted text-uppercase mb-0">{{ $title }}</h6>
        </div>

        <h3 class="metric-card__value fw-bold mb-1">{{ $value }}</h3>

        @if ($note)
            <p class="metric-card__note text-success small mb-0">
                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>{{ $note }}
            </p>
        @endif
    </div>
</div>
