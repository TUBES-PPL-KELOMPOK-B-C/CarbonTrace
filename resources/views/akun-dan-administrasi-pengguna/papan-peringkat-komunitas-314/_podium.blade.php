@if (count($podium) >= 3)
    <div class="ct-podium-wadah" id="wadah-podium">
        {{-- Juara 2 (Kiri) --}}
        @php $p2 = $podium[1]; @endphp
        <div class="ct-podium-item ct-podium-item--2">
            <div class="ct-podium-lencana">2</div>
            <x-bingkai-avatar :bingkai="$bingkaiPeta[$p2['user_id']] ?? null" ukuran="sedang">
                <div class="ct-podium-foto-wadah">
                    @if ($p2['foto'])
                        <img src="{{ $p2['foto'] }}" alt="{{ $p2['nama'] }}" class="ct-podium-foto">
                    @else
                        <div class="ct-podium-foto">{{ \Illuminate\Support\Str::upper(substr($p2['nama'], 0, 1)) }}</div>
                    @endif
                </div>
            </x-bingkai-avatar>
            <h4 class="ct-podium-nama" title="{{ $p2['nama'] }}">{{ $p2['nama'] }}</h4>
            <div class="ct-podium-skor">
                <span class="ct-podium-angka">{{ number_format($p2['poin'], 0, ',', '.') }}</span>
                <span class="ct-podium-satuan">Poin Jejak</span>
            </div>
            <div class="ct-podium-badge-bar">
                <span class="ct-pelat ct-pelat--aman">🔥 {{ $p2['streak'] }} Hari</span>
                @if ($p2['penurunan'] > 0)
                    <span class="ct-pelat ct-pelat--hampir">📉 {{ number_format($p2['penurunan'], 1, ',', '.') }}%</span>
                @endif
            </div>
        </div>

        {{-- Juara 1 (Tengah) --}}
        @php $p1 = $podium[0]; @endphp
        <div class="ct-podium-item ct-podium-item--1">
            <div class="ct-podium-lencana">👑 1</div>
            <x-bingkai-avatar :bingkai="$bingkaiPeta[$p1['user_id']] ?? null" ukuran="besar">
                <div class="ct-podium-foto-wadah">
                    @if ($p1['foto'])
                        <img src="{{ $p1['foto'] }}" alt="{{ $p1['nama'] }}" class="ct-podium-foto">
                    @else
                        <div class="ct-podium-foto">{{ \Illuminate\Support\Str::upper(substr($p1['nama'], 0, 1)) }}</div>
                    @endif
                </div>
            </x-bingkai-avatar>
            <h4 class="ct-podium-nama" title="{{ $p1['nama'] }}">{{ $p1['nama'] }}</h4>
            <div class="ct-podium-skor">
                <span class="ct-podium-angka" style="color: #F59E0B;">{{ number_format($p1['poin'], 0, ',', '.') }}</span>
                <span class="ct-podium-satuan">Poin Jejak</span>
            </div>
            <div class="ct-podium-badge-bar">
                <span class="ct-pelat ct-pelat--aman">🔥 {{ $p1['streak'] }} Hari</span>
                @if ($p1['penurunan'] > 0)
                    <span class="ct-pelat ct-pelat--hampir">📉 {{ number_format($p1['penurunan'], 1, ',', '.') }}%</span>
                @endif
            </div>
        </div>

        {{-- Juara 3 (Kanan) --}}
        @php $p3 = $podium[2]; @endphp
        <div class="ct-podium-item ct-podium-item--3">
            <div class="ct-podium-lencana">3</div>
            <x-bingkai-avatar :bingkai="$bingkaiPeta[$p3['user_id']] ?? null" ukuran="sedang">
                <div class="ct-podium-foto-wadah">
                    @if ($p3['foto'])
                        <img src="{{ $p3['foto'] }}" alt="{{ $p3['nama'] }}" class="ct-podium-foto">
                    @else
                        <div class="ct-podium-foto">{{ \Illuminate\Support\Str::upper(substr($p3['nama'], 0, 1)) }}</div>
                    @endif
                </div>
            </x-bingkai-avatar>
            <h4 class="ct-podium-nama" title="{{ $p3['nama'] }}">{{ $p3['nama'] }}</h4>
            <div class="ct-podium-skor">
                <span class="ct-podium-angka">{{ number_format($p3['poin'], 0, ',', '.') }}</span>
                <span class="ct-podium-satuan">Poin Jejak</span>
            </div>
            <div class="ct-podium-badge-bar">
                <span class="ct-pelat ct-pelat--aman">🔥 {{ $p3['streak'] }} Hari</span>
                @if ($p3['penurunan'] > 0)
                    <span class="ct-pelat ct-pelat--hampir">📉 {{ number_format($p3['penurunan'], 1, ',', '.') }}%</span>
                @endif
            </div>
        </div>
    </div>
@endif
