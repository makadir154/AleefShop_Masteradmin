@extends('payment-views.layouts.master')

@section('content')
    <div class="text-center">
        <h1>Please do not refresh this page...</h1>
    </div>

    <form method="POST"
          action="{{ route('paystack.payment', ['token' => $data->id]) }}"
          accept-charset="UTF-8"
          class="form-horizontal"
          role="form">
        @csrf
        <button class="btn btn-block" id="pay-button" type="submit" hidden>
            Continue to Paystack
        </button>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('pay-button').click();
        });
    </script>
@endsection
