@if($severity)
    @php $c = ['LOW' => 'text-signal', 'MEDIUM' => 'text-[#d9730d]', 'HIGH' => 'text-alarm'][$severity]; @endphp
    <span class="text-xs font-semibold {{ $c }}">+{{ $hours }}h {{ $severity }}</span>
@else
    <span class="text-xs text-ok">{{ __('On time') }}</span>
@endif
