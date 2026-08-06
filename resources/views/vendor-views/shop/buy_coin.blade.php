<div class="container mt-4">
    <div class="row d-flex">
        <h1 class="text-center">Purchase Coin</h1>
    </div>
    <div class="row">
        <div class="col-12">
            <h3>Select Payment Method</h3>
            <div class="list-group">
                @if (!empty($paymentMethods))
                    @foreach ($paymentMethods as $item)
                        <div class="list-group-item d-flex align-items-center justify-content-between"
                            onclick="selectPaymentMethod('{{ $item['gateway'] }}')" data-gateway="{{ $item['gateway'] }}">
                            <div class="d-flex align-items-center">
                                @if (!empty($item['gateway_image_full_url']))
                                    <img src="{{ $item['gateway_image_full_url'] }}" alt="{{ $item['gateway_title'] }}"
                                        class="rounded-circle me-3"
                                        style="width: 50px; height: 50px; object-fit: cover;" />
                                @endif
                                <span class="gateway-title">{{ $item['gateway_title'] }}</span>
                            </div>
                            <div class="selected-indicator" style="display: none;">
                                <i class="fas fa-check-circle text-primary"></i>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <h3>Buy Points</h3>
            <form>
                <div class="mb-3">
                    <label for="pointsInput" class="form-label">Enter Points</label>
                    <input type="number" min="100", max="9999999999" id="pointsInput" class="form-control"
                        placeholder="Enter points to purchase" />
                </div>
                <button type="button" id="purchaseButton" class="btn btn-primary">
                    Buy Points
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    // Conversion rate sent from the server
    const conversionRate = {{ $pointExchangeRate ?? 1 }}; // Ensure conversion rate is passed from the controller
    let selectedPaymentMethod = '';
    let currencyCode = "{{ $currencySymbol }}";

    function updateButtonText() {
        const pointsInput = document.getElementById('pointsInput').value;
        const pointsValue = parseInt(pointsInput, 10);

        const button = document.getElementById('purchaseButton');
        if (!isNaN(pointsValue) && pointsValue >= 100) { // Ensure minimum 100 points
            const amount = (pointsValue / conversionRate).toFixed(2);
            button.innerText = `Buy ${pointsValue} Points for ${currencyCode} ${amount}`;
            button.disabled = false;
        } else {
            button.innerText = 'Buy Points';
            button.disabled = true;
        }
    }

    document.getElementById('pointsInput').addEventListener('input', updateButtonText);
    document.getElementById('purchaseButton').addEventListener('click', function() {
        const pointsInput = document.getElementById('pointsInput').value;
        const pointsValue = parseInt(pointsInput, 10);

        if (!selectedPaymentMethod) {
            alert('Please select a payment method.');
            return;
        }

        if (isNaN(pointsValue) || pointsValue <= 0) {
            alert('Please enter a valid number of points. Minimum is 100');
            return;
        }

        const requestData = {
            points: pointsValue,
            payment_method: selectedPaymentMethod,
        };

        // Make the AJAX POST request
        fetch('{{ route('vendor.shop.purchase.point') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}' // Include CSRF token if required
                },
                body: JSON.stringify(requestData),
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Failed to get redirect link.');
                }
                return response.json();
            })
            .then(data => {
                if (data.redirect_link) {
                    // Redirect to the payment gateway
                    window.location.href = data.redirect_link	;
                } else {
                    alert('Payment gateway link not found. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while processing the payment. Please try again.');
            });
    });

    function selectPaymentMethod(gateway) {
        // Deselect all items
        document.querySelectorAll('.list-group-item').forEach(item => {
            item.classList.remove('selected');
            item.querySelector('.selected-indicator').style.display = 'none';
        });

        // Select the clicked item
        const selectedItem = document.querySelector(`[data-gateway="${gateway}"]`);
        selectedItem.classList.add('selected');
        selectedItem.querySelector('.selected-indicator').style.display = 'block';

        // Store the selected payment method
        selectedPaymentMethod = gateway;
        console.log('Selected Payment Method:', selectedPaymentMethod);
    }
</script>

<style>
    .list-group-item {
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 10px 15px;
        margin-bottom: 10px;
        background-color: #fff;
        transition: background-color 0.3s ease, box-shadow 0.3s ease;
        width: 100%;
    }

    .list-group-item:hover {
        background-color: #f8f9fa;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .list-group-item.selected {
        background-color: #0d6efd;
        color: #fff;
        font-weight: bold;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .list-group-item .gateway-title {
        font-size: 1rem;
    }

    .selected-indicator {
        font-size: 1.5rem;
    }
</style>
