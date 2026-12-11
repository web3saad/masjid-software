{{-- How to reach the operator; used at the end of both legal pages. --}}
<ul>
    <li><strong>{{ $operator }}</strong> ({{ $brand }})</li>
    @if ($email)
        <li>Email: <a href="mailto:{{ $email }}">{{ $email }}</a></li>
    @endif
    @if ($whatsapp)
        <li>WhatsApp: <a href="https://wa.me/{{ $whatsapp }}">+{{ $whatsapp }}</a></li>
    @endif
    @if ($address)
        <li>Address: {{ $address }}</li>
    @endif
    <li>Website: <a href="{{ route('home') }}">{{ preg_replace('#^https?://#', '', url('/')) }}</a></li>
</ul>
