<div class="modal fade" id="showCustomerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Detail Customer</h4>
                <button type="button" class="close" data-dismiss="modal">×</button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered">
                    <tr><th>Nama</th><td id="show_name">-</td></tr>
                    <tr><th>Telepon</th><td id="show_phone">-</td></tr>
                    <tr><th>Email</th><td id="show_email">-</td></tr>
                    <tr><th>Alamat</th><td id="show_address">-</td></tr>
                    <tr><th>Kota</th><td id="show_city">-</td></tr>
                    <tr><th>Catatan</th><td id="show_note">-</td></tr>
                </table>

               <hr>
                <h5 class="mb-2">
                    <i class="fa fa-credit-card text-primary me-2"></i>
                    Rekening Bank
                </h5>
                <div id="show_banks" class="mb-3"></div>

                <h5 class="mb-2 mt-3">
                    <i class="fa fa-users text-success me-2"></i>
                    PIC
                </h5>
                <div id="show_pics"></div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>