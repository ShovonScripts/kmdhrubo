@php
    /** @var \Spatie\Activitylog\Models\Activity $record */
    $props = $record->properties?->toArray() ?? [];
    $attributes = is_array($props['attributes'] ?? null) ? $props['attributes'] : [];
    $old = is_array($props['old'] ?? null) ? $props['old'] : [];
    $extra = collect($props)->except(['attributes', 'old'])->all();

    $sensitiveKeys = ['password', 'remember_token', 'bot_token', 'token', 'secret', 'api_key', 'two_factor_secret'];
    $formatVal = function (string $key, mixed $value) use ($sensitiveKeys): string {
        if (in_array(strtolower($key), $sensitiveKeys, true)) {
            return '••••••••';
        }
        if ($value === null) {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        }

        return (string) $value;
    };

    $changedKeys = array_values(array_unique(array_merge(array_keys($old), array_keys($attributes))));
@endphp

<div class="kmd-tg-wrap" style="gap:1rem;">
    <div class="kmd-tg-stats" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:0.65rem;">
        <div class="kmd-tg-stat" style="padding:0.75rem 0.9rem;">
            <span class="kmd-tg-stat-label">Log / Module</span>
            <span class="kmd-tg-stat-val">{{ ucwords(str_replace(['_', '-'], ' ', (string) ($record->log_name ?: 'default'))) }}</span>
        </div>
        <div class="kmd-tg-stat" style="padding:0.75rem 0.9rem;">
            <span class="kmd-tg-stat-label">Event</span>
            <span class="kmd-tg-stat-val">{{ ucfirst((string) ($record->event ?: 'recorded')) }}</span>
        </div>
        <div class="kmd-tg-stat" style="padding:0.75rem 0.9rem;">
            <span class="kmd-tg-stat-label">Actor</span>
            <span class="kmd-tg-stat-val">{{ $record->causer?->name ?? 'System' }}</span>
            @if ($record->causer?->email ?? null)
                <span class="kmd-tg-chat-meta kmd-tg-mono">{{ $record->causer->email }}</span>
            @endif
        </div>
        <div class="kmd-tg-stat" style="padding:0.75rem 0.9rem;">
            <span class="kmd-tg-stat-label">Target</span>
            <span class="kmd-tg-stat-val kmd-tg-mono">
                {{ $record->subject_type ? ucwords(str_replace('_', ' ', class_basename($record->subject_type))).' #'.$record->subject_id : 'System' }}
            </span>
        </div>
    </div>

    <div class="kmd-tg-panel" style="padding:1rem 1.15rem;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;">
            <div>
                <p class="kmd-tg-panel-title" style="font-size:0.86rem;">{{ $record->description }}</p>
                <p class="kmd-tg-chat-meta kmd-tg-mono" style="margin-top:0.2rem;">
                    Recorded {{ $record->created_at?->format('Y-m-d H:i:s') }} ({{ $record->created_at?->diffForHumans() }})
                </p>
            </div>
            <span class="kmd-tg-badge kmd-tg-mono">#{{ $record->id }}</span>
        </div>
    </div>

    @if (count($changedKeys) > 0)
        <div class="kmd-tg-panel" style="padding:1rem 1.15rem;">
            <p class="kmd-tg-panel-title" style="font-size:0.84rem;margin-bottom:0.65rem;">Attribute Changes</p>
            <div class="kmd-tg-table-wrap">
                <table class="kmd-tg-table">
                    <thead>
                        <tr>
                            <th>Field</th>
                            @if (count($old) > 0)
                                <th>Before</th>
                            @endif
                            <th>After</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($changedKeys as $key)
                            <tr>
                                <td class="kmd-tg-mono" style="font-weight:600;">{{ $key }}</td>
                                @if (count($old) > 0)
                                    <td class="kmd-tg-mono kmd-tg-muted kmd-tg-result">{{ array_key_exists($key, $old) ? $formatVal($key, $old[$key]) : '—' }}</td>
                                @endif
                                <td class="kmd-tg-mono kmd-tg-result">{{ array_key_exists($key, $attributes) ? $formatVal($key, $attributes[$key]) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if (count($extra) > 0)
        <div class="kmd-tg-panel" style="padding:1rem 1.15rem;">
            <p class="kmd-tg-panel-title" style="font-size:0.84rem;margin-bottom:0.65rem;">Metadata</p>
            <div class="kmd-tg-table-wrap">
                <table class="kmd-tg-table">
                    <tbody>
                        @foreach ($extra as $key => $val)
                            <tr>
                                <td class="kmd-tg-mono" style="width:180px;font-weight:600;opacity:0.75;">{{ $key }}</td>
                                <td class="kmd-tg-mono kmd-tg-result">{{ $formatVal((string) $key, $val) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if (count($changedKeys) === 0 && count($extra) === 0)
        <p class="kmd-tg-empty" style="padding:0.5rem 0;">No additional attribute changes or metadata were stored for this entry.</p>
    @endif
</div>
