<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'Overview') | Kopa admin</title><link rel="icon" href="/assets/brand/kopa-mark.png"><link rel="stylesheet" href="/assets/css/fonts.css"><link rel="stylesheet" href="/assets/css/admin.css"></head>
<body><a class="skip" href="#main">Skip to content</a><div class="admin-shell"><aside class="sidebar"><a href="{{ route('admin.dashboard') }}" class="brand"><img src="/assets/brand/kopa-logo.svg" alt="Kopa"><span>Administration</span></a><nav aria-label="Admin navigation">
@foreach(['dashboard' => 'Overview', 'listings' => 'Listings', 'members' => 'Members', 'categories' => 'Categories', 'activity' => 'Activity log'] as $route => $label)
@if(!in_array($route, ['members', 'categories']) || auth()->user()->managesMembers())<a href="{{ route('admin.'.$route) }}" @class(['active' => request()->routeIs('admin.'.$route) || ($route === 'listings' && request()->routeIs('admin.listing'))])>{{ $label }}</a>@endif
@endforeach</nav><div class="sidebar-foot"><a href="/index.html">← View website</a><a href="/account.html">My account / sign out</a><small>{{ auth()->user()->name }}<br>{{ ucfirst(auth()->user()->role) }}</small></div></aside>
<main id="main" class="admin-main"><header class="admin-header"><div><p class="eyebrow">Kopa workspace</p><h1>@yield('title', 'Overview')</h1></div><span class="staff-label">Staff access</span></header>
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="error" role="alert"><strong>Check the form:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')<footer class="admin-footer">Kopa · Built for corpers by corpers. Decisions are recorded in the activity log.</footer></main></div></body></html>
