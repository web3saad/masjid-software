<x-legal.page :title="__('legal.contact.title')">
    <p>{{ $brand }} is software for mosques and madrasas, provided by <strong>{{ $operator }}</strong>. We are happy to help with questions about the service, your subscription, payments or your data.</p>

    @include('legal._contact')

    <p>We usually reply within one working day. For payment problems, please include the payment reference or the name of your masjid.</p>
    <p>See also: <a href="{{ route('legal.terms') }}">Terms of Service</a> · <a href="{{ route('legal.privacy') }}">Privacy Policy</a> · <a href="{{ route('legal.refund') }}">Cancellation &amp; Refund Policy</a></p>
</x-legal.page>
