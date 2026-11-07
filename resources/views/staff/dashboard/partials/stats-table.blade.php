<div class="stats-table-scroll" tabindex="0" role="region" aria-label="{{ $caption }}">
    <table>
        <caption class="stats-sr-only">{{ $caption }}</caption>
        <thead><tr>@foreach($headers as $header)<th scope="col" @class(['stats-number' => !$loop->first])>{{ $header }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($rows as $row)<tr>@foreach($row as $cell)<td @class(['stats-number' => !$loop->first])>{{ $cell }}</td>@endforeach</tr>
        @empty<tr><td colspan="{{ count($headers) }}">Chưa có dữ liệu trong khoảng thời gian này.</td></tr>@endforelse
        </tbody>
    </table>
</div>
