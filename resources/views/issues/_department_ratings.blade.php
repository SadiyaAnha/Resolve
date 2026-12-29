{{-- Average satisfaction per department (issue category). Needs $departments. --}}
@if ($departments->isNotEmpty())
    <table class="issues dept-ratings">
        <thead><tr><th scope="col">Department</th><th scope="col">Average rating</th><th scope="col">Ratings</th></tr></thead>
        <tbody>
            @foreach ($departments as $d)
                <tr>
                    <td>{{ $d->department }}</td>
                    <td><span class="stars" aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<span @class(['on' => $i <= round($d->average)])>★</span>@endfor</span> <strong>{{ number_format($d->average, 1) }}</strong></td>
                    <td>{{ $d->ratings }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
