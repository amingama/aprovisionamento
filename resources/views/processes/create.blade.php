@extends('layouts.app')

@section('title', 'Prosesu Foun (INPUT_DATA)')
@section('page_title', 'Rejista Prosesu Aprovizionamentu Foun')

@section('content')
<form method="POST" action="{{ route('processes.store') }}">
    @csrf
    @include('processes._form')

    <div class="d-flex justify-content-end gap-2 mb-4">
        <a href="{{ route('processes.index') }}" class="btn btn-outline-secondary">Kansela</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Rai Prosesu</button>
    </div>
</form>

@include('processes._quick_vendor_modal')
@endsection
