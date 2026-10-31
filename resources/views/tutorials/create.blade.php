@extends('layouts.app')

@section('title', 'Add Tutorial — DiaHub')
@section('topbar-eyebrow', 'MODULE 02')
@section('topbar-title', 'Tutorial Hub')

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">New entry</div>
    <h1 class="display-2 mt-12">Add a tutorial</h1>
    <p class="text-dim mt-8" style="max-width:520px;">Create a new entry for the tutorial library.</p>
  </div>
  <a href="{{ route('tutorials.index') }}" class="btn btn-ghost">Cancel</a>
</div>

<div class="card" style="max-width:660px;">
  <form action="{{ route('tutorials.store') }}" method="POST">
    @csrf
    @include('tutorials._form', ['tutorial' => null])

    <div class="flex gap-14 mt-24">
      <button type="submit" class="btn btn-primary">Save tutorial</button>
      <a href="{{ route('tutorials.index') }}" class="btn btn-text">Cancel</a>
    </div>
  </form>
</div>

@endsection
