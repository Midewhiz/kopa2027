@extends('admin.layout')
@section('title', 'Categories')
@section('content')
<p class="intro">The launch taxonomy covers six Shop categories and two Housing categories. Turning a category off hides its listings and prevents new submissions to it.</p><div class="category-admin-grid">@foreach($categories as $category)<form class="panel" method="post" action="{{ route('admin.category', $category) }}">@csrf<p class="eyebrow">{{ ucfirst($category->section) }} · {{ $category->id }}</p><label>Category name<input name="name" value="{{ $category->name }}" required maxlength="100"></label><label>Visibility<select name="active"><option value="1" @selected($category->active)>Active</option><option value="0" @selected(!$category->active)>Hidden</option></select></label><button class="button outline">Save category</button></form>@endforeach</div>
@endsection
