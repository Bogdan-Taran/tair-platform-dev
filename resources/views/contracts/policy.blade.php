@extends('layouts.contracts')
@section('title', 'Согласие на обработку персональных данных')
@section('content')
<section class="ct-panel">
    @if($consent)
        @include('contracts.paper', ['name' => 'Согласие на обработку персональных данных', 'meta' => 'Версия '.$consent->version_no, 'body' => $consent->body])
    @else
        <p>Документ пока недоступен.</p>
    @endif
</section>
@endsection
