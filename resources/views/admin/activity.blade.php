@extends('admin.layout')
@section('title', 'Activity log')
@section('content')
<section class="panel"><div class="panel-heading"><h2>Recorded actions</h2><span>{{ number_format($activity->total()) }} events</span></div>@include('admin.activity-items')@include('admin.pagination', ['paginator' => $activity])</section>
@endsection
