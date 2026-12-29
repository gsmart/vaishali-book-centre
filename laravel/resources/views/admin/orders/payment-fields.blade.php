<div>
    <x-input-label for="method" value="Paid by" />
    <select id="method" name="method" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"><option value="">Choose</option>@foreach (App\Enums\PaymentMethod::choices() as $method)<option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>@endforeach</select>
</div>
<div><x-input-label for="reference" value="Reference (optional)" /><x-text-input id="reference" name="reference" class="mt-1 block w-full" :value="old('reference')" maxlength="120" /></div>
<div><x-input-label for="paid_on" value="Paid on" /><x-text-input id="paid_on" name="paid_on" type="date" class="mt-1 block w-full" :value="old('paid_on', now(config('vbc.timezone'))->toDateString())" :max="now(config('vbc.timezone'))->toDateString()" /></div>
