<div class="stats-table-scroll" tabindex="0" role="region" aria-label="{{ $caption }}">
    <div class="mgr-table-wrap" tabindex="0"><table class="mgr-table">
        <caption class="stats-sr-only">{{ $caption }}</caption>
        <thead><tr>@foreach($headers as $header)<th scope="col" @class(['stats-number mgr-number' => !$loop->first])>{{ $header }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($rows as $row)<tr>@foreach($row as $cell)<td @class(['stats-number mgr-number' => !$loop->first])>{{ $cell }}</td>@endforeach</tr>
        @empty<tr><td colspan="{{ count($headers) }}">@include('staff.quan_ly._empty', ['message' => 'Chưa có dữ liệu trong khoảng thời gian này.'])</td></tr>@endforelse
        </tbody>
    </table></div>
</div>
