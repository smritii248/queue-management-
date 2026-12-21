@extends('layouts.app')
@section('title', 'Staff login')

@section('content')
<div style="max-width:380px;margin:0 auto">
    <h1>Staff login</h1>
    <form method="POST" action="{{ url('/staff/login') }}" class="card">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        <label for="password" style="margin-top:12px">Password</label>
        <input id="password" type="password" name="password" required>
        @error('email') <p class="error" role="alert">{{ $message }}</p> @enderror
        @error('password') <p class="error" role="alert">{{ $message }}</p> @enderror
        <p></p>
        <button type="submit">Log in</button>
    </form>
</div>
@endsection
