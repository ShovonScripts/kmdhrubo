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
        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
    >
        @foreach ($presets as $preset)
            @php $pid = $preset['id']; @endphp
            <button
                type="button"
                @click="choose('{{ $pid }}')"
                :aria-pressed="selected === '{{ $pid }}'"
                class="group relative flex flex-col rounded-xl border p-3.5 text-left transition-all duration-200 focus:outline-none"
                :class="selected === '{{ $pid }}'
                    ? 'border-neutral-900 bg-neutral-900/5 ring-2 ring-neutral-900 dark:border-white dark:bg-white/10 dark:ring-white'
                    : 'border-neutral-200 bg-white hover:border-neutral-400 hover:shadow-sm dark:border-neutral-800 dark:bg-neutral-950 dark:hover:border-neutral-600'"
            >
                {{-- Visual Wireframe Preview --}}
                <div class="mb-3 h-28 w-full overflow-hidden rounded-lg border border-neutral-200 bg-neutral-50 p-2.5 dark:border-neutral-800 dark:bg-neutral-900">
                    @if ($pid === 'editorial-glass')
                        <div class="grid h-full grid-cols-12 gap-2">
                            <div class="col-span-7 flex flex-col justify-between rounded-md border border-neutral-300/80 bg-white/90 p-2 dark:border-neutral-700 dark:bg-neutral-950/80">
                                <div class="space-y-1">
                                    <div class="h-2.5 w-3/4 rounded-sm bg-neutral-900 dark:bg-neutral-100"></div>
                                    <div class="h-1.5 w-full rounded-sm bg-neutral-300 dark:bg-neutral-700"></div>
                                    <div class="h-1.5 w-2/3 rounded-sm bg-neutral-300 dark:bg-neutral-700"></div>
                                </div>
                                <div class="flex gap-1.5">
                                    <div class="h-3 w-10 rounded-full bg-neutral-900 dark:bg-white"></div>
                                    <div class="h-3 w-9 rounded-full border border-neutral-300 dark:border-neutral-700"></div>
                                </div>
                            </div>
                            <div class="col-span-5 flex flex-col gap-1.5">
                                <div class="flex-1 rounded-md border border-neutral-300/80 bg-white/90 p-1.5 dark:border-neutral-700 dark:bg-neutral-950/80">
                                    <div class="h-6 w-full rounded-sm bg-neutral-200 dark:bg-neutral-800"></div>
                                    <div class="mt-1.5 h-1.5 w-4/5 rounded-sm bg-neutral-700 dark:bg-neutral-300"></div>
                                </div>
                                <div class="grid grid-cols-2 gap-1.5">
                                    <div class="h-5 rounded-md border border-neutral-300/80 bg-white/90 dark:border-neutral-700 dark:bg-neutral-950/80"></div>
                                    <div class="h-5 rounded-md border border-neutral-300/80 bg-white/90 dark:border-neutral-700 dark:bg-neutral-950/80"></div>
                                </div>
                            </div>
                        </div>
                    @elseif ($pid === 'bento-dossier')
                        <div class="grid h-full grid-cols-12 gap-2">
                            <div class="col-span-7 flex flex-col justify-between rounded-md border border-neutral-300/80 bg-white/90 p-2 dark:border-neutral-700 dark:bg-neutral-950/80">
                                <div class="space-y-1">
                                    <div class="h-2 w-12 rounded-full bg-neutral-200 dark:bg-neutral-800"></div>
                                    <div class="h-2.5 w-4/5 rounded-sm bg-neutral-900 dark:bg-neutral-100"></div>
                                    <div class="h-1.5 w-3/4 rounded-sm bg-neutral-300 dark:bg-neutral-700"></div>
                                </div>
                                <div class="flex gap-1.5">
                                    <div class="h-3 w-10 rounded-full bg-neutral-900 dark:bg-white"></div>
                                    <div class="h-3 w-10 rounded-full border border-neutral-300 dark:border-neutral-700"></div>
                                </div>
                            </div>
                            <div class="col-span-5 grid grid-cols-2 gap-1.5">
                                <div class="rounded-md border border-neutral-300/80 bg-white/90 p-1 dark:border-neutral-700 dark:bg-neutral-950/80">
                                    <div class="mt-2 h-2 w-4 rounded-sm bg-neutral-900 dark:bg-white"></div>
                                </div>
                                <div class="rounded-md border border-neutral-300/80 bg-white/90 p-1 dark:border-neutral-700 dark:bg-neutral-950/80">
                                    <div class="mt-2 h-2 w-4 rounded-sm bg-neutral-900 dark:bg-white"></div>
                                </div>
                                <div class="rounded-md border border-neutral-300/80 bg-white/90 p-1 dark:border-neutral-700 dark:bg-neutral-950/80">
                                    <div class="mt-2 h-2 w-4 rounded-sm bg-neutral-900 dark:bg-white"></div>
                                </div>
                                <div class="rounded-md border border-neutral-300/80 bg-white/90 p-1 dark:border-neutral-700 dark:bg-neutral-950/80">
                                    <div class="mt-2 h-2 w-4 rounded-sm bg-neutral-900 dark:bg-white"></div>
                                </div>
                            </div>
                        </div>
                    @elseif ($pid === 'split-portrait')
                        <div class="grid h-full grid-cols-12 items-center gap-2">
                            <div class="col-span-7 flex flex-col justify-center space-y-1.5 p-1">
                                <div class="h-2.5 w-4/5 rounded-sm bg-neutral-900 dark:bg-neutral-100"></div>
                                <div class="h-1.5 w-full rounded-sm bg-neutral-300 dark:bg-neutral-700"></div>
                                <div class="h-1.5 w-2/3 rounded-sm bg-neutral-300 dark:bg-neutral-700"></div>
                                <div class="flex gap-1.5 pt-1">
                                    <div class="h-3 w-10 rounded-full bg-neutral-900 dark:bg-white"></div>
                                    <div class="h-3 w-9 rounded-full border border-neutral-300 dark:border-neutral-700"></div>
                                </div>
                            </div>
                            <div class="col-span-5 flex h-full items-center justify-center rounded-md border border-neutral-300/80 bg-white/90 p-1.5 dark:border-neutral-700 dark:bg-neutral-950/80">
                                <div class="flex h-full w-full flex-col items-center justify-center rounded-sm bg-neutral-200/80 dark:bg-neutral-800">
                                    <span class="font-serif text-xs font-semibold tracking-tight text-neutral-800 dark:text-neutral-200">KMD</span>
                                    <span class="mt-0.5 text-[7px] uppercase tracking-widest text-neutral-500">Portrait</span>
                                </div>
                            </div>
                        </div>
                    @elseif ($pid === 'kinetic-spotlight')
                        <div class="flex h-full flex-col items-center justify-between rounded-md border border-neutral-300/80 bg-white/90 p-2 dark:border-neutral-700 dark:bg-neutral-950/80">
                            <div class="h-2 w-12 rounded-full border border-neutral-300 dark:border-neutral-700"></div>
                            <div class="flex w-full flex-col items-center space-y-1">
                                <div class="h-3 w-1/2 rounded-sm bg-neutral-900 dark:bg-neutral-100"></div>
                                <div class="h-1.5 w-2/3 rounded-sm bg-neutral-300 dark:bg-neutral-700"></div>
                            </div>
                            <div class="flex gap-1.5">
                                <div class="h-3 w-10 rounded-full bg-neutral-900 dark:bg-white"></div>
                                <div class="h-3 w-10 rounded-full border border-neutral-300 dark:border-neutral-700"></div>
                            </div>
                            <div class="grid w-full grid-cols-4 gap-1 border-t border-neutral-200 pt-1 dark:border-neutral-800">
                                <div class="h-2 rounded-sm bg-neutral-200 dark:bg-neutral-800"></div>
                                <div class="h-2 rounded-sm bg-neutral-200 dark:bg-neutral-800"></div>
                                <div class="h-2 rounded-sm bg-neutral-200 dark:bg-neutral-800"></div>
                                <div class="h-2 rounded-sm bg-neutral-200 dark:bg-neutral-800"></div>
                            </div>
                        </div>
                    @else
                        <div class="flex h-full flex-col justify-between rounded-md border border-neutral-300/80 bg-white/90 p-2 dark:border-neutral-700 dark:bg-neutral-950/80">
                            <div class="flex justify-between border-b border-neutral-200 pb-1 dark:border-neutral-800">
                                <div class="h-1.5 w-14 rounded-sm bg-neutral-400 dark:bg-neutral-600"></div>
                                <div class="h-1.5 w-8 rounded-sm bg-neutral-400 dark:bg-neutral-600"></div>
                            </div>
                            <div class="grid grid-cols-12 items-end gap-2">
                                <div class="col-span-7 space-y-1.5">
                                    <div class="h-2.5 w-4/5 rounded-sm bg-neutral-900 dark:bg-neutral-100"></div>
                                    <div class="h-1.5 w-full rounded-sm bg-neutral-300 dark:bg-neutral-700"></div>
                                    <div class="h-3 w-10 rounded-full bg-neutral-900 dark:bg-white"></div>
                                </div>
                                <div class="col-span-5 space-y-1 border-t border-neutral-200 pt-1 dark:border-neutral-800">
                                    <div class="h-1.5 w-full rounded-sm bg-neutral-300 dark:bg-neutral-700"></div>
                                    <div class="h-1.5 w-full rounded-sm bg-neutral-300 dark:bg-neutral-700"></div>
                                    <div class="h-1.5 w-full rounded-sm bg-neutral-300 dark:bg-neutral-700"></div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Label & Selection Badge --}}
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5">
                        <span class="font-mono text-[11px] text-neutral-500 dark:text-neutral-400">{{ $preset['code'] }}</span>
                        <span class="text-sm font-semibold text-neutral-900 dark:text-white">{{ $preset['name'] }}</span>
                    </div>
                    <span
                        x-show="selected === '{{ $pid }}'"
                        x-cloak
                        class="inline-flex items-center rounded-full bg-neutral-900 px-2 py-0.5 text-[10px] font-medium text-white dark:bg-white dark:text-neutral-950"
                    >
                        Selected
                    </span>
                </div>
                <p class="mt-1 text-xs leading-snug text-neutral-600 dark:text-neutral-400">
                    {{ $preset['desc'] }}
                </p>
            </button>
        @endforeach
    </div>
</x-dynamic-component>
