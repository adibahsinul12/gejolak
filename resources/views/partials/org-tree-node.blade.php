@php
    $inisial = strtoupper(mb_substr($node->nama ?: $node->jabatan, 0, 1));
    $hasChildren = $node->children && $node->children->isNotEmpty();
@endphp

<li class="org-tree-item">
    <div class="org-node-card {{ $node->parent_id === null ? 'is-root' : '' }}">
        <div class="org-node-avatar">
            @if($node->foto_path)
                <img src="{{ route('struktur.foto', $node) }}?v={{ $node->updated_at?->timestamp }}" alt="Foto {{ $node->nama ?: $node->jabatan }}" loading="lazy">
            @else
                <span>{{ $inisial }}</span>
            @endif
        </div>
        <div class="org-node-body">
            <span class="org-node-role">{{ $node->jabatan }}</span>
            <strong class="org-node-name">{{ $node->nama ?: 'Belum diisi' }}</strong>
            @if($node->tugas)
                <p class="org-node-task">{{ $node->tugas }}</p>
            @endif
        </div>
    </div>

    @if($hasChildren)
        <ul class="org-tree-branch">
            @foreach($node->children as $child)
                @include('partials.org-tree-node', ['node' => $child])
            @endforeach
        </ul>
    @endif
</li>
