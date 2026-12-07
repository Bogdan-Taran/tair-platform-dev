@props(['status'])
@php($labels = ['active' => 'Действует', 'pending' => 'Ожидает подписания', 'expired' => 'Истёк', 'published' => 'Опубликован', 'retired' => 'Выведен из эксплуатации'])
<span class="ct-badge ct-badge--{{ $status }}">{{ $labels[$status] }}</span>
