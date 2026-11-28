@php
  $size = $size ?? $width ?? '34';
@endphp

<img src="{{ asset('assets/img/brand-logo-transparent.png') }}"
     alt="{{ config('app.name', 'School SaaS') }} Logo"
     width="{{ $size }}"
     height="{{ $size }}"
     style="width:{{ $size }}px; height:{{ $size }}px; object-fit:contain; display:block;" />
