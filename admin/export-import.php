<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

Auth::require();
set_time_limit(180);

// ── EXPORT ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export'])) {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');
    $exportType = $_POST['export_type'] ?? 'all';
    $format     = $_POST['export_format'] ?? 'wxr';
    $filename   = 'export_posts_'.date('Ymd_His');

    $types = [];
    if (in_array($exportType, ['all','posts'])) $types[] = 'post';
    if (in_array($exportType, ['all','pages'])) $types[] = 'page';

    $posts = [];
    if (!empty($types)) {
        $placeholders = implode(',', array_fill(0, count($types), '?'));
        $posts = db()->query(
            "SELECT p.*,u.username as author_username FROM posts p
             LEFT JOIN users u ON p.author_id=u.id WHERE p.type IN ($placeholders)",
            $types
        );
        foreach ($posts as &$post) {
            $post['categories'] = db()->query(
                "SELECT c.name,c.slug FROM categories c
                 JOIN post_categories pc ON c.id=pc.category_id WHERE pc.post_id=?",
                [$post['id']]
            );
            $post['tags'] = db()->query(
                "SELECT t.name,t.slug FROM tags t
                 JOIN post_tags pt ON t.id=pt.tag_id WHERE pt.post_id=?",
                [$post['id']]
            );
        }
        unset($post);
    }

    if ($format === 'wxr') {
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.$filename.'.xml"');
        $siteUrl  = SITE_URL;
        $siteName = getSetting('site_name', SITE_NAME);
        $pubDate  = date('D, d M Y H:i:s +0000');
        echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        echo '<rss version="2.0" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:wfw="http://wellformedweb.org/CommentAPI/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:wp="http://wordpress.org/export/1.2/">'."\n";
        echo '<channel>'."\n";
        echo '  <title>'.htmlspecialchars($siteName,ENT_XML1,'UTF-8').'</title>'."\n";
        echo '  <link>'.htmlspecialchars($siteUrl,ENT_XML1,'UTF-8').'</link>'."\n";
        echo '  <pubDate>'.$pubDate.'</pubDate>'."\n";
        echo '  <wp:wxr_version>1.2</wp:wxr_version>'."\n";
        echo '  <wp:base_site_url>'.htmlspecialchars($siteUrl,ENT_XML1,'UTF-8').'</wp:base_site_url>'."\n";
        echo '  <wp:base_blog_url>'.htmlspecialchars($siteUrl,ENT_XML1,'UTF-8').'</wp:base_blog_url>'."\n";
        foreach (db()->query("SELECT * FROM categories") as $cat) {
            echo '  <wp:category><wp:term_id>'.(int)$cat['id'].'</wp:term_id><wp:category_nicename><![CDATA['.($cat['slug']??'').']]></wp:category_nicename><wp:cat_name><![CDATA['.($cat['name']??'').']]></wp:cat_name></wp:category>'."\n";
        }
        foreach (db()->query("SELECT * FROM tags") as $tag) {
            echo '  <wp:tag><wp:term_id>'.(int)$tag['id'].'</wp:term_id><wp:tag_slug><![CDATA['.($tag['slug']??'').']]></wp:tag_slug><wp:tag_name><![CDATA['.($tag['name']??'').']]></wp:tag_name></wp:tag>'."\n";
        }
        foreach ($posts as $post) {
            $pd = !empty($post['published_at']) ? date('D, d M Y H:i:s +0000',strtotime($post['published_at'])) : $pubDate;
            $st = ($post['status']==='published') ? 'publish' : ($post['status']??'draft');
            echo '  <item>'."\n";
            echo '    <title><![CDATA['.($post['title']??'').']]></title>'."\n";
            echo '    <link>'.htmlspecialchars($siteUrl.'/'.($post['slug']??''),ENT_XML1,'UTF-8').'</link>'."\n";
            echo '    <pubDate>'.$pd.'</pubDate>'."\n";
            echo '    <dc:creator><![CDATA['.($post['author_username']??'').']]></dc:creator>'."\n";
            echo '    <content:encoded><![CDATA['.($post['content']??'').']]></content:encoded>'."\n";
            echo '    <excerpt:encoded><![CDATA['.($post['excerpt']??'').']]></excerpt:encoded>'."\n";
            echo '    <wp:post_id>'.(int)$post['id'].'</wp:post_id>'."\n";
            echo '    <wp:post_date><![CDATA['.($post['published_at']??'').']]></wp:post_date>'."\n";
            echo '    <wp:post_name><![CDATA['.($post['slug']??'').']]></wp:post_name>'."\n";
            echo '    <wp:status><![CDATA['.$st.']]></wp:status>'."\n";
            echo '    <wp:post_type><![CDATA['.($post['type']??'post').']]></wp:post_type>'."\n";
            foreach ($post['categories'] as $cat) echo '    <category domain="category" nicename="'.htmlspecialchars($cat['slug'],ENT_XML1,'UTF-8').'"><![CDATA['.$cat['name'].']]></category>'."\n";
            foreach ($post['tags']       as $tag) echo '    <category domain="post_tag" nicename="'.htmlspecialchars($tag['slug'],ENT_XML1,'UTF-8').'"><![CDATA['.$tag['name'].']]></category>'."\n";
            if (!empty($post['featured_image'])) echo '    <wp:postmeta><wp:meta_key><![CDATA[_thumbnail_id]]></wp:meta_key><wp:meta_value><![CDATA['.(int)$post['featured_image'].']]></wp:meta_value></wp:postmeta>'."\n";
            if (!empty($post['meta_title'])) echo '    <wp:postmeta><wp:meta_key><![CDATA[_yoast_wpseo_title]]></wp:meta_key><wp:meta_value><![CDATA['.($post['meta_title']).']]></wp:meta_value></wp:postmeta>'."\n";
            if (!empty($post['meta_desc'])) echo '    <wp:postmeta><wp:meta_key><![CDATA[_yoast_wpseo_metadesc]]></wp:meta_key><wp:meta_value><![CDATA['.($post['meta_desc']).']]></wp:meta_value></wp:postmeta>'."\n";
            echo '  </item>'."\n";
        }
        echo '</channel>'."\n".'</rss>'."\n";
        exit;
    }

    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.$filename.'.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output','w');
        fputcsv($out,['id','title','slug','type','status','author','categories','tags','excerpt','published_at','meta_title','meta_desc','content']);
        foreach ($posts as $post) {
            fputcsv($out,[
                $post['id'],
                $post['title']??'', $post['slug']??'', $post['type']??'post',
                ($post['status']==='published')?'publish':($post['status']??'draft'),
                $post['author_username']??'',
                implode('|',array_column($post['categories'],'name')),
                implode('|',array_column($post['tags'],'name')),
                $post['excerpt']??'', $post['published_at']??'',
                $post['meta_title']??'', $post['meta_desc']??'', $post['content']??'',
            ]);
        }
        fclose($out);
        exit;
    }
}

// ── IMPORT – AJAX végpont hívja az api/import.php-t ──────
// Az import form AJAX-szal küld, nem sima POST-tal,
// így nincs redirect/header probléma!

// ── OLDAL ─────────────────────────────────────────────────
$pageTitle = 'Export / Import';
require_once __DIR__ . '/layout/header.php';
?>

<div class="page-header"><h2>Export / Import</h2></div>

<div id="importResultPanel" style="display:none;"></div>

<div class="export-import-grid" id="mainGrid">
    <!-- EXPORT -->
    <div class="export-box">
        <div class="ei-header"><span class="ei-icon">📤</span><div><h3>Export</h3><p>Tartalmak exportálása.</p></div></div>
        <form method="POST">
            <?= csrfField() ?>
            <div class="form-group">
                <label>Mit exportálj?</label>
                <div class="export-type-grid">
                    <?php foreach(['all'=>['📦','Minden'],'posts'=>['📝','Bejegyzések'],'pages'=>['📄','Oldalak']] as $k=>[$ic,$lb]): ?>
                        <label class="export-type-item">
                            <input type="radio" name="export_type" value="<?= $k ?>" <?= $k==='all'?'checked':'' ?>>
                            <span class="export-type-icon"><?= $ic ?></span>
                            <span class="export-type-label"><?= $lb ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="form-group">
                <label>Formátum</label>
                <div style="display:flex;gap:16px;flex-wrap:wrap;">
                    <label class="checkbox-label"><input type="radio" name="export_format" value="wxr" checked> 🌐 WordPress XML <span class="help-text" style="margin:0;">(WXR)</span></label>
                    <label class="checkbox-label"><input type="radio" name="export_format" value="csv"> 📊 CSV <span class="help-text" style="margin:0;">(Excel)</span></label>
                </div>
            </div>
            <button type="submit" name="export" value="1" class="btn btn-primary btn-full">📤 Exportálás</button>
        </form>
    </div>

    <!-- IMPORT -->
    <div class="import-box">
        <div class="ei-header"><span class="ei-icon">📥</span><div><h3>Import</h3><p>JSON vagy WordPress XML fájlból.</p></div></div>
        <form id="importForm" enctype="multipart/form-data">
            <?= csrfField() ?>
            <div class="form-group">
                <label>Import fájl (.json vagy .xml)</label>
                <div class="file-drop-zone" id="fileDropZone">
                    <div class="file-drop-inner" id="fileDropInner">
                        <div class="file-drop-icon">📂</div>
                        <div class="file-drop-text">Húzd ide vagy <label for="importFile" class="upload-link">böngéssz</label></div>
                        <div class="file-drop-hint">JSON vagy WordPress WXR (.xml)</div>
                    </div>
                    <input type="file" name="import_file" id="importFile" accept=".json,.xml" style="display:none;">
                </div>
                <div class="file-selected" id="fileSelected" style="display:none;"></div>
            </div>
            <div class="form-group" id="typeInfoWrap" style="display:none;">
                <div id="typeInfo" style="font-size:13px;padding:8px 12px;background:#e8f0fb;border-radius:4px;color:#2271b1;"></div>
            </div>
            <div class="form-group">
                <label>Ütközés esetén</label>
                <select name="import_mode">
                    <option value="skip">Kihagyás (meglévők megmaradnak)</option>
                    <option value="overwrite">Felülírás (meglévők frissülnek)</option>
                </select>
            </div>
            <div class="import-warning">⚠️ <strong>Figyelem!</strong> Képimportnál a szerver letölti a képeket – ez eltarthat.</div>
            <button type="button" class="btn btn-primary btn-full" id="importBtn" disabled onclick="doImport()">📥 Import indítása</button>
            <div id="importProgress" style="display:none;margin-top:12px;">
                <div style="background:#e0e0e0;border-radius:4px;height:8px;overflow:hidden;">
                    <div id="importProgressBar" style="height:8px;background:#2271b1;width:10%;transition:width 0.5s;"></div>
                </div>
                <div id="importProgressText" style="font-size:13px;color:#666;margin-top:6px;text-align:center;">⏳ Feldolgozás...</div>
            </div>
        </form>
    </div>
</div>

<script>
const IMPORT_API = '<?= SITE_URL ?>/api/import.php';
const CSRF_TOKEN = document.querySelector('[name=csrf_token]').value;
const ADMIN_URL  = '<?= ADMIN_URL ?>';

const zone=document.getElementById('fileDropZone'),
      inp=document.getElementById('importFile'),
      btn=document.getElementById('importBtn'),
      sel=document.getElementById('fileSelected'),
      tiw=document.getElementById('typeInfoWrap'),
      ti=document.getElementById('typeInfo');

zone.addEventListener('dragover',e=>{e.preventDefault();zone.classList.add('drag-over');});
zone.addEventListener('dragleave',()=>zone.classList.remove('drag-over'));
zone.addEventListener('drop',e=>{e.preventDefault();zone.classList.remove('drag-over');if(e.dataTransfer.files.length)pick(e.dataTransfer.files[0]);});
inp.addEventListener('change',function(){if(this.files[0])pick(this.files[0]);});

function pick(f){
    const ext=f.name.split('.').pop().toLowerCase();
    if(!['json','xml'].includes(ext)){alert('Csak .json vagy .xml!');return;}
    const dt=new DataTransfer();dt.items.add(f);inp.files=dt.files;
    sel.style.display='flex';
    sel.innerHTML=`<span class="file-icon">${ext==='xml'?'📋':'📄'}</span><span class="file-name">${f.name}</span><span class="file-size">(${(f.size/1024).toFixed(1)} KB)</span><button type="button" class="file-remove" id="fr">✕</button>`;
    document.getElementById('fileDropInner').style.display='none';
    btn.disabled=false;
    tiw.style.display='block';
    ti.innerHTML=ext==='xml'
        ? '🌐 <strong>WordPress WXR import</strong> – bejegyzések + képek letöltése'
        : '📦 <strong>CMS JSON import</strong> – saját export visszaállítása';
    document.getElementById('fr').addEventListener('click',()=>{
        inp.value='';sel.style.display='none';
        document.getElementById('fileDropInner').style.display='flex';
        tiw.style.display='none';btn.disabled=true;
    });
}

function doImport(){
    const mode=document.querySelector('[name=import_mode]').value;
    if(mode==='overwrite'&&!confirm('Felülírás módban a meglévő adatok módosulnak!')) return;
    if(!inp.files[0]){alert('Válassz fájlt!');return;}

    btn.disabled=true;
    btn.textContent='⏳ Feldolgozás...';
    document.getElementById('importProgress').style.display='block';

    // Progressz animáció
    let pct=10;
    const prog=document.getElementById('importProgressBar');
    const progTxt=document.getElementById('importProgressText');
    const ticker=setInterval(()=>{
        pct=Math.min(pct+5,85);
        prog.style.width=pct+'%';
    },1500);

    const fd=new FormData(document.getElementById('importForm'));
    fd.set('csrf_token', CSRF_TOKEN);

    fetch(IMPORT_API,{method:'POST',body:fd})
    .then(r=>{
        clearInterval(ticker);
        prog.style.width='95%';
        if(!r.ok) throw new Error('HTTP '+r.status+' – ellenőrizd hogy létezik-e az api/import.php fájl!');
        return r.json();
    })
    .then(data=>{
        prog.style.width='100%';
        setTimeout(()=>document.getElementById('importProgress').style.display='none',500);
        btn.disabled=false;
        btn.textContent='📥 Import indítása';

        if(!data.success){
            showResult(`<div class="alert" style="background:#fff0f0;border:1px solid #f44;padding:16px;border-radius:8px;margin-bottom:16px;">❌ Import hiba: ${data.error||'Ismeretlen hiba'}</div>`);
            return;
        }

        const labels={posts:'Bejegyzés',pages:'Oldal',categories:'Kategória',tags:'Cimke',images:'Kép',comments:'Hozzászólás'};
        const total=Object.values(data.counts||{}).reduce((a,b)=>a+b,0);
        let html='<div class="import-success"><div class="import-success-icon">✅</div><h3>Import sikeresen befejezve!</h3>';
        if(data.site_url) html+=`<p>Forrás: <strong>${data.site_url}</strong></p>`;
        if(total===0){
            html+='<div class="import-warning" style="margin-top:12px;">⚠️ Nem importálódott semmi – a bejegyzések már léteznek. Használj „Felülírás" módot!</div>';
        } else {
            html+='<div class="import-counts">';
            for(const[k,v] of Object.entries(data.counts||{})){
                if(v<=0) continue;
                html+=`<div class="import-count-item"><span class="count-number">${v}</span><span class="count-label">${labels[k]||k}</span></div>`;
            }
            html+='</div>';
        }
        html+=`<div style="display:flex;gap:8px;margin-top:16px;">
            <a href="${ADMIN_URL}/posts.php" class="btn btn-primary">→ Bejegyzések</a>
            <a href="${ADMIN_URL}/media.php" class="btn btn-secondary">🖼️ Médiatár</a>
            <button type="button" class="btn btn-secondary" onclick="resetImport()">← Vissza</button>
        </div></div>`;
        showResult(html);
        document.getElementById('mainGrid').style.display='none';
    })
    .catch(err=>{
        clearInterval(ticker);
        document.getElementById('importProgress').style.display='none';
        btn.disabled=false;
        btn.textContent='📥 Import indítása';
        showResult(`<div class="alert" style="background:#fff0f0;border:1px solid #f44;padding:16px;border-radius:8px;margin-bottom:16px;">❌ ${err.message}</div>`);
    });
}

function showResult(html){
    const el=document.getElementById('importResultPanel');
    el.innerHTML=html;
    el.style.display='block';
    el.scrollIntoView({behavior:'smooth'});
}

function resetImport(){
    document.getElementById('importResultPanel').style.display='none';
    document.getElementById('mainGrid').style.display='';
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
