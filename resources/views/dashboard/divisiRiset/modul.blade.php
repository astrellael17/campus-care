@extends('dashboard.layout')

@section('title', $judul . ' - Divisi Riset')

@push('styles')
    @vite('resources/css/divisiRiset/divisiRiset.css')
@endpush

@section('content')
<div class="riset-dashboard riset-modul-dashboard">
    <section class="riset-hero">
        <div class="riset-hero-content">
            <span class="riset-eyebrow">DIVISI RISET</span>
            <h1>{{ $judul }}</h1>
            <p>{{ $deskripsi }}</p>
        </div>
    </section>
    <section class="riset-role-banner">
        <div class="riset-role-info">
            <strong>Analisis CampusCare</strong>
            <p>Data ditampilkan sesuai kewenangan Divisi Riset.</p>
        </div>
        <span class="riset-role-badge">Akses Baca</span>
    </section>
    <section class="riset-stats-grid" aria-label="Ringkasan statistik">
        @foreach ($cards as $card)
            <article class="riset-stat-card">
                <div class="riset-stat-content">
                    <span>{{ $card['label'] }}</span>
                    <strong>{{ number_format($card['value'], 0, ',', '.') }}</strong>
                </div>
            </article>
        @endforeach
    </section>
    <section class="riset-modul-grid">
        @foreach ($sections as $section)
            <article class="riset-panel">
                <div class="riset-panel-heading"><h2>{{ $section['title'] }}</h2></div>
                @if (empty($section['items']))
                    <div class="riset-empty-state">Belum ada data yang memenuhi ketentuan penayangan statistik.</div>
                @else
                    <div class="riset-summary-list">
                        @foreach ($section['items'] as $item)
                            <div class="riset-summary-item">
                                <span>{{ $item['label'] }}</span>
                                <strong>{{ number_format($item['jumlah'], 0, ',', '.') }}</strong>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>
        @endforeach
    </section>
    <section class="riset-panel riset-modul-note">
        <div class="riset-panel-heading"><h2>Informasi Hak Akses</h2></div>
        <p class="riset-access-description">{{ $catatan }}</p>
        <a href="{{ route('dashboard.index') }}" class="riset-back-link">Kembali ke Dashboard</a>
    </section>
</div>
@endsection
