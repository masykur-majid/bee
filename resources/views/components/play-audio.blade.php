@php
    $record = $getRecord();
    $audioPath = $record->submissions->first()?->recording_path;
    $audioUrl = $audioPath ? '/storage/' . ltrim((string) $audioPath, '/') : null;
@endphp

<div class="w-full py-1">
    @if ($audioUrl)
        <audio
            controls
            preload="metadata"
            class="h-10 w-full max-w-md rounded-lg"
        >
            <source src="{{ $audioUrl }}" type="audio/mpeg">
            <source src="{{ $audioUrl }}" type="audio/webm">
            <source src="{{ $audioUrl }}" type="audio/wav">
            Browser Anda tidak mendukung pemutar audio.
        </audio>
    @else
        <span class="text-sm italic text-gray-400 dark:text-gray-500">
            No Audio Answer
        </span>
    @endif
</div>