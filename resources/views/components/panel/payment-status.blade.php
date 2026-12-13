@props(['status'])
<span class="status payment-{{ $status->value }}"><i></i>{{ $status->label() }}</span>
