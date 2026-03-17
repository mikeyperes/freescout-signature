@extends('layouts.app')

@section('title', 'My Signatures')

@section('stylesheets')
    @parent
    <link href="{{ asset('js/summernote/summernote.css') }}" rel="stylesheet">
    <style>
        .hbt-sig-card { border:1px solid #ddd; border-radius:6px; padding:16px; background:#fff; margin-bottom:12px; }
        .hbt-sig-card.hbt-sig-default { border-color:#8e59c3; }
        .hbt-sig-preview { border:1px solid #eee; border-radius:4px; padding:10px 14px; background:#fafafa; font-size:13px; min-height:40px; max-height:150px; overflow:auto; }
        .hbt-sig-form-wrap { border:1px solid #d0bfee; border-radius:6px; padding:20px; background:#faf7ff; margin-bottom:16px; }
        .note-editor { border-radius:0 0 4px 4px !important; }
        .hbt-mode-toggle { display:flex; border:1px solid #ddd; border-radius:4px; overflow:hidden; margin-bottom:8px; width:fit-content; }
        .hbt-mode-btn { border:none; padding:4px 12px; font-size:12px; cursor:pointer; background:#f5f5f5; color:#666; }
        .hbt-mode-btn.active { background:#8e59c3; color:#fff; }
    </style>
@endsection

@section('content')
<div class="container" style="max-width:900px;padding:20px;">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px;">
        <h2 style="margin:0;font-size:22px;color:#333;">
            <i class="glyphicon glyphicon-pencil" style="margin-right:8px;color:#8e59c3;"></i>
            My Signatures
            <small style="font-size:13px;color:#999;margin-left:8px;">Used in reply form</small>
        </h2>
        @if(auth()->user()->isAdmin())
        <a href="{{ url('/hexaweb/signature/mailbox-defaults') }}" class="btn btn-default btn-sm">
            <i class="glyphicon glyphicon-inbox"></i> Mailbox Defaults
        </a>
        @endif
    </div>

    @if(session('flash_success_floating'))
        <div class="alert alert-success">{{ session('flash_success_floating') }}</div>
    @endif
    @if(session('flash_error_floating'))
        <div class="alert alert-danger">{{ session('flash_error_floating') }}</div>
    @endif

    {{-- Existing signatures --}}
    @if($signatures->isEmpty())
        <div class="alert alert-info">
            <i class="glyphicon glyphicon-info-sign"></i>
            No signatures yet. Create your first one below.
        </div>
    @else
        <div style="margin-bottom:24px;">
            @foreach($signatures as $sig)
            <div class="hbt-sig-card{{ $sig->is_default ? ' hbt-sig-default' : '' }}" id="sig-card-{{ $sig->id }}">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;flex-wrap:wrap;gap:8px;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <strong style="font-size:14px;">{{ $sig->name }}</strong>
                        @if($sig->is_default)
                            <span class="label" style="background:#8e59c3;">Default</span>
                        @else
                            <button type="button" class="btn btn-xs btn-default hbt-set-default-btn"
                                data-id="{{ $sig->id }}"
                                title="Set as default signature">
                                Set as Default
                            </button>
                        @endif
                    </div>
                    <div style="display:flex;gap:6px;">
                        <button type="button" class="btn btn-xs btn-default hbt-edit-sig-btn" data-id="{{ $sig->id }}"
                            data-name="{{ e($sig->name) }}" data-content="{{ e($sig->content) }}">
                            <i class="glyphicon glyphicon-pencil"></i> Edit
                        </button>
                        <form method="POST" action="{{ url('/hexaweb/signature/delete') }}"
                              onsubmit="return confirm('Delete this signature?');" style="display:inline;">
                            {{ csrf_field() }}
                            <input type="hidden" name="id" value="{{ $sig->id }}">
                            <button type="submit" class="btn btn-xs btn-danger">
                                <i class="glyphicon glyphicon-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <div class="hbt-sig-preview">{!! $sig->content !!}</div>
            </div>
            @endforeach
        </div>
    @endif

    {{-- Create / Edit form --}}
    <div class="hbt-sig-form-wrap">
        <h4 id="hbt-form-title" style="margin:0 0 16px;font-size:15px;color:#8e59c3;">
            <i class="glyphicon glyphicon-plus-sign"></i> Add New Signature
        </h4>

        <form method="POST" action="{{ url('/hexaweb/signature/save') }}" id="hbt-sig-form">
            {{ csrf_field() }}
            <input type="hidden" name="id" id="hbt-sig-id" value="0">

            <div class="form-group">
                <label style="font-size:13px;font-weight:600;">Signature Name</label>
                <input type="text" name="name" id="hbt-sig-name" class="form-control"
                       placeholder="e.g. Professional, Casual, Short" style="max-width:320px;">
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label style="font-size:13px;font-weight:600;">Content</label>

                {{-- Mode toggle --}}
                <div class="hbt-mode-toggle">
                    <button type="button" class="hbt-mode-btn active" id="hbt-mode-visual">Visual</button>
                    <button type="button" class="hbt-mode-btn" id="hbt-mode-code">HTML</button>
                </div>

                {{-- Visual editor (Summernote) --}}
                <div id="hbt-editor-visual">
                    <div id="hbt-summernote" style="font-size:13px;"></div>
                </div>

                {{-- Code editor --}}
                <div id="hbt-editor-code" style="display:none;">
                    <textarea id="hbt-code-editor" class="form-control" rows="8"
                              style="font-family:monospace;font-size:12px;resize:vertical;"
                              placeholder="Paste HTML signature here..."></textarea>
                </div>

                {{-- Hidden input with actual content --}}
                <textarea name="content" id="hbt-sig-content" style="display:none;"></textarea>
            </div>

            <div style="margin-top:14px;display:flex;gap:8px;align-items:center;">
                <button type="submit" class="btn btn-primary" id="hbt-sig-submit">
                    <i class="glyphicon glyphicon-floppy-disk"></i> Save Signature
                </button>
                <button type="button" class="btn btn-default" id="hbt-sig-cancel" style="display:none;">
                    Cancel
                </button>
            </div>
        </form>
    </div>

    <div class="alert alert-info" style="font-size:13px;">
        <i class="glyphicon glyphicon-info-sign"></i>
        <strong>How it works:</strong> Your default signature is automatically inserted when the reply form opens.
        You can switch signatures using the dropdown in the reply form, or remove it entirely.
        AI-generated content is always placed <em>above</em> your signature.
    </div>

</div>
@endsection

@section('javascripts')
    @parent
    {!! Minify::javascript(array('/js/summernote/summernote.js')) !!}
    <script>
    (function() {
        var _hbtMode = 'visual';
        var _hbtEditorInitialized = false;

        function initSummernote(content) {
            if (_hbtEditorInitialized) {
                jQuery('#hbt-summernote').summernote('code', content || '');
                return;
            }
            jQuery('#hbt-summernote').summernote({
                height: 200,
                toolbar: [
                    ['style',  ['bold','italic','underline','clear']],
                    ['font',   ['strikethrough','superscript','subscript']],
                    ['fontsize', ['fontsize']],
                    ['color',  ['color']],
                    ['para',   ['ul','ol','paragraph']],
                    ['insert', ['link']],
                    ['view',   ['fullscreen','codeview','help']],
                ],
                callbacks: {
                    onChange: function() {
                        syncContent();
                    }
                }
            });
            if (content) {
                jQuery('#hbt-summernote').summernote('code', content);
            }
            _hbtEditorInitialized = true;
        }

        function syncContent() {
            var content;
            if (_hbtMode === 'visual') {
                content = jQuery('#hbt-summernote').summernote('code') || '';
                jQuery('#hbt-code-editor').val(content);
            } else {
                content = jQuery('#hbt-code-editor').val() || '';
            }
            jQuery('#hbt-sig-content').val(content);
        }

        // Init visual editor on load
        jQuery(document).ready(function() {
            initSummernote('');
        });

        // Mode toggle: Visual
        jQuery('#hbt-mode-visual').on('click', function() {
            if (_hbtMode === 'visual') return;
            // Sync code → visual
            var html = jQuery('#hbt-code-editor').val() || '';
            _hbtMode = 'visual';
            jQuery('#hbt-editor-code').hide();
            jQuery('#hbt-editor-visual').show();
            jQuery('#hbt-mode-visual').addClass('active');
            jQuery('#hbt-mode-code').removeClass('active');
            jQuery('#hbt-summernote').summernote('code', html);
        });

        // Mode toggle: HTML
        jQuery('#hbt-mode-code').on('click', function() {
            if (_hbtMode === 'code') return;
            // Sync visual → code
            var html = jQuery('#hbt-summernote').summernote('code') || '';
            _hbtMode = 'code';
            jQuery('#hbt-editor-visual').hide();
            jQuery('#hbt-editor-code').show();
            jQuery('#hbt-mode-code').addClass('active');
            jQuery('#hbt-mode-visual').removeClass('active');
            jQuery('#hbt-code-editor').val(html);
        });

        // Sync before submit
        jQuery('#hbt-sig-form').on('submit', function() {
            syncContent();
        });

        // Edit button
        jQuery(document).on('click', '.hbt-edit-sig-btn', function() {
            var id      = jQuery(this).data('id');
            var name    = jQuery(this).data('name');
            var content = jQuery(this).data('content');

            jQuery('#hbt-sig-id').val(id);
            jQuery('#hbt-sig-name').val(name);
            jQuery('#hbt-form-title').html('<i class="glyphicon glyphicon-pencil"></i> Edit Signature: ' + jQuery('<span>').text(name).html());
            jQuery('#hbt-sig-submit').html('<i class="glyphicon glyphicon-floppy-disk"></i> Update Signature');
            jQuery('#hbt-sig-cancel').show();

            // Load into editor
            if (_hbtMode === 'visual') {
                initSummernote(content);
            } else {
                jQuery('#hbt-code-editor').val(content);
            }
            jQuery('#hbt-sig-content').val(content);

            jQuery('html, body').animate({ scrollTop: jQuery('.hbt-sig-form-wrap').offset().top - 20 }, 300);
        });

        // Cancel edit
        jQuery('#hbt-sig-cancel').on('click', function() {
            jQuery('#hbt-sig-id').val(0);
            jQuery('#hbt-sig-name').val('');
            jQuery('#hbt-form-title').html('<i class="glyphicon glyphicon-plus-sign"></i> Add New Signature');
            jQuery('#hbt-sig-submit').html('<i class="glyphicon glyphicon-floppy-disk"></i> Save Signature');
            jQuery('#hbt-sig-cancel').hide();
            initSummernote('');
        });

        // Set default (AJAX)
        jQuery(document).on('click', '.hbt-set-default-btn', function() {
            var $btn = jQuery(this);
            var id   = $btn.data('id');
            jQuery.post('{{ url('/hexaweb/signature/set-default') }}', {
                _token: '{{ csrf_token() }}',
                id: id
            }, function(r) {
                if (r.status === 'success') {
                    location.reload();
                }
            });
        });
    })();
    </script>
@endsection
