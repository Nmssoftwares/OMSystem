@php
   $moduleCode = strtoupper(trim((string) $module->short_name));
   $fallbackHues = [18, 58, 104, 136, 160, 181, 202, 222, 244, 268, 300, 338];
   $fallbackHue = $fallbackHues[((max(1, (int) $module->id) - 1) % count($fallbackHues))];
   $moduleIcons = [
      'UM' => 'bi bi-people-fill',
      'PS' => 'bi bi-buildings-fill',
      'AT' => 'bi bi-calendar-check-fill',
      'PC' => 'bi bi-wallet2',
      'BA' => 'bi bi-bank',
      'PR' => 'bi bi-cash-stack',
   ];
   $isKnownModule = array_key_exists($moduleCode, $moduleIcons);
   $moduleIcon = $module->icon ?: ($moduleIcons[$moduleCode] ?? 'bi bi-box');
@endphp
<a href="{{ url($module->dashboard_url) }}"
   class="erp-module-tile"
   data-module-code="{{ $moduleCode }}"
   @unless ($isKnownModule) style="--module-hue: {{ $fallbackHue }};" @endunless
   data-bs-toggle="tooltip"
   data-bs-placement="top"
   data-bs-title="{{ $module->description ?: 'Access and manage ' . $module->name }}">
   <div class="erp-icon-wrapper"><i class="{{ $moduleIcon }}" aria-hidden="true"></i></div>
   <div class="erp-tile-text">
      <span class="erp-tile-label">{{ $module->name }}</span>
      <span class="erp-tile-code font-monospace">{{ $module->short_name }}</span>
   </div>
</a>
