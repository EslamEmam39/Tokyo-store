<span style="display: inline-flex; align-items: center; gap: 0.65rem; max-width: 100%;">
    <span style="position: relative; display: inline-grid; flex: none; place-items: center; width: 2.5rem; height: 2.5rem; overflow: hidden; border-radius: 0.5rem;">
        @if ($logo)
            <img src="{{ $logo }}" alt="" style="width: 100%; height: 100%; object-fit: contain;">
        @else
            <img src="{{ asset('images/storefront/logo.svg') }}" alt="" style="position: absolute; inset: 0; width: 100%; height: 100%;">
            <img src="{{ asset('images/storefront/logo-mark.svg') }}" alt="" style="position: relative; width: 60%;">
        @endif
    </span>
    <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $name }}</span>
</span>
