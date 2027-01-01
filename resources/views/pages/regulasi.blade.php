@extends('layouts.app')

@section('title', 'Panduan Regulasi & SOP — petaRasa')
@section('page', 'regulasi')

@section('content')
    <div id="regulasi-root" data-active-slug="{{ $activeSlug }}" class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('beranda') }}" class="neo-btn neo-btn-outline">&larr; Kembali ke Beranda</a>
            <div id="regulasi-tabs" class="inline-flex border-2 border-neo-ink bg-neo-card">
                <button type="button" data-slug="halal" class="reg-tab-btn font-mono text-xs font-black uppercase px-3.5 py-2 border-r-2 border-neo-ink cursor-pointer">
                    Halal
                </button>
                <button type="button" data-slug="pirt" class="reg-tab-btn font-mono text-xs font-extrabold uppercase px-3.5 py-2 border-r-2 border-neo-ink cursor-pointer">
                    P-IRT
                </button>
                <button type="button" data-slug="higiene" class="reg-tab-btn font-mono text-xs font-extrabold uppercase px-3.5 py-2 cursor-pointer">
                    Higiene
                </button>
            </div>
        </div>

        <section id="regulasi-card" class="neo-card p-6 space-y-4">
            <div class="h-6 w-1/2 skeleton-pulse"></div>
            <div class="h-4 w-full skeleton-pulse"></div>
            <div class="h-24 w-full skeleton-pulse"></div>
        </section>
    </div>
@endsection
