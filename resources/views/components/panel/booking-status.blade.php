@props(['status'])
<span class="status booking-{{ $status->value }}"><i></i>{{ $status->label() }}</span>
