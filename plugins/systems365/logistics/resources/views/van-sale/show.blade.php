@extends('logistics::stop-link.layout')

@section('body')
    <header>
        <h1>{{ __('logistics::van-sale.title') }}</h1>
        <p>{{ $trip?->name }}</p>
    </header>
    <main>
        @if ($errors->any())
            <div class="errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form method="POST" action="{{ route('logistics.van-sale.store', ['token' => $token]) }}">
            @csrf
            <div class="card">
                <div class="field">
                    <label for="customer_id">{{ __('logistics::van-sale.customer') }}</label>
                    <select id="customer_id" name="customer_id" required>
                        @foreach ($customers as $id => $name)
                            <option value="{{ $id }}" @selected(old('customer_id') == $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="product_id">{{ __('logistics::van-sale.product') }}</label>
                    <select id="product_id" name="product_id" required>
                        @foreach ($products as $id => $name)
                            <option value="{{ $id }}" @selected(old('product_id') == $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="quantity">{{ __('logistics::van-sale.quantity') }}</label>
                    <input id="quantity" name="quantity" type="number" step="1" min="1" required>
                </div>
                <div class="field">
                    <label for="momo_reference">{{ __('logistics::van-sale.momo') }}</label>
                    <input id="momo_reference" name="momo_reference" maxlength="100">
                </div>
                <input type="hidden" name="client_id" value="{{ old('client_id', (string) str()->uuid()) }}">
                <p class="note" role="status">{{ __('logistics::van-sale.replay-notice') }}</p>
            </div>
            <p style="margin-top:16px">
                <button type="submit">{{ __('logistics::van-sale.submit') }}</button>
            </p>
        </form>
    </main>
@endsection
