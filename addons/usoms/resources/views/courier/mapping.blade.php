@extends('backend.layouts.app')

@section('content')

<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="h3">Zone Mapping</h1>
        </div>
        <div class="col-md-6 text-md-right">
            <a href="{{ route('usoms.courier.auto_match') }}" class="btn btn-primary">
                <i class="las la-sync-alt"></i> Auto Match Zones
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0 h6">City to Courier Zone Mappings</h5>
    </div>
    <div class="card-body">
        <table class="table aiz-table mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>System City</th>
                    <th>Courier Zone ID</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($mappings as $key => $mapping)
                    <tr>
                        <td>{{ ($key+1) + ($mappings->currentPage() - 1)*$mappings->perPage() }}</td>
                        <td>{{ $mapping->city_name }}</td>
                        <td>{{ $mapping->courier_zone_id }}</td>
                        <td>
                            @if($mapping->is_auto_mapped)
                                <span class="badge badge-inline badge-info">Auto Mapped</span>
                            @else
                                <span class="badge badge-inline badge-success">Manual</span>
                            @endif
                        </td>
                        <td class="text-right">
                             <a href="javascript:void(0)" class="btn btn-soft-primary btn-icon btn-circle btn-sm" onclick="editMapping({{ $mapping->id }}, '{{ $mapping->courier_zone_id }}')">
                                <i class="las la-edit"></i>
                             </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="aiz-pagination">
            {{ $mappings->links() }}
        </div>
    </div>
</div>

@endsection

@section('modal')
    <div class="modal fade" id="editMappingModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">{{ translate('Edit Mapping') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('usoms.courier.update_mapping') }}" method="POST">
                        @csrf
                        <input type="hidden" name="id" id="mapping_id">
                        <div class="form-group">
                            <label>{{ translate('Courier Zone ID') }}</label>
                            <input type="text" name="courier_zone_id" id="courier_zone_id" class="form-control" placeholder="e.g. 101 or 1:12">
                            <small class="text-muted">For Pathao, use format: CityID:ZoneID (e.g., 1:58)</small>
                        </div>
                        <div class="form-group text-right">
                           <button type="submit" class="btn btn-primary">{{ translate('Update') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script type="text/javascript">
        function editMapping(id, zone_id) {
            $('#mapping_id').val(id);
            $('#courier_zone_id').val(zone_id);
            $('#editMappingModal').modal('show');
        }
    </script>
@endsection
