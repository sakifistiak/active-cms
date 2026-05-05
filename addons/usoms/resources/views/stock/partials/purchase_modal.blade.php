<div class="modal-header">
    <h5 class="modal-title" id="exampleModalLabel">Add Purchase Stock</h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>

<form action="{{ route('usoms.stock.purchase') }}" method="POST">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">
    <div class="modal-body">
        <div class="form-group row">
            <label class="col-md-3 col-form-label">Product Name</label>
            <div class="col-md-9">
                <input type="text" class="form-control" value="{{ $product->getTranslation('name') }}" readonly>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-md-3 col-form-label">Current Stock</label>
            <div class="col-md-9">
                <input type="number" class="form-control" id="current_qty" value="{{ $product->stocks->count() > 0 ? $product->stocks->sum('qty') : $product->current_stock }}" readonly>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-md-3 col-form-label">Current Cost</label>
            <div class="col-md-9">
                <input type="number" class="form-control" id="current_cost" value="{{ $product->purchase_price }}" readonly>
            </div>
        </div>
        <hr>
        <div class="form-group row">
            <label class="col-md-3 col-form-label">New Qty <span class="text-danger">*</span></label>
            <div class="col-md-9">
                <input type="number" class="form-control" name="qty" id="new_qty" placeholder="0" required onkeyup="calculateWAC()">
            </div>
        </div>
        <div class="form-group row">
            <label class="col-md-3 col-form-label">New Unit Cost <span class="text-danger">*</span></label>
            <div class="col-md-9">
                <input type="number" step="0.01" class="form-control" name="unit_cost" id="new_cost" placeholder="0.00" required onkeyup="calculateWAC()">
            </div>
        </div>

        <div class="alert alert-info">
            <strong>Preview:</strong><br>
            Total Qty: <span id="preview_total_qty">0</span><br>
            New Average Cost: <span id="preview_wac_cost">0.00</span>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">Add Purchase</button>
    </div>
</form>

<script>
    function calculateWAC() {
        var currentQty = parseFloat($('#current_qty').val()) || 0;
        var currentCost = parseFloat($('#current_cost').val()) || 0;
        var newQty = parseFloat($('#new_qty').val()) || 0;
        var newCost = parseFloat($('#new_cost').val()) || 0;

        var totalQty = currentQty + newQty;
        var totalValue = (currentQty * currentCost) + (newQty * newCost);
        var newWac = 0;
        if(totalQty > 0) {
            newWac = totalValue / totalQty;
        }

        $('#preview_total_qty').text(totalQty);
        $('#preview_wac_cost').text(newWac.toFixed(2));
    }
</script>
