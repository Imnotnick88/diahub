@extends('layouts.app')

@section('title', 'Edit Tutorial — DiaHub')
@section('topbar-eyebrow', 'MODULE 02')
@section('topbar-title', 'Tutorial Hub')

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">Edit entry</div>
    <h1 class="display-2 mt-12">Edit tutorial</h1>
    <p class="text-dim mt-8" style="max-width:520px;">Update the details recorded for &ldquo;{{ $tutorial->title }}&rdquo;.</p>
  </div>
  <a href="{{ route('tutorials.show', $tutorial) }}" class="btn btn-ghost">Cancel</a>
</div>

<div class="card" style="max-width:660px;">
  <form action="{{ route('tutorials.update', $tutorial) }}" method="POST">
    @csrf
    @method('PUT')
    @include('tutorials._form')

    <div class="flex gap-14 mt-24">
      <button type="submit" class="btn btn-primary">Save changes</button>
      <a href="{{ route('tutorials.show', $tutorial) }}" class="btn btn-text">Cancel</a>
    </div>
  </form>
</div>

@endsection
