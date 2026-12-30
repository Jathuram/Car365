@extends('pdf.layout')
@section('title', $title)
@section('doc_title', strtoupper($title))
@section('doc_meta', $subtitle)
@section('content')
@if(!empty($summary))
    <div class="box" style="margin-bottom:10px;">
        @foreach($summary as $k => $v)
            <span style="margin-right:18px;"><strong>{{ $k }}:</strong> {{ $v }}</span>
        @endforeach
    </div>
@endif
<table>
    <thead>
        <tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr>
    </thead>
    <tbody>
        @forelse($rows as $row)
            <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ max(1, count($headers)) }}">No records found for this period.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
