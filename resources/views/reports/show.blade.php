@extends('layouts.master')

@section('title', $title)

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-5">
                <a href="{{ route('reports.index') }}" class="text-sm font-medium text-teal-700 hover:underline">Report</a>
                <span class="mx-2 text-gray-400">/</span>
                <span class="text-sm text-gray-600">{{ $title }}</span>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            @include('reports._card', [
                'reportType' => $report,
                'filterPrefix' => $prefix,
                'title' => $title,
                'description' => $description,
                'searchPlaceholder' => $searchPlaceholder,
                'filters' => $filters,
                'rows' => $rows,
                'columns' => array_combine($columns, $columns),
            ])
        </div>
    </section>
@endsection
