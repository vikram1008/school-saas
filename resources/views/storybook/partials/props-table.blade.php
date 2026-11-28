@php
    $id = $id ?? null;
    $title = $title ?? 'Props Reference';
    $rows = $rows ?? [];
    $slots = $slots ?? [];
@endphp

<div class="doc-section mb-5" @if($id) id="{{ $id }}" @endif>
    <h4 class="fw-bold mb-3 text-heading">{{ $title }}</h4>

    @if (!empty($rows))
        <div class="doc-table-wrap table-responsive mb-4">
            <table class="table doc-table">
                <thead>
                    <tr>
                        <th>Prop</th>
                        <th>Type</th>
                        <th>Default</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td><code>{{ $row['name'] }}</code></td>
                            <td><span class="badge bg-label-secondary font-monospace">{{ $row['type'] }}</span></td>
                            <td><code>{{ $row['default'] }}</code></td>
                            <td class="text-body">{!! $row['description'] !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if (!empty($slots))
        <div class="doc-table-wrap table-responsive">
            <table class="table doc-table">
                <thead>
                    <tr>
                        <th>Slot</th>
                        <th>Usage</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($slots as $slotRow)
                        <tr>
                            <td><code>{{ $slotRow['name'] }}</code></td>
                            <td><code>{!! $slotRow['usage'] !!}</code></td>
                            <td class="text-body">{!! $slotRow['description'] !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
