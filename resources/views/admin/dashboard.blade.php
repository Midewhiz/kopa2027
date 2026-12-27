@extends('admin.layout')
@section('title', 'Overview')
@section('content')
<div class="stats-grid">@foreach($stats as $label => $count)<div class="stat"><span>{{ $label }}</span><strong>{{ number_format($count) }}</strong></div>@endforeach</div>
<section class="panel"><div class="panel-heading"><div><p class="eyebrow">Moderation queue</p><h2>Waiting for a look</h2></div><a class="button outline" href="{{ route('admin.listings', ['status' => 'pending']) }}">View queue</a></div>
<div class="table-wrap"><table><thead><tr><th>Listing</th><th>Member</th><th>Category</th><th>Action</th></tr></thead><tbody>@forelse($pending as $listing)<tr><td>{{ $listing->title }}<small>{{ $listing->area }}, {{ $listing->state }}</small></td><td>{{ $listing->owner->name }}</td><td>{{ $listing->category->name }}</td><td><a class="button small" href="{{ route('admin.listing', $listing) }}">Review</a></td></tr>@empty<tr><td colspan="4" class="empty">The queue is clear. New submissions will appear here.</td></tr>@endforelse</tbody></table></div></section>
<section class="panel"><div class="panel-heading"><h2>Recent activity</h2><a href="{{ route('admin.activity') }}">View history →</a></div>@include('admin.activity-items')</section>
@endsection
