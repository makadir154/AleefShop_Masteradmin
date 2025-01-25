@props(['coin' => 0])

<div class="d-flex align-items-center mt-1" 
     data-bs-toggle="tooltip" 
     data-bs-placement="top" 
     title="{{ __('Reward Points') }}"
     style="cursor: help">
    <!-- Coin Icon -->
    😊
    <!-- Coin Amount -->
    <span class="text-danger fw-bold" style="font-size: 0.9rem;margin-left:5px;">
        {{ $coin }}
    </span>
</div>

@push('scripts')
<script>
    // Initialize Bootstrap tooltips
    document.addEventListener('DOMContentLoaded', function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })
    });
</script>
@endpush