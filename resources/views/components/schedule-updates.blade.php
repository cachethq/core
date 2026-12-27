@props(['schedule'])

<div class="divide-y divide-zinc-900/5 dark:divide-white/10">
    @foreach ($schedule->updates as $update)
        <div data-component="schedule-update" data-update-id="{{ $update->getKey() }}" class="py-3 last:pb-0">
            <x-cachet::update-timestamp :timestamp="$update->created_at"
                :previous="$schedule->updates->get($loop->index + 1)?->created_at ?? $schedule->published_at"
                :elapsed-label="$loop->last ? 'cachet::schedule.duration_after_publication' : 'cachet::cachet.duration_later'" />
            <div data-slot="message" class="prose prose-sm prose-zinc mt-1 max-w-none wrap-anywhere dark:prose-invert prose-a:text-accent-content prose-a:underline prose-p:leading-normal">{!! $update->formattedMessage() !!}</div>
        </div>
    @endforeach
</div>
