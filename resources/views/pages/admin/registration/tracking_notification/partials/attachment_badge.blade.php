@php
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $map = [
        'pdf'  => ['fa-file-pdf-o',     'danger',  'PDF'],
        'doc'  => ['fa-file-word-o',    'primary', 'DOC'],
        'docx' => ['fa-file-word-o',    'primary', 'DOCX'],
        'xls'  => ['fa-file-excel-o',   'success', 'XLS'],
        'xlsx' => ['fa-file-excel-o',   'success', 'XLSX'],
        'jpg'  => ['fa-file-image-o',   'warning', 'JPG'],
        'jpeg' => ['fa-file-image-o',   'warning', 'JPEG'],
        'png'  => ['fa-file-image-o',   'warning', 'PNG'],
        'gif'  => ['fa-file-image-o',   'warning', 'GIF'],
        'zip'  => ['fa-file-archive-o', 'default', 'ZIP'],
        'rar'  => ['fa-file-archive-o', 'default', 'RAR'],
    ];
    $info = $map[$ext] ?? ['fa-file-o', 'default', strtoupper($ext ?: 'FILE')];
    $name = basename($path);
    $downloadable = in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'], true);
@endphp
<a href="{{ asset('storage/' . $path) }}" target="_blank"
   class="label label-{{ $info[1] }}"
   style="display:inline-block;padding:6px 10px;font-size:12px;font-weight:normal;text-decoration:none;border-radius:4px;box-shadow:0 1px 2px rgba(0,0,0,.2);"
   title="{{ $name }}">
    <i class="fa {{ $info[0] }}"></i> Lihat {{ $info[2] }}
</a>
@if($downloadable)
<a href="{{ asset('storage/' . $path) }}" download="{{ $name }}"
   class="label label-default"
   style="display:inline-block;margin-left:4px;padding:6px 10px;font-size:12px;font-weight:normal;text-decoration:none;border-radius:4px;box-shadow:0 1px 2px rgba(0,0,0,.2);"
   title="Download {{ $name }}">
    <i class="fa fa-download"></i> Download
</a>
@endif
