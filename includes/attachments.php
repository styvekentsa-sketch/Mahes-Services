<?php

declare(strict_types=1);

/**
 * Responsive attachment gallery shared by the admin booking page and the
 * operator dashboard.
 *
 * Images show as a tidy grid of thumbnails (click = full-size viewer);
 * PDFs / Word files show as file cards. If an image cannot be loaded the
 * tile quietly falls back to a file card instead of a broken-image icon.
 *
 * @param array<int, array<string, mixed>> $attachments rows from Booking::getAttachments()
 * @param string $downloadBase relative URL of download.php (differs per folder)
 * @param bool $anonymize show neutral labels ("Photo 1") instead of the client's file names — used on the operator dashboard
 */
function mahe_render_attachments(array $attachments, string $downloadBase, bool $anonymize = false): void
{
    if (!$attachments) {
        return;
    }

    static $assetsPrinted = false;
    ?>
    <?php if (!$assetsPrinted): $assetsPrinted = true; ?>
    <style>
      .att-title{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700;color:#1D2733;margin:18px 0 10px;}
      .att-title span{background:#eef1f6;color:#4b5563;border-radius:100px;font-size:11px;font-weight:600;padding:1px 9px;}
      .att-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;}
      .att-item{display:flex;flex-direction:column;min-width:0;background:#fff;border:1px solid #e6e8ec;border-radius:12px;overflow:hidden;text-decoration:none;color:inherit;transition:box-shadow .15s,transform .15s;}
      .att-item:hover{box-shadow:0 6px 18px rgba(26,43,72,.12);transform:translateY(-1px);}
      .att-thumb{position:relative;width:100%;aspect-ratio:4/3;background:#f3f4f7;overflow:hidden;display:flex;align-items:center;justify-content:center;}
      .att-thumb img{width:100%;height:100%;object-fit:cover;display:block;}
      .att-fileicon{display:none;flex-direction:column;align-items:center;gap:4px;color:#6b7280;font-size:11px;font-weight:700;letter-spacing:.04em;}
      .att-fileicon b{display:flex;align-items:center;justify-content:center;width:44px;height:52px;border-radius:8px;background:#fff;border:1px solid #d9dde4;color:#1A2B48;font-size:11px;}
      .att-thumb.is-file .att-fileicon,.att-thumb.failed .att-fileicon{display:flex;}
      .att-thumb.failed img{display:none;}
      .att-meta{padding:8px 10px 10px;min-width:0;}
      .att-name{font-size:12px;font-weight:600;color:#1D2733;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
      .att-sub{font-size:11px;color:#6b7280;margin-top:2px;}
      .att-lightbox{position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.88);display:none;align-items:center;justify-content:center;flex-direction:column;padding:16px;}
      .att-lightbox.open{display:flex;}
      .att-lightbox img{max-width:100%;max-height:calc(100vh - 110px);border-radius:10px;background:#fff;box-shadow:0 10px 40px rgba(0,0,0,.4);}
      .att-lightbar{display:flex;align-items:center;gap:10px;margin-top:14px;max-width:100%;}
      .att-lightbar span{color:#e5e7eb;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:60vw;}
      .att-lightbar a,.att-lightbar button{background:#fff;color:#1A2B48;border:0;border-radius:8px;padding:8px 14px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;margin:0;}
      @media (max-width:480px){.att-grid{grid-template-columns:repeat(2,1fr);gap:10px;}}
    </style>
    <?php endif; ?>

    <div class="att-title">Attachments <span><?= count($attachments) ?></span></div>
    <div class="att-grid">
    <?php $photoN = 0; $docN = 0; foreach ($attachments as $att):
        $ext = strtolower(pathinfo((string) $att['original_name'], PATHINFO_EXTENSION));
        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
        $url = $downloadBase . '?type=booking_attachment&id=' . (int) $att['id'];
        $label = (string) $att['original_name'];
        if ($anonymize) {
            $label = $isImage ? 'Photo ' . (++$photoN) : 'Document ' . (++$docN);
        }
        $kb = max(1, (int) round(((int) $att['size_bytes']) / 1024));
        $size = $kb >= 1024 ? number_format($kb / 1024, 1) . ' MB' : $kb . ' KB';
        ?>
      <a class="att-item" href="<?= mahe_e($url) ?>" target="_blank" rel="noopener"
         <?= $isImage ? 'data-att-view="' . mahe_e($url) . '" data-att-name="' . mahe_e($label) . '"' : '' ?>>
        <div class="att-thumb<?= $isImage ? '' : ' is-file' ?>">
          <?php if ($isImage): ?>
            <img src="<?= mahe_e($url) ?>" alt="<?= mahe_e($label) ?>" loading="lazy"
                 onerror="this.parentNode.classList.add('failed')">
          <?php endif; ?>
          <div class="att-fileicon"><b><?= mahe_e(strtoupper($ext ?: 'FILE')) ?></b><?= $isImage ? 'Preview unavailable' : 'Open file' ?></div>
        </div>
        <div class="att-meta">
          <div class="att-name" title="<?= mahe_e($label) ?>"><?= mahe_e($label) ?></div>
          <div class="att-sub"><?= mahe_e($size) ?><?= $isImage ? ' · Tap to enlarge' : ' · Download' ?></div>
        </div>
      </a>
    <?php endforeach; ?>
    </div>

    <?php if (!empty($assetsPrinted) && empty($GLOBALS['mahe_att_js'])): $GLOBALS['mahe_att_js'] = true; ?>
    <div class="att-lightbox" id="attLightbox" role="dialog" aria-modal="true" aria-label="Image preview">
      <img id="attLightboxImg" src="" alt="">
      <div class="att-lightbar">
        <span id="attLightboxName"></span>
        <a id="attLightboxOpen" href="#" target="_blank" rel="noopener">Open original</a>
        <button type="button" id="attLightboxClose">Close</button>
      </div>
    </div>
    <script>
      (function () {
        var box = document.getElementById('attLightbox');
        if (!box) return;
        var img = document.getElementById('attLightboxImg');
        var name = document.getElementById('attLightboxName');
        var open = document.getElementById('attLightboxOpen');
        function close() { box.classList.remove('open'); img.src = ''; }
        document.addEventListener('click', function (e) {
          var item = e.target.closest ? e.target.closest('[data-att-view]') : null;
          if (item && !item.querySelector('.att-thumb.failed')) {
            e.preventDefault();
            img.src = item.getAttribute('data-att-view');
            name.textContent = item.getAttribute('data-att-name') || '';
            open.href = item.getAttribute('data-att-view');
            box.classList.add('open');
            return;
          }
          if (e.target === box || e.target.id === 'attLightboxClose') close();
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
      })();
    </script>
    <?php endif; ?>
    <?php
}
