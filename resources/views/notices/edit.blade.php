@extends('layouts.app')

@section('title', 'Edita Informasaun')
@section('page_title', 'Papan Informasaun Digital – Edita Informasaun')

@section('content')
@php $u = auth()->user(); @endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-pencil-square me-2 text-warning"></i>Atualiza Informasaun</span>
        <span class="badge bg-{{ $notice->statusMeta()['badge'] }}">{{ $notice->statusMeta()['label'] }}</span>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('notices.update', $notice) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('notices._form')

            <hr class="my-4">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <div>
                    @if($u->hasPermission('papan_informasaun', 'delete') || $notice->created_by === $u->id)
                        <button type="button" class="btn btn-outline-danger" onclick="if(confirm('Hamoos informasaun ida-ne\'e?')) document.getElementById('deleteNoticeForm').submit();">
                            <i class="bi bi-trash me-1"></i>Hamoos
                        </button>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('notices.show', $notice) }}" class="btn btn-outline-secondary">Kansela</a>
                    <button type="submit" name="submit_action" value="draft" class="btn btn-secondary">Rai Rascunhu</button>
                    <button type="submit" name="submit_action" value="update" class="btn btn-warning">Atualiza</button>
                    <button type="submit" name="submit_action" value="publish" class="btn btn-primary px-4">Publika</button>
                </div>
            </div>
        </form>

        @if($u->hasPermission('papan_informasaun', 'delete') || $notice->created_by === $u->id)
            <form id="deleteNoticeForm" method="POST" action="{{ route('notices.destroy', $notice) }}" class="d-none">
                @csrf @method('DELETE')
            </form>
        @endif
    </div>
</div>
@endsection
