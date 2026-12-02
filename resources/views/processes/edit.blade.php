@extends('layouts.app')

@section('title', 'Edita Prosesu #' . $process->no)
@section('page_title', 'Edita Prosesu NO ' . $process->no)

@section('content')
<form method="POST" action="{{ route('processes.update', $process) }}">
    @csrf
    @method('PUT')
    @include('processes._form')

    <div class="d-flex justify-content-end gap-2 mb-4">
        <a href="{{ route('processes.show', $process) }}" class="btn btn-outline-secondary">Kansela</a>
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Rai Alterasaun</button>
    </div>
</form>

@include('processes._quick_vendor_modal')
@endsection
