@extends('layouts.app')

@section('title', 'Propose a tutorial — DiaHub')
@section('topbar-eyebrow', 'TUTOR')
@section('topbar-title', 'My requests')

@section('content')

<div class="page-head">
  <div>
    <div class="eyebrow">New request</div>
    <h1 class="display-2 mt-12">Propose a tutorial</h1>
    <p class="text-dim mt-8" style="max-width:520px;">
      This is sent to an administrator for review. It joins the library
      once approved.
    </p>
  </div>
  <a href="{{ route('requests.index') }}" class="btn btn-ghost">Cancel</a>
</div>

<div class="card" style="max-width:660px;">
  <form action="{{ route('requests.store') }}" method="POST">
    @csrf
    @include('tutorials._form', ['tutorial' => null])

    <hr class="string-divider mb-24">

    <x-field name="reason" label="Note for the reviewer" hint="(optional)">
      <textarea id="reason" name="reason" rows="2" maxlength="500"
                placeholder="Anything the administrator should know about this tutorial.">{{ old('reason') }}</textarea>
    </x-field>

    <div class="flex gap-14 mt-24">
      <button type="submit" class="btn btn-primary">Send for review</button>
      <a href="{{ route('requests.index') }}" class="btn btn-text">Cancel</a>
    </div>
  </form>
</div>

@endsection
