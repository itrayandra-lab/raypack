<!-- Modal Tambah Proses (static) -->
<div class="modal fade" id="addDetailModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-plus"></i> Tambah Proses Observasi</h4>
            </div>
            <form id="addDetailForm" method="POST">
                @csrf
                <input type="hidden" name="stability_id" value="{{ $header->id }}">
                <div class="modal-body">
                    <div class="well well-sm" style="margin-bottom:15px;">
                        <small class="text-muted"><i class="fa fa-info-circle"></i> Tanggal observasi dihitung otomatis berdasarkan tanggal data terakhir (<strong>{{ $lastDetailDate ? \Carbon\Carbon::parse($lastDetailDate)->translatedFormat('d M Y') : '-' }}</strong>) + jumlah hari dari titik stabtest yang dipilih.</small>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="add_point_type">Titik Stabtest <span class="text-danger">*</span></label>
                                <select id="add_point_type" name="point_type" class="form-control" required>
                                    <option value="">-- Pilih Titik Stabtest --</option>
                                    @foreach(['1 minggu','2 minggu','3 minggu','4 minggu','5 minggu','6 minggu','7 minggu','8 minggu','3 bulan','6 bulan','9 bulan','12 bulan','18 bulan','24 bulan','36 bulan'] as $tp)
                                    <option value="{{ $tp }}">{{ $tp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="add_actual_date">Tanggal Observasi</label>
                                <input type="date" id="add_actual_date" name="actual_date" class="form-control">
                                <small class="text-muted">Otomatis terisi berdasarkan Titik Stabtest, bisa diubah manual</small>
                            </div>
                        </div>
                        <div class="col-md-4" style="display:none;">
                            <div class="form-group">
                                <label>Minggu (otomatis)</label>
                                <input type="text" class="form-control" id="add_week" disabled placeholder="Menghitung otomatis...">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_color">Warna</label>
                                <input type="text" id="add_color" name="color" class="form-control" placeholder="Contoh: Putih susu">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_odor">Bau/Bocor (Kemasan)</label>
                                <input type="text" id="add_odor" name="odor" class="form-control" placeholder="Contoh: Khas">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_texture">Bentuk</label>
                                <input type="text" id="add_texture" name="texture" class="form-control" placeholder="Contoh: Lembut">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_temperature">Suhu</label>
                                <select id="add_temperature" name="temperature" class="form-control">
                                    <option value="">-- Pilih Suhu --</option>
                                    @foreach(['Suhu Ruangan','Climatic Chamber','Suhu Matahari','Suhu Kulkas'] as $temp)
                                    <option value="{{ $temp }}">{{ $temp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_ph_result">PH/Fungsi (Kemasan)</label>
                                <input type="text" id="add_ph_result" name="ph_result" class="form-control" placeholder="Contoh: 5.81">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_physical_test_result">Viscositas</label>
                                <input type="text" id="add_physical_test_result" name="physical_test_result" class="form-control" placeholder="Contoh: Memenuhi syarat">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_visual_observation_status">Hasil yang Terlihat</label>
                                <select id="add_visual_observation_status" name="visual_observation_status" class="form-control">
                                    <option value="">-- Pilih Hasil --</option>
                                    @foreach(['Tidak Stabil','Stabil'] as $hasil)
                                    <option value="{{ $hasil }}">{{ $hasil }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_homogeneity">Homogenitas</label>
                                <input type="text" id="add_homogeneity" name="homogeneity" class="form-control" placeholder="Contoh: Homogen">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="add_remarks_status">Kesimpulan</label>
                                <textarea id="add_remarks_status" name="remarks_status" class="form-control" rows="3" placeholder="Contoh: Hasil stabilitas yaitu tidak stabil dengan 3 suhu pengujian, dikarenakan adanya perubahan warna di minggu ke-6. Maka dari itu, perlu dilakukan reformulasi."></textarea>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="add_remarks">Keterangan</label>
                                <textarea id="add_remarks" name="remarks" class="form-control" rows="3" placeholder="Keterangan observasi..."></textarea>
                            </div>
                        </div>
                    </div>

                    @include('pages.admin.rnd.stability_header.partials.modals.spec_accordion', ['accId' => 'addSpecAccordion'])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" id="btnAddDetail" class="btn btn-success">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
