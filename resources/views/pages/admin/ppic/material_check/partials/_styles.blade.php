@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container { width: 100% !important; }
        .select2-container .select2-selection--single { height: 34px; border: 1px solid #d2d6de; }
        .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 32px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 32px; }

        /* Progress Tree Styles */
        .pr-progress-tree { position: relative; padding: 10px 0; }
        .pr-progress-step { display: flex; align-items: flex-start; margin-bottom: 0; position: relative; }
        .pr-progress-step:not(:last-child)::after { content: ''; position: absolute; left: 19px; top: 40px; width: 2px; height: calc(100% - 10px); background: #ddd; z-index: 0; }
        .pr-progress-step.done:not(:last-child)::after { background: #00a65a; }
        .pr-progress-step.pending:not(:last-child)::after { background: #ddd; }
        .pr-progress-step.rejected:not(:last-child)::after { background: #dd4b39; }
        .pr-progress-step.warning:not(:last-child)::after { background: #f39c12; }

        .pr-step-icon { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; z-index: 1; border: 2px solid #ddd; background: #fff; color: #aaa; }
        .pr-progress-step.done .pr-step-icon { background: #00a65a; border-color: #00a65a; color: #fff; }
        .pr-progress-step.pending .pr-step-icon { background: #fff; border-color: #ddd; color: #aaa; }
        .pr-progress-step.rejected .pr-step-icon { background: #dd4b39; border-color: #dd4b39; color: #fff; }
        .pr-progress-step.warning .pr-step-icon { background: #f39c12; border-color: #f39c12; color: #fff; }

        .pr-step-content { margin-left: 14px; padding-bottom: 24px; flex: 1; }
        .pr-step-content .step-title { font-weight: 600; font-size: 14px; margin: 0 0 2px; }
        .pr-step-content .step-subtitle { font-size: 12px; color: #555; margin: 0 0 2px; }
        .pr-step-content .step-detail { font-size: 11px; color: #888; margin: 0; }

        .pr-step-batches { margin-top: 6px; }
        .pr-step-batches .batch-item { display: inline-block; background: #f4f4f4; border: 1px solid #ddd; border-radius: 3px; padding: 2px 8px; font-size: 11px; margin: 2px 2px 0 0; }
        .batch-item.Release { background: #dff0d8; border-color: #3c763d; color: #3c763d; }
        .batch-item.Check-QC { background: #d9edf7; border-color: #31708f; color: #31708f; }
        .batch-item.Tolak { background: #f2dede; border-color: #a94442; color: #a94442; }
        .batch-item.Karantina { background: #fcf8e3; border-color: #8a6d3b; color: #8a6d3b; }

        /* Status Filter Bar */
        .status-nav-wrapper { overflow-x: auto; padding-bottom: 10px; margin-bottom: 10px; }
        .status-nav-wrapper::-webkit-scrollbar { display: none; }
        .status-nav { display: flex; list-style: none; padding: 0; margin: 0; gap: 12px; min-width: max-content; }
        .status-item { flex: 1; }
        .status-link { display: flex; align-items: center; padding: 10px 15px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; text-decoration: none !important; transition: all 0.2s ease-in-out; }
        .status-link:hover { background: #fcfcfc; border-color: #ccc; }
        .status-link.active { border-color: #337ab7; background: #f4f8fb; border-width: 2px; }
        .status-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-right: 12px; color: #fff; font-size: 14px; flex-shrink: 0; }
        .bg-gray { background-color: #808b96; }
        .bg-secondary { background-color: #6c757d; }
        .bg-warning { background-color: #f39c12; }
        .bg-success { background-color: #27ae60; }
        .status-info { display: flex; flex-direction: column; }
        .status-label { font-size: 11px; color: #888; font-weight: 600; text-transform: uppercase; line-height: 1; margin-bottom: 4px; }
        .status-count { font-size: 16px; font-weight: 700; color: #333; line-height: 1; }
        .status-link.active .status-label { color: #337ab7; }
    </style>

@endpush
