@extends('layouts.app')
@section('main-content')
    <main class="main account-form"><h1>Редактирование черновика</h1>@include('components.form-feedback')
        <form method="post" action="{{ route('admin.templates.update',$template) }}">@csrf @method('patch')<label
                for="title">Название</label><input id="title" name="title" value="{{ old('title',$template->title) }}"
                                                   required><label for="body">Полный текст</label><textarea id="body"
                                                                                                            name="body"
                                                                                                            rows="24"
                                                                                                            required>{{ old('body',$template->body) }}</textarea>
            <button>Сохранить черновик</button>
        </form>
        <a href="{{ route('admin.templates.index') }}">Версии документов</a></main>
@endsection
