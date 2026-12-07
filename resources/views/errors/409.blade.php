@extends('layouts.contracts')
@section('title', 'Шаблон недоступен для редактирования')
@section('content')
<section class="ct-panel">
    <p>Откройте список шаблонов, чтобы найти действующую версию.</p>
    <div><a class="ct-btn" href="{{ route('admin.templates.index') }}">К шаблонам</a></div>
</section>
@endsection
