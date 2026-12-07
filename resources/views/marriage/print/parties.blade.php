{{-- Groom and bride side by side, used by the application and the record. --}}
<table class="doc-table mb-6 text-sm">
    <tr>
        <th class="w-1/4"></th>
        <th class="w-[37.5%]">{{ __('marriages.groom') }}</th>
        <th class="w-[37.5%]">{{ __('marriages.bride') }}</th>
    </tr>
    @foreach (['full_name', 'full_name_local', 'date_of_birth', 'father_name', 'mother_name', 'address', 'mahallu_name', 'occupation', 'previous_marital_status', 'guardian_name'] as $field)
        <tr>
            <th>{{ $field === 'full_name_local' ? __('residents.fields.full_name_local') : __('marriages.fields.'.$field) }}</th>
            @foreach ([$m->groom, $m->bride] as $party)
                <td>
                    @php($value = $party?->{$field})
                    @if ($value instanceof \Carbon\CarbonInterface)
                        {{ $value->translatedFormat('d M Y') }}
                    @elseif ($value instanceof \BackedEnum)
                        {{ $value->label() }}
                    @elseif ($field === 'guardian_name' && $value)
                        {{ $value }}@if ($party->guardian_relation) ({{ $party->guardian_relation }})@endif
                    @else
                        {{ $value ?: '—' }}
                    @endif
                </td>
            @endforeach
        </tr>
    @endforeach
</table>
