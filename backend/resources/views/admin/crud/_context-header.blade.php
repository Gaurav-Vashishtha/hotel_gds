@if(!empty($currentHotel))
    @include('admin.hotel_workspace._header')
@elseif(!empty($ctx))
    <div class="card px-5 py-3 flex flex-wrap items-center gap-3 text-sm">
        <span class="badge badge-blue uppercase tracking-wide">{{ ucfirst($ctx->type) }}</span>
        <span class="font-semibold text-slate-900">{{ $ctx->label() }}</span>
        <span class="text-slate-400">#{{ $ctx->id }}</span>
        <div class="ml-auto flex flex-wrap gap-1.5">
            @foreach(\App\Admin\Crud\ResourceRegistry::siblings($ctx) as $sib)
                <a href="{{ $sib['url'] }}" class="btn btn-sm {{ $sib['active'] ? 'btn-primary' : 'btn-secondary' }}">{{ $sib['label'] }}</a>
            @endforeach
        </div>
    </div>
@endif
