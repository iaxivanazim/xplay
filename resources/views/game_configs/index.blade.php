<x-app-layout>
    <div class="content-wrapper p-4">

        {{-- Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <h5 class="text-warning mb-0">
                    <i class="bi bi-gear-wide-connected me-2"></i>Game Configurations
                </h5>
                <span class="badge rounded-pill bg-dark border border-secondary text-secondary">
                    Total: {{ $configs->total() }}
                </span>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                {{-- Search & Game Type Filter --}}
                <form method="GET" action="{{ route('game_configs.index') }}" class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 220px;">
                        <span class="input-group-text bg-black border-secondary text-secondary">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="search" class="form-control bg-black text-white border-secondary"
                            placeholder="Search config..." value="{{ request('search') }}">
                        @if(request('search'))
                            <a href="{{ route('game_configs.index') }}" class="btn btn-outline-secondary border-secondary">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>

                    <select name="game_type_id" class="form-select form-select-sm bg-black text-white border-secondary"
                        onchange="this.form.submit()" style="width: 160px;">
                        <option value="">All Game Types</option>
                        @foreach($gameTypes as $gt)
                            <option value="{{ $gt->id }}" {{ request('game_type_id') == $gt->id ? 'selected' : '' }}>
                                {{ $gt->name }}
                            </option>
                        @endforeach
                    </select>
                </form>

                @if(auth()->user()?->hasPermission('create-game_configs'))
                <a href="{{ route('game_configs.create') }}" class="btn btn-warning btn-sm fw-bold">
                    <i class="bi bi-plus-lg me-1"></i>New Game Config
                </a>
                @endif
            </div>
        </div>

        {{-- Alerts --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 mb-4"
                style="background:#0f2e1a; color:#6fcf97;">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 mb-4"
                style="background:#2e1010; color:#eb5757;">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- Configs List --}}
        <div class="row g-4">
            @forelse($configs as $cfg)
                @php
                    $badgeColor = match ($cfg->gameType?->code ?? '') {
                        'BAC'        => '#c9a227',
                        'ROL', 'ROU' => '#e63946',
                        'AB'         => '#00a86b',
                        default      => '#ffc107',
                    };
                    $activeRulesCount = $cfg->payoutRules->where('is_active', 1)->count();
                    $totalRulesCount  = $cfg->payoutRules->count();
                @endphp
                <div class="col-12">
                    <div class="card border-0 overflow-hidden"
                        style="background:#111; box-shadow: 0 0 25px rgba(255,215,0,0.05); border-left: 4px solid {{ $badgeColor }} !important;">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                                
                                {{-- Left info --}}
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="text-warning fw-bold">{{ $cfg->id }}</span>
                                        <span class="fs-5 fw-bold text-white">{{ $cfg->name }}</span>
                                        <span class="badge rounded-pill px-2 py-1"
                                            style="background:{{ $badgeColor }}22; color:{{ $badgeColor }}; border:1px solid {{ $badgeColor }}; font-size:11px;">
                                            {{ $cfg->gameType?->name ?? 'Unknown' }}
                                        </span>
                                        @if($cfg->is_default)
                                            <span class="badge bg-warning text-dark fw-bold" style="font-size:10px;">
                                                <i class="bi bi-star-fill me-1"></i>DEFAULT
                                            </span>
                                        @endif
                                        @if($cfg->is_active)
                                            <span class="badge rounded-pill"
                                                style="background:#0f2e1a; color:#6fcf97; border:1px solid #6fcf97; font-size:10px;">
                                                ● ACTIVE
                                            </span>
                                        @else
                                            <span class="badge rounded-pill"
                                                style="background:#2e1010; color:#eb5757; border:1px solid #eb5757; font-size:10px;">
                                                ● INACTIVE
                                            </span>
                                        @endif
                                    </div>

                                    <div class="d-flex flex-wrap gap-4 text-secondary small mt-3">
                                        <div>
                                            <span class="text-white-50"><i class="bi bi-arrows-expand me-1"></i>Bet Range:</span>
                                            <span class="text-warning fw-bold">{{ $cfg->min_bet }}</span>
                                            <span class="text-secondary">to</span>
                                            <span class="text-warning fw-bold">{{ $cfg->max_bet }}</span>
                                        </div>
                                        @if($cfg->max_board_bet !== null)
                                            <div>
                                                <span class="text-white-50">Max Board Bet:</span>
                                                <span class="text-warning fw-bold">{{ $cfg->max_board_bet }}</span>
                                            </div>
                                        @endif
                                        @if($cfg->roulette_type && in_array($cfg->gameType?->code, ['ROL', 'ROU']))
                                            <div>
                                                <span class="text-white-50">Wheel:</span>
                                                <span class="text-info text-capitalize">{{ $cfg->roulette_type }} (Single Zero)</span>
                                            </div>
                                        @endif
                                        @if($cfg->gameType?->code === 'BAC')
                                            <div>
                                                <span class="text-white-50">Commission Mode:</span>
                                                <span class="text-info">{{ $cfg->baccarat_6_commission ? 'No Commission (Super 6 / Banker 6 pays 50%)' : 'Standard Commission (5% on Banker)' }}</span>
                                            </div>
                                        @endif
                                        @if($cfg->gameType?->code === 'AB' && $cfg->andar_bahar_game_count !== null)
                                            <div>
                                                <span class="text-white-50">Andar Bahar Game Count:</span>
                                                <span class="text-info fw-semibold">{{ $cfg->andar_bahar_game_count }}</span>
                                            </div>
                                        @endif
                                        @if($cfg->device_ip)
                                            <div>
                                                <span class="text-white-50"><i class="bi bi-hdd-network me-1"></i>Table IP:</span>
                                                <span class="text-info fw-semibold">{{ $cfg->device_ip }}</span>
                                            </div>
                                        @endif
                                        <div>
                                            <span class="text-white-50"><i class="bi bi-coin me-1"></i>Chip Preset:</span>
                                            @if($cfg->chipPreset)
                                                <span class="text-warning fw-semibold">{{ $cfg->chipPreset->preset_name }}</span>
                                            @else
                                                <span class="text-secondary">None</span>
                                            @endif
                                        </div>
                                        <div>
                                            <span class="text-white-50"><i class="bi bi-tablet me-1"></i>Assigned Tabs:</span>
                                            <span class="badge bg-dark border border-secondary text-white">{{ $cfg->tabs_count ?? $cfg->tabs->count() }}</span>
                                        </div>
                                        <div>
                                            <span class="text-white-50"><i class="bi bi-calculator me-1"></i>Payout Rules:</span>
                                            <span class="badge bg-dark border border-warning text-warning">{{ $activeRulesCount }}/{{ $totalRulesCount }} Active</span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Right Actions --}}
                                <div class="d-flex align-items-center gap-2">
                                    @if(auth()->user()?->hasPermission('edit-game_configs'))
                                        @if(!$cfg->is_default)
                                            <form method="POST" action="{{ route('game_configs.set_default', $cfg->id) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Set as default config for this game type">
                                                    <i class="bi bi-star me-1"></i>Set Default
                                                </button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('game_configs.toggle_active', $cfg->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $cfg->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                                <i class="bi {{ $cfg->is_active ? 'bi-pause-circle' : 'bi-play-circle' }} me-1"></i>
                                                {{ $cfg->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>

                                        <a href="{{ route('game_configs.edit', $cfg->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil-square me-1"></i>Edit
                                        </a>
                                    @endif

                                    @if(auth()->user()?->hasPermission('delete-game_configs'))
                                        <form method="POST" action="{{ route('game_configs.destroy', $cfg->id) }}"
                                            onsubmit="return confirm('Are you sure you want to delete this configuration?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                {{ ($cfg->tabs_count ?? $cfg->tabs->count()) > 0 ? 'disabled' : '' }}>
                                                <i class="bi bi-trash me-1"></i>Delete
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            {{-- Chip Preset Visual Strip --}}
                            @if($cfg->chipPreset)
                                <div class="mt-3 pt-3 border-top border-dark d-flex align-items-center flex-wrap gap-3">
                                    <span class="text-white-50 small">
                                        <i class="bi bi-coin me-1 text-warning"></i>Chips:
                                    </span>
                                    @include('chips.partials.preset_preview', [
                                        'chip' => $cfg->chipPreset,
                                        'size' => 48,
                                        'fontSize' => 10,
                                        'interactive' => false,
                                    ])
                                </div>
                            @endif

                            {{-- Bet Limits pills --}}
                            @php
                                $limitGroupKey = \App\Models\GameConfig::limitGroupKey($cfg->gameType?->code);
                                $limitDefs = $limitGroupKey ? (\App\Models\GameConfig::limitDefinitions()[$limitGroupKey] ?? []) : [];
                                $configuredLimits = collect($limitDefs)->filter(fn($m, $p) => $cfg->{"{$p}_min"} !== null || $cfg->{"{$p}_max"} !== null);
                            @endphp
                            @if($configuredLimits->isNotEmpty())
                                <div class="mt-3 pt-3 border-top border-dark d-flex flex-wrap gap-2">
                                    @foreach($configuredLimits as $prefix => $meta)
                                        <span class="badge" style="background:#141820; border:1px solid #263142; color:#cbd5e1; font-weight:normal; font-size:11px;">
                                            {{ $meta['label'] }}:
                                            <strong class="text-info">{{ $cfg->{"{$prefix}_min"} ?? '—' }} - {{ $cfg->{"{$prefix}_max"} ?? '—' }}</strong>
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Payout Rules pills --}}
                            @if($cfg->payoutRules->isNotEmpty())
                                <div class="mt-3 pt-3 border-top border-dark d-flex flex-wrap gap-2">
                                    @foreach($cfg->payoutRules->where('is_active', 1) as $rule)
                                        <span class="badge" style="background:#161f28; border:1px solid #233547; color:#cbd5e1; font-weight:normal; font-size:11px;">
                                            {{ $rule->payoutRule?->bet_name }}:
                                            <strong class="text-warning">{{ $cfg->resolvePayoutMultiplier($rule->payoutRule, $rule->payout_multiplier) }}x</strong>
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center py-5">
                    <div style="font-size:48px; opacity:0.2;">⚙️</div>
                    <div class="text-muted mt-3">No game configurations found.</div>
                    @if(auth()->user()?->hasPermission('create-game_configs'))
                    <a href="{{ route('game_configs.create') }}" class="btn btn-warning btn-sm mt-3">
                        + Create First Game Config
                    </a>
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($configs->hasPages())
            <div class="d-flex justify-content-center mt-4">
                {{ $configs->links() }}
            </div>
        @endif

    </div>
</x-app-layout>
