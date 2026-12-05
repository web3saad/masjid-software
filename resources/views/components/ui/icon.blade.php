@props(['name'])
{{ svg('lucide-'.$name, $attributes->get('class', 'size-4'), $attributes->except('class')->merge(['aria-hidden' => 'true'])->getAttributes()) }}
