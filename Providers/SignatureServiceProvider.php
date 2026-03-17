<?php

namespace Modules\HexawebSignature\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class SignatureServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadRoutesFrom(__DIR__ . '/../Http/routes.php');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'hexawebsignature');

        $this->registerMigration();
        $this->registerHooks();
    }

    public function register() {}

    private function registerMigration()
    {
        try {
            if (!Schema::hasTable('user_signatures')) {
                Schema::create('user_signatures', function ($table) {
                    $table->increments('id');
                    $table->unsignedInteger('user_id');
                    $table->string('name', 255);
                    $table->longText('content');
                    $table->tinyInteger('is_default')->default(0);
                    $table->integer('sort_order')->default(0);
                    $table->timestamp('created_at')->nullable();
                    $table->timestamp('updated_at')->nullable();
                    $table->index('user_id');
                });
            }
        } catch (\Exception $e) {
            // Silent
        }
    }

    private function registerHooks()
    {
        // ── Manage menu links ─────────────────────────────────────────
        \Eventy::addAction('menu.manage.append', function () {
            $user = auth()->user();
            if (!$user) return;

            $activeMy  = request()->is('hexaweb/signature/my*')              ? ' class="active"' : '';
            $activeMb  = request()->is('hexaweb/signature/mailbox-defaults*') ? ' class="active"' : '';

            echo '<li' . $activeMy  . '><a href="' . url('/hexaweb/signature/my')               . '"><i class="glyphicon glyphicon-pencil"></i> My Signatures</a></li>';
            if ($user->isAdmin()) {
                echo '<li' . $activeMb . '><a href="' . url('/hexaweb/signature/mailbox-defaults') . '"><i class="glyphicon glyphicon-inbox"></i> Signature Defaults</a></li>';
            }
        }, 25);

        // ── Inject signature toolbar into reply form ──────────────────
        \Eventy::addAction('reply_form.after', function ($conversation) {
            $user = auth()->user();
            if (!$user) return;

            $mailboxId = $conversation->mailbox_id ?? null;
            $listUrl   = url('/hexaweb/signature/list');
            $setDefUrl = url('/hexaweb/signature/set-default');
            $manageUrl = url('/hexaweb/signature/my');
            $csrfToken = csrf_token();

            // Mailbox default signature id (if set)
            $mailboxDefaultSigId = $mailboxId ? (\Option::get('signature.mailbox_default.' . $mailboxId, null)) : null;

            ?>
<div id="hbt-sig-wrap" style="margin-top:8px;border-top:1px solid #e8e0f5;padding-top:8px;">
  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
    <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#8e59c3;">
      <i class="glyphicon glyphicon-pencil" style="font-size:10px;"></i> Signature
    </span>
    <select id="hbt-sig-select" class="form-control input-sm" style="width:auto;max-width:220px;font-size:12px;">
      <option value="">— None —</option>
    </select>
    <button type="button" id="hbt-sig-insert-btn" class="btn btn-xs btn-default" title="Insert signature into reply" style="display:none;">
      <i class="glyphicon glyphicon-plus"></i> Insert
    </button>
    <button type="button" id="hbt-sig-remove-btn" class="btn btn-xs btn-default" title="Remove signature from reply" style="display:none;">
      <i class="glyphicon glyphicon-remove"></i> Remove
    </button>
    <a href="<?php echo $manageUrl; ?>" target="_blank" style="font-size:11px;color:#aaa;margin-left:4px;">
      Manage <i class="glyphicon glyphicon-new-window" style="font-size:9px;"></i>
    </a>
  </div>
</div>
<script type="text/x-hbt-data" id="hbt-sig-config"><?php echo json_encode([
    'listUrl'           => $listUrl,
    'setDefUrl'         => $setDefUrl,
    'csrfToken'         => $csrfToken,
    'mailboxDefaultId'  => $mailboxDefaultSigId ? (int)$mailboxDefaultSigId : null,
]); ?></script>
<?php
        }, 30, 1);

        // ── JavaScript ────────────────────────────────────────────────
        \Eventy::addAction('javascript', function () {
            ?>
// ── HexawebSignature ──
(function() {
if (window._hbtSigBound) return;
window._hbtSigBound = true;

var _hbtSigCfgEl = document.getElementById('hbt-sig-config');
if (!_hbtSigCfgEl) return;
var _hbtSigCfg = JSON.parse(_hbtSigCfgEl.textContent || _hbtSigCfgEl.innerHTML || '{}');

var _hbtSigs = [];       // loaded signatures
var _hbtSigActive = null; // currently inserted signature id (or null)

// ── Load signatures via AJAX ──
function hbtSigLoad() {
    jQuery.get(_hbtSigCfg.listUrl, function(data) {
        _hbtSigs = data || [];
        var $sel = jQuery('#hbt-sig-select');
        if (!$sel.length) return;

        $sel.find('option:not([value=""])').remove();
        var defaultId = null;

        jQuery.each(_hbtSigs, function(i, sig) {
            var opt = jQuery('<option>').val(sig.id).text(sig.name);
            if (sig.is_default) {
                opt.attr('data-is-default', '1');
            }
            $sel.append(opt);
            if (sig.is_default && defaultId === null) defaultId = sig.id;
        });

        // Mailbox default takes precedence over user default if set
        var preferredId = _hbtSigCfg.mailboxDefaultId || defaultId;
        if (preferredId) {
            $sel.val(preferredId);
        }

        // Show/hide buttons based on whether a signature is selected
        hbtSigUpdateButtons();

        // Auto-insert if there's a preferred signature and editor is empty
        if (preferredId) {
            // Wait briefly for Summernote to init
            setTimeout(function() {
                var $b = jQuery('#body');
                var current = '';
                if ($b.length && $b.data('summernote')) {
                    current = $b.summernote('code') || '';
                } else {
                    current = $b.val() || '';
                }
                // Only auto-insert if editor is empty or has only whitespace/empty tags
                var stripped = current.replace(/<[^>]+>/g, '').replace(/&nbsp;/g, '').trim();
                if (!stripped) {
                    hbtSigInsert(preferredId);
                }
            }, 800);
        }
    });
}

// ── Find signature data by id ──
function hbtSigById(id) {
    for (var i = 0; i < _hbtSigs.length; i++) {
        if (_hbtSigs[i].id == id) return _hbtSigs[i];
    }
    return null;
}

// ── Insert signature into editor ──
function hbtSigInsert(id) {
    var sig = hbtSigById(id);
    if (!sig) return;

    var sigHtml = '<div id="hbt-signature-block" style="border-top:1px solid #ddd;margin-top:16px;padding-top:12px;color:#555;">' + sig.content + '</div>';

    var $b = jQuery('#body');
    if ($b.length && $b.data('summernote')) {
        var current = $b.summernote('code') || '';
        // Remove any existing signature block
        current = hbtSigStripBlock(current);
        $b.summernote('code', current + sigHtml);
    } else {
        var cur = $b.val() || '';
        $b.val(cur + '\n\n-- \n' + jQuery('<div>').html(sig.content).text());
    }

    _hbtSigActive = id;
    hbtSigUpdateButtons();
}

// ── Remove signature block from editor ──
function hbtSigRemove() {
    var $b = jQuery('#body');
    if ($b.length && $b.data('summernote')) {
        var current = $b.summernote('code') || '';
        $b.summernote('code', hbtSigStripBlock(current));
    }
    _hbtSigActive = null;
    hbtSigUpdateButtons();
}

// ── Strip the signature block from HTML string ──
function hbtSigStripBlock(html) {
    return html.replace(/<(?:div|p)[^>]*id=["']hbt-signature-block["'][^>]*>[\s\S]*?(?:<\/(?:div|p)>)?/gi, '').trim();
}

// ── Show/hide buttons ──
function hbtSigUpdateButtons() {
    var hasSig = jQuery('#hbt-sig-select').val() !== '';
    jQuery('#hbt-sig-insert-btn').toggle(hasSig);
    jQuery('#hbt-sig-remove-btn').toggle(_hbtSigActive !== null);
}

// ── Select change ──
jQuery(document).on('change', '#hbt-sig-select', function() {
    hbtSigUpdateButtons();
});

// ── Insert button ──
jQuery(document).on('click', '#hbt-sig-insert-btn', function() {
    var id = jQuery('#hbt-sig-select').val();
    if (id) hbtSigInsert(id);
});

// ── Remove button ──
jQuery(document).on('click', '#hbt-sig-remove-btn', function() {
    hbtSigRemove();
});

// ── Init ──
hbtSigLoad();

})();
            <?php
        }, 25);
    }
}
