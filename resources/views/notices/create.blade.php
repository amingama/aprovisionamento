@extends('layouts.app')

@section('title', 'Publika Informasaun Foun')
@section('page_title', 'Papan Informasaun Digital – Kria Informasaun Foun')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-megaphone-fill me-2 text-primary"></i>Formuláriu Hatama Informasaun</span>
        <span class="badge bg-light text-dark border">Zona Oras: Asia/Dili (UTC+9)</span>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('notices.store') }}" enctype="multipart/form-data">
            @csrf
            @include('notices._form')

            <hr class="my-4">
            <div class="d-flex flex-wrap justify-content-end gap-2">
                <a href="{{ route('notices.index') }}" class="btn btn-outline-secondary">Kansela</a>
                <button type="submit" name="submit_action" value="draft" class="btn btn-secondary">
                    <i class="bi bi-file-earmark me-1"></i>Rai Rascunhu
                </button>
                <button type="submit" name="submit_action" value="publish" class="btn btn-primary px-4">
                    <i class="bi bi-send-check me-1"></i>Publika
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
