@extends('layouts.app')
@section('title', $guide['title'])
@section('eyebrow', 'Aide & Guides Utilisateur')
@section('content')
    <style>
        .guide-tabs { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:18px; }
        .guide-tab { display:inline-flex; align-items:center; gap:8px; padding:10px 16px; border-radius:10px; font-size:13px; font-weight:700; text-decoration:none; border:1px solid #d9e2ec; background:#fff; color:#0A2A5E; transition:all .15s ease; }
        .guide-tab:hover { border-color:#0A2A5E; background:#f4f7fb; }
        .guide-tab.active { background:#0A2A5E; color:#fff; border-color:#0A2A5E; box-shadow:0 4px 12px rgba(10,42,94,.16); }
        .guide-sheet { background:#fff; border:1px solid #e6ecf3; border-radius:14px; padding:26px 30px; box-shadow:0 6px 20px rgba(15,23,42,.04); }
        .guide-section { margin-bottom:24px; padding-bottom:20px; border-bottom:1px solid #edf2f7; }
        .guide-section:last-child { margin-bottom:0; padding-bottom:0; border-bottom:none; }
        .guide-section h2 { margin:0 0 12px; font-size:16px; font-weight:800; color:#0A2A5E; display:flex; align-items:center; gap:8px; }
        .guide-section p { margin:0 0 10px; font-size:13px; line-height:1.7; color:#334155; }
        .guide-section ul, .guide-section ol { margin:6px 0 10px; padding-left:20px; font-size:13px; line-height:1.75; color:#334155; }
        .guide-section li { margin-bottom:5px; }
        .guide-section code { background:#f1f5f9; color:#0A2A5E; padding:1px 6px; border-radius:5px; font-size:12px; font-weight:600; }
        .guide-table { width:100%; border-collapse:collapse; margin-top:10px; font-size:12.5px; }
        .guide-table th { background:#0A2A5E; color:#fff; text-align:left; padding:9px 12px; font-weight:700; }
        .guide-table td { padding:9px 12px; border:1px solid #e2e8f0; color:#334155; vertical-align:top; line-height:1.55; }
        .guide-table tr:nth-child(even) td { background:#f8fafc; }
        .guide-callout { margin-top:12px; padding:12px 15px; border-radius:10px; font-size:12.5px; line-height:1.65; }
        .guide-callout-info { background:#eef5fc; border-left:4px solid #0A2A5E; color:#1e3a5f; }
        .guide-callout-warn { background:#fefce8; border-left:4px solid #E3D908; color:#524703; }
        .guide-figure { margin:14px 0 16px; padding:10px; background:#f8fafc; border:1px solid #dbe4ef; border-radius:12px; }
        .guide-figure img { width:100%; height:auto; display:block; border-radius:8px; border:1px solid #cbd5e1; box-shadow:0 4px 14px rgba(10,42,94,.08); }
        .guide-figure figcaption { margin-top:8px; font-size:12px; color:#475569; font-style:italic; text-align:center; }
        @media (max-width: 640px) { .guide-sheet { padding:18px 16px; } }
    </style>

    <div class="stock-header no-print">
        <div>
            <h1>{{ $guide['title'] }}</h1>
            <p>{{ $guide['subtitle'] }}</p>
        </div>
        <div class="row-actions">
            <button type="button" class="btn btn-secondary" onclick="window.print()">🖨 Imprimer</button>
            <a href="{{ route('guides.pdf', $guide['key']) }}" class="btn btn-primary">↓ Télécharger en PDF</a>
        </div>
    </div>

    @if(count($modules) > 1)
        <div class="guide-tabs no-print" role="tablist" aria-label="Choisir un guide utilisateur">
            @foreach($modules as $item)
                <a
                    href="{{ route('guides.show', $item['key']) }}"
                    class="guide-tab {{ $guide['key'] === $item['key'] ? 'active' : '' }}"
                    role="tab"
                    aria-selected="{{ $guide['key'] === $item['key'] ? 'true' : 'false' }}"
                >
                    <span>{{ $item['key'] === 'proforma' ? '▤' : '◉' }}</span>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    @endif

    <article class="guide-sheet">
        @include($guide['partial'])
    </article>
@endsection
