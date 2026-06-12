<div class="overflow-hidden rounded-xl border border-surface-border">
    <table class="min-w-full divide-y divide-surface-border">
        <thead class="bg-surface-muted">
            <tr>{{ $head }}</tr>
        </thead>
        <tbody class="divide-y divide-surface-border bg-white">
            {{ $slot }}
        </tbody>
    </table>
</div>
