@php
    $statePath = $getStatePath();
    $presets = [
        [
            'id' => 'editorial-glass',
            'code' => '01',
            'name' => 'Editorial Glass',
            'desc' => 'Asymmetric hero card + Latest Dispatch preview & live counters',
        ],
        [
            'id' => 'bento-dossier',
            'code' => '02',
            'name' => 'Bento Dossier',
            'desc' => 'Multi-tile bento grid with 4 live metrics & disciplines card',
        ],
        [
            'id' => 'split-portrait',
            'code' => '03',
            'name' => 'Split Portrait',
            'desc' => 'Editorial typography paired with 3D-tilt monochrome frame',
        ],
        [
            'id' => 'kinetic-spotlight',
            'code' => '04',
            'name' => 'Kinetic Spotlight',
            'desc' => 'Centered display stage with live role pill & index bar',
        ],
        [
            'id' => 'minimal-archive',
            'code' => '05',
            'name' => 'Minimal Archive',
            'desc' => 'Swiss editorial ledger with issue rule & numbered 01–04 index',
        ],
        [
            'id' => 'cover-slider',
            'code' => '06',
            'name' => 'Cover Slider',
            'desc' => 'Full-bleed 16:9 cover carousel with custom graphic text overlays',
        ],
    ];
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            selected: $wire.entangle('{{ $statePath }}').live,
            choose(id) {
                this.selected = id;
            }
        }"
        class="kmd-hp-grid"
    >
        @foreach ($presets as $preset)
            @php $pid = $preset['id']; @endphp
            <button
                type="button"
                @click="choose('{{ $pid }}')"
                :aria-pressed="selected === '{{ $pid }}'"
                class="kmd-hp-card"
                :class="{ 'is-selected': selected === '{{ $pid }}' }"
            >
                <div class="kmd-hp-stage" aria-hidden="true">
                    @if ($pid === 'editorial-glass')
                        <div class="kmd-hp-row-12">
                            <div class="kmd-hp-col-7 kmd-hp-tile kmd-hp-between">
                                <div class="kmd-hp-stack">
                                    <span class="kmd-hp-bar is-ink is-w75"></span>
                                    <span class="kmd-hp-bar is-w100"></span>
                                    <span class="kmd-hp-bar is-w66"></span>
                                </div>
                                <div class="kmd-hp-pills">
                                    <span class="kmd-hp-pill is-ink"></span>
                                    <span class="kmd-hp-pill"></span>
                                </div>
                            </div>
                            <div class="kmd-hp-col-5 kmd-hp-col-stack">
                                <div class="kmd-hp-tile kmd-hp-grow">
                                    <span class="kmd-hp-thumb"></span>
                                    <span class="kmd-hp-bar is-mid is-w80" style="margin-top:5px;"></span>
                                </div>
                                <div class="kmd-hp-row-2">
                                    <span class="kmd-hp-tile is-mini"></span>
                                    <span class="kmd-hp-tile is-mini"></span>
                                </div>
                            </div>
                        </div>
                    @elseif ($pid === 'bento-dossier')
                        <div class="kmd-hp-row-12">
                            <div class="kmd-hp-col-7 kmd-hp-tile kmd-hp-between">
                                <div class="kmd-hp-stack">
                                    <span class="kmd-hp-tag"></span>
                                    <span class="kmd-hp-bar is-ink is-w80"></span>
                                    <span class="kmd-hp-bar is-w75"></span>
                                </div>
                                <div class="kmd-hp-pills">
                                    <span class="kmd-hp-pill is-ink"></span>
                                    <span class="kmd-hp-pill"></span>
                                </div>
                            </div>
                            <div class="kmd-hp-col-5 kmd-hp-bento-2x2">
                                <div class="kmd-hp-tile kmd-hp-metric"><span class="kmd-hp-dot"></span></div>
                                <div class="kmd-hp-tile kmd-hp-metric"><span class="kmd-hp-dot"></span></div>
                                <div class="kmd-hp-tile kmd-hp-metric"><span class="kmd-hp-dot"></span></div>
                                <div class="kmd-hp-tile kmd-hp-metric"><span class="kmd-hp-dot"></span></div>
                            </div>
                        </div>
                    @elseif ($pid === 'split-portrait')
                        <div class="kmd-hp-row-12">
                            <div class="kmd-hp-col-7 kmd-hp-center-col">
                                <span class="kmd-hp-bar is-ink is-w80"></span>
                                <span class="kmd-hp-bar is-w100"></span>
                                <span class="kmd-hp-bar is-w66"></span>
                                <div class="kmd-hp-pills" style="margin-top:4px;">
                                    <span class="kmd-hp-pill is-ink"></span>
                                    <span class="kmd-hp-pill"></span>
                                </div>
                            </div>
                            <div class="kmd-hp-col-5 kmd-hp-tile kmd-hp-frame-wrap">
                                <div class="kmd-hp-portrait">
                                    <span class="kmd-hp-monogram">KMD</span>
                                    <span class="kmd-hp-portrait-sub">PORTRAIT</span>
                                </div>
                            </div>
                        </div>
                    @elseif ($pid === 'kinetic-spotlight')
                        <div class="kmd-hp-tile kmd-hp-spotlight">
                            <span class="kmd-hp-tag" style="width:46px;"></span>
                            <div class="kmd-hp-stack" style="align-items:center;width:100%;">
                                <span class="kmd-hp-bar is-ink is-w55" style="height:10px;"></span>
                                <span class="kmd-hp-bar is-w66"></span>
                            </div>
                            <div class="kmd-hp-pills">
                                <span class="kmd-hp-pill is-ink"></span>
                                <span class="kmd-hp-pill"></span>
                            </div>
                            <div class="kmd-hp-index-4">
                                <span></span><span></span><span></span><span></span>
                            </div>
                        </div>
                    @elseif ($pid === 'minimal-archive')
                        <div class="kmd-hp-tile kmd-hp-between" style="height:100%;">
                            <div class="kmd-hp-rule">
                                <span class="kmd-hp-bar is-mid" style="width:48px;"></span>
                                <span class="kmd-hp-bar is-mid" style="width:26px;"></span>
                            </div>
                            <div class="kmd-hp-row-12" style="height:auto;align-items:flex-end;">
                                <div class="kmd-hp-col-7 kmd-hp-stack">
                                    <span class="kmd-hp-bar is-ink is-w80"></span>
                                    <span class="kmd-hp-bar is-w100"></span>
                                    <span class="kmd-hp-pill is-ink" style="margin-top:3px;"></span>
                                </div>
                                <div class="kmd-hp-col-5 kmd-hp-ledger">
                                    <span class="kmd-hp-bar is-w100"></span>
                                    <span class="kmd-hp-bar is-w100"></span>
                                    <span class="kmd-hp-bar is-w100"></span>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="kmd-hp-tile kmd-hp-between" style="height:100%;position:relative;overflow:hidden;padding:10px;background:linear-gradient(135deg,rgba(255,255,255,0.09),rgba(255,255,255,0.02));">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span class="kmd-hp-tag" style="width:42px;"></span>
                                <span style="font-size:8px;letter-spacing:0.14em;opacity:0.55;font-family:monospace;">16:9</span>
                            </div>
                            <div class="kmd-hp-stack" style="margin-top:auto;">
                                <span class="kmd-hp-bar is-ink is-w75" style="height:8px;"></span>
                                <span class="kmd-hp-bar is-w55"></span>
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:6px;">
                                    <span class="kmd-hp-pill is-ink"></span>
                                    <div style="display:flex;gap:3px;align-items:center;">
                                        <span style="width:12px;height:3px;border-radius:99px;background:currentColor;opacity:0.9;"></span>
                                        <span style="width:4px;height:3px;border-radius:99px;background:currentColor;opacity:0.35;"></span>
                                        <span style="width:4px;height:3px;border-radius:99px;background:currentColor;opacity:0.35;"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="kmd-hp-head">
                    <div class="kmd-hp-title-wrap">
                        <span class="kmd-hp-code">{{ $preset['code'] }}</span>
                        <span class="kmd-hp-name">{{ $preset['name'] }}</span>
                    </div>
                    <span x-show="selected === '{{ $pid }}'" x-cloak class="kmd-hp-badge">
                        Selected
                    </span>
                </div>
                <p class="kmd-hp-desc">{{ $preset['desc'] }}</p>
            </button>
        @endforeach
    </div>
</x-dynamic-component>
