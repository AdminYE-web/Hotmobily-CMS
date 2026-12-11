<div class="table-responsive">
    <table class="table table-bordered table-hover mb-0">
        <thead class="thead-light">
            <tr>
                <th style="width: 70px;">No.</th>
                <th>Applies to</th>
                <th>Trigger Option</th>
                <th>Target Type</th>
                <th>Target</th>
                <th>Action</th>
                <th>Active</th>
                <th style="width: 90px;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dependencies as $dependency)
                @php
                    $target = $dependency->target_type === 'group'
                        ? $dependency->targetGroup
                        : $dependency->targetOption;
                @endphp
                <tr>
                    <td>{{ $dependencyOffset + $loop->iteration }}</td>
                    <td>
                        @if($dependency->product_id === null)
                            <span class="badge badge-info">All products</span>
                        @elseif($dependencyProduct)
                            <span class="badge badge-light">This product only</span>
                        @else
                            {{ $dependency->product?->name ?? '#' . $dependency->product_id }}
                        @endif
                    </td>
                    <td>
                        {{ $dependency->triggerOption?->option_name ?? '-' }}
                        <div class="small text-muted"><code>{{ $dependency->triggerOption?->optionGroup?->group_code }}</code> / <code>{{ $dependency->triggerOption?->option_code }}</code></div>
                    </td>
                    <td><span class="badge badge-{{ $dependency->target_type === 'group' ? 'info' : 'primary' }}">{{ $dependency->target_type === 'group' ? 'Group' : 'Option' }}</span></td>
                    <td>
                        {{ $dependency->target_type === 'group' ? $target?->group_name : $target?->option_name }}
                        <div class="small text-muted"><code>{{ $dependency->target_type === 'group' ? $target?->group_code : $target?->option_code }}</code></div>
                    </td>
                    <td><span class="badge badge-secondary text-uppercase">{{ $dependency->action_type }}</span></td>
                    <td><span class="badge badge-{{ $dependency->is_active ? 'success' : 'secondary' }}">{{ $dependency->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td><a href="{{ route('admin.option-dependencies.edit', [$dependency, ...($dependencyProduct ? ['product' => $dependencyProduct->id] : [])]) }}" class="btn btn-sm btn-outline-primary">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No Option Dependencies created yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
