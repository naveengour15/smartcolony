@extends('layouts.app')

@section('title', 'Add expense')
@section('back', route('expenses.index'))
@section('appbar_title', 'Add Expense')
@section('appbar_sub', 'RECORD COLONY SPENDING')

@section('content')
<div class="space-y-4">
    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Add Expense',
        'subtitle' => 'RECORD COLONY SPENDING',
    ])
    <p class="px-1 text-xs text-white/55">Enter the expense details. The record will be visible to the colony.</p>
    @include('expenses._form', ['expense' => null])
</div>
@endsection
