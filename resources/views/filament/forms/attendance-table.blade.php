@php
    $colors = [
        'present' => 'success',
        'sick' => 'warning',
        'permitted' => 'info',
        'unexcused' => 'danger',
    ];
    $path = $getStatePath();
    $rows = $getState() ?? [];
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    @if (count($rows) === 0)
        <p class="text-sm text-gray-500">Pick a class to load its students.</p>
    @else
        <div class="overflow-x-auto bg-white p-3 rounded-2xl border border-gray-300">
            <table class="w-full text-start text-sm">
                <thead>
                    <tr>
                        <th class="px-3 py-2 text-start font-medium">Student</th>
                        <th class="px-3 py-2 text-start font-medium">Status</th>
                        <th class="px-3 py-2 text-start font-medium">Note</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $i => $row)
                        <tr wire:key="attendance-row-{{ $row['student_id'] }}" class="border-t border-gray-200 dark:border-white/10">
                            <td class="px-3 py-2">{{ $row['name'] }}</td>

                            <td class="px-3 py-2">
                                <x-filament::button.group>
                                    @foreach (\App\Models\Attendance::STATUSES as $value => $label)
                                        @php $active = ($row['status'] ?? 'present') === $value; @endphp

                                        <x-filament::button
                                            size="xs"
                                            :color="$active ? $colors[$value] : 'gray'"
                                            :outlined="! $active"
                                            wire:click="$set('{{ $path }}.{{ $i }}.status', '{{ $value }}')"
                                        >
                                            {{ $label }}
                                        </x-filament::button>
                                    @endforeach
                                </x-filament::button.group>
                            </td>

                            <td class="px-3 py-2">
                                <x-filament::input.wrapper>
                                    <x-filament::input type="text" wire:model.blur="{{ $path }}.{{ $i }}.note" />
                                </x-filament::input.wrapper>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-dynamic-component>