@extends('layouts.app')

@section('title', 'Edit expense')
@section('back', route('expenses.index'))
@section('appbar_title', 'Edit Expense')
@section('appbar_sub', 'UPDATE COLONY SPENDING')

@section('content')
<div class="space-y-4">
    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Edit Expense',
        'subtitle' => 'UPDATE RECORD',
    ])
    <p class="px-1 text-xs text-white/55">Update the expense record below.</p>
    @include('expenses._form', ['expense' => $expense])
</div>
@endsection
