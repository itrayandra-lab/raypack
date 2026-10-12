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
@endphp
<a href="{{ asset('storage/' . $path) }}" target="_blank"
   class="label label-{{ $info[1] }}"
   style="display:inline-block;padding:6px 10px;font-size:12px;font-weight:normal;text-decoration:none;border-radius:4px;box-shadow:0 1px 2px rgba(0,0,0,.2);"
   title="{{ $name }}">
    <i class="fa {{ $info[0] }}"></i> Lihat {{ $info[2] }}
</a>
