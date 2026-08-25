<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

Auth::require();
set_time_limit(180);
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'error'=>'Csak POST kérés engedélyezett.']);
    exit;
}

Auth::verifyCsrf($_POST['csrf_token'] ?? '');

if (empty($_FILES['import_file']['name']) || $_FILES['import_file']['error'] !== 0) {
    echo json_encode(['success'=>false,'error'=>'Nincs fájl vagy feltöltési hiba: '.($_FILES['import_file']['error']??'?')]);
    exit;
}

$file    = $_FILES['import_file'];
$ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$content = file_get_contents($file['tmp_name']);

if (!in_array($ext, ['json','xml'])) {
    echo json_encode(['success'=>false,'error'=>'Csak .json vagy .xml fájl importálható.']);
    exit;
}

$importMode = $_POST['import_mode'] ?? 'skip';
$counts     = ['posts'=>0,'pages'=>0,'categories'=>0,'tags'=>0,'images'=>0];

// ── cURL letöltés ─────────────────────────────────────────
function fetchUrl(string $url): string {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch,[
            CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20,
            CURLOPT_FOLLOWLOCATION=>true, CURLOPT_SSL_VERIFYPEER=>false,
            CURLOPT_USERAGENT=>'Mozilla/5.0 CMS-Importer/1.0',
        ]);
        $data = curl_exec($ch);
        curl_close($ch);
        return $data ?: '';
    }
    $ctx = stream_context_create(['http'=>['timeout'=>20,'user_agent'=>'Mozilla/5.0'],'ssl'=>['verify_peer'=>false]]);
    return (string)@file_get_contents($url, false, $ctx);
}

// ── Kép letöltése médiatárba ──────────────────────────────
function downloadImage(string $url, string $alt = ''): ?int {
    $filename = basename(parse_url($url, PHP_URL_PATH));
    if (!$filename) return null;

    $existing = db()->queryOne("SELECT id FROM media WHERE original_name=?", [$filename]);
    if ($existing) return (int)$existing['id'];

    $imgData = fetchUrl($url);
    if (strlen($imgData) < 100) return null;

    $tmp = tempnam(sys_get_temp_dir(), 'cms_img_');
    file_put_contents($tmp, $imgData);

    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($tmp);
    $allowed = ['image/jpeg','image/png','image/gif','image/webp','image/svg+xml'];
    if (!in_array($mime, $allowed)) { @unlink($tmp); return null; }

    $info = @getimagesize($tmp);
    $w    = $info[0] ?? null;
    $h    = $info[1] ?? null;

    // UPLOAD_PATH a config.php-ból: C:\xampp\htdocs\weboldal\uploads\
    $base  = rtrim(UPLOAD_PATH, '/\\');
    $ym    = date('Y') . DIRECTORY_SEPARATOR . date('m');
    $dir   = $base . DIRECTORY_SEPARATOR . $ym . DIRECTORY_SEPARATOR;
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $extImg  = strtolower(pathinfo($filename, PATHINFO_EXTENSION)) ?: 'jpg';
    $safe    = slugify(pathinfo($filename, PATHINFO_FILENAME));
    $fname   = $safe . '_' . substr(md5($url), 0, 8) . '.' . $extImg;
    $dest    = $dir . $fname;
    $relPath = date('Y') . '/' . date('m') . '/' . $fname;

    if (!copy($tmp, $dest)) { @unlink($tmp); return null; }
    @unlink($tmp);

    $admin = db()->queryOne("SELECT id FROM users WHERE role='admin' LIMIT 1");
    $uid   = $admin ? $admin['id'] : 1;

    db()->execute(
        "INSERT INTO media (filename,original_name,mime_type,size,width,height,path,alt,uploaded_by) VALUES (?,?,?,?,?,?,?,?,?)",
        [$fname, $filename, $mime, strlen($imgData), $w, $h, $relPath, $alt, $uid]
    );
    return (int)db()->lastInsertId();
}

// ── WordPress XML import ──────────────────────────────────
function wpXmlImport(string $content, string $mode, array &$counts): array {
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($content);
    if (!$xml) return ['success'=>false,'error'=>'Érvénytelen XML fájl.'];

    $ns        = $xml->getNamespaces(true);
    $wpNs      = $ns['wp']      ?? 'http://wordpress.org/export/1.2/';
    $contentNs = $ns['content'] ?? 'http://purl.org/rss/1.0/modules/content/';
    $excerptNs = $ns['excerpt'] ?? 'http://wordpress.org/export/1.2/excerpt/';

    $admin    = db()->queryOne("SELECT id FROM users WHERE role='admin' LIMIT 1");
    $authorId = $admin ? $admin['id'] : 1;

    db()->beginTransaction();
    try {
        // 1. PASS: képek
        $attachmentMap = [];
        foreach ($xml->channel->item as $item) {
            $wp = $item->children($wpNs);
            if ((string)$wp->post_type !== 'attachment') continue;
            if ((string)$wp->status   === 'trash')       continue;

            $wpId   = (int)(string)$wp->post_id;
            $imgUrl = trim((string)$wp->attachment_url);
            if (!$imgUrl) continue;

            $alt = '';
            foreach ($wp->postmeta as $m) {
                if ((string)$m->meta_key === '_wp_attachment_image_alt') {
                    $alt = (string)$m->meta_value; break;
                }
            }
            $mid = downloadImage($imgUrl, $alt);
            if ($mid) { $attachmentMap[$wpId] = $mid; $counts['images']++; }
        }

        // 2. PASS: bejegyzések + oldalak
        foreach ($xml->channel->item as $item) {
            $wp  = $item->children($wpNs);
            $cnt = $item->children($contentNs);
            $exc = $item->children($excerptNs);

            $postType   = (string)($wp->post_type ?? '');
            $postStatus = (string)($wp->status    ?? '');

            if (!in_array($postType,  ['post','page']))              continue;
            if (!in_array($postStatus,['publish','draft','private'])) continue;

            $title   = (string)$item->title;
            $slug    = (string)($wp->post_name ?? '');
            $body    = (string)($cnt->encoded ?? '');
            $excText = (string)($exc->encoded ?? '');
            $pubDate = (string)($wp->post_date ?? '');

            $body = preg_replace('/<!--\s*\/?wp:[^>]*?-->/s', '', $body);
            $body = trim($body);

            foreach ($attachmentMap as $wpId => $localId) {
                $mRow = db()->queryOne("SELECT path FROM media WHERE id=?", [$localId]);
                if (!$mRow) continue;
                $localUrl = UPLOAD_URL . $mRow['path'];
                $body = preg_replace(
                    '/https?:\/\/[^"\'>\s]+\/'.preg_quote(basename($mRow['path']),'/').'[^"\'>\s]*/i',
                    $localUrl, $body
                );
            }

            $status = $postStatus === 'publish' ? 'published' : 'draft';
            if (empty($slug)) $slug = slugify($title);
            if (empty($slug)) continue;

            $metaTitle = ''; $metaDesc = ''; $wpThumbId = 0;
            foreach ($wp->postmeta as $m) {
                $k = (string)$m->meta_key; $v = (string)$m->meta_value;
                if ($k === '_yoast_wpseo_title')    $metaTitle = $v;
                if ($k === '_yoast_wpseo_metadesc') $metaDesc  = $v;
                if ($k === '_thumbnail_id')          $wpThumbId = (int)$v;
            }
            $metaTitle   = trim(preg_replace('/%%[^%]+%%/', '', $metaTitle), ' -–|');
            $publishedAt = $pubDate ? date('Y-m-d H:i:s', strtotime($pubDate)) : null;
            $featImg     = ($wpThumbId && isset($attachmentMap[$wpThumbId])) ? $attachmentMap[$wpThumbId] : null;

            $existing = db()->queryOne("SELECT id FROM posts WHERE slug=? AND type=?", [$slug, $postType]);

            if (!$existing) {
                db()->execute(
                    "INSERT INTO posts (title,slug,content,excerpt,type,status,author_id,meta_title,meta_desc,published_at,comment_status,featured_image)
                     VALUES (?,?,?,?,?,?,?,?,?,?,1,?)",
                    [$title,$slug,$body,$excText,$postType,$status,$authorId,$metaTitle,$metaDesc,$publishedAt,$featImg]
                );
                $newId = db()->lastInsertId();

                foreach ($item->category as $cat) {
                    $domain   = (string)$cat['domain'];
                    $nicename = (string)$cat['nicename'];
                    $name     = (string)$cat;
                    if ($domain === 'category') {
                        $r = db()->queryOne("SELECT id FROM categories WHERE slug=?", [$nicename]);
                        if (!$r) { db()->execute("INSERT INTO categories (name,slug) VALUES (?,?)", [$name,$nicename]); $catId=db()->lastInsertId(); $counts['categories']++; }
                        else $catId=$r['id'];
                        db()->execute("INSERT IGNORE INTO post_categories (post_id,category_id) VALUES (?,?)", [$newId,$catId]);
                    } elseif ($domain === 'post_tag') {
                        $r = db()->queryOne("SELECT id FROM tags WHERE slug=?", [$nicename]);
                        if (!$r) { db()->execute("INSERT INTO tags (name,slug) VALUES (?,?)", [$name,$nicename]); $tagId=db()->lastInsertId(); $counts['tags']++; }
                        else $tagId=$r['id'];
                        db()->execute("INSERT IGNORE INTO post_tags (post_id,tag_id) VALUES (?,?)", [$newId,$tagId]);
                    }
                }
                $postType === 'post' ? $counts['posts']++ : $counts['pages']++;

            } elseif ($mode === 'overwrite') {
                db()->execute(
                    "UPDATE posts SET title=?,content=?,excerpt=?,status=?,meta_title=?,meta_desc=?,published_at=?,featured_image=? WHERE slug=? AND type=?",
                    [$title,$body,$excText,$status,$metaTitle,$metaDesc,$publishedAt,$featImg,$slug,$postType]
                );
                $postType === 'post' ? $counts['posts']++ : $counts['pages']++;
            }
        }

        db()->commit();
        return [
            'success' => true,
            'counts'  => $counts,
            'site_url'=> (string)($xml->channel->link ?? ''),
        ];
    } catch (Exception $e) {
        db()->rollback();
        return ['success'=>false,'error'=>$e->getMessage()];
    }
}

// ── JSON import ───────────────────────────────────────────
function jsonImport(array $data, string $mode, array &$counts): array {
    db()->beginTransaction();
    try {
        foreach ($data['categories']??[] as $cat) {
            $e=db()->queryOne("SELECT id FROM categories WHERE slug=?",[$cat['slug']]);
            if (!$e) { db()->execute("INSERT INTO categories (name,slug,description) VALUES (?,?,?)",[$cat['name'],$cat['slug'],$cat['description']??null]); $counts['categories']++; }
            elseif($mode==='overwrite') db()->execute("UPDATE categories SET name=?,description=? WHERE slug=?",[$cat['name'],$cat['description']??null,$cat['slug']]);
        }
        foreach ($data['tags']??[] as $tag) {
            $e=db()->queryOne("SELECT id FROM tags WHERE slug=?",[$tag['slug']]);
            if (!$e) { db()->execute("INSERT INTO tags (name,slug) VALUES (?,?)",[$tag['name'],$tag['slug']]); $counts['tags']++; }
        }
        foreach ($data['posts']??[] as $post) {
            $au=db()->queryOne("SELECT id FROM users WHERE username=?",[$post['author_username']??'admin']);
            $aid=$au?$au['id']:1;
            $e=db()->queryOne("SELECT id FROM posts WHERE slug=?",[$post['slug']]);
            if (!$e) {
                db()->execute("INSERT INTO posts (title,slug,content,excerpt,type,status,author_id,meta_title,meta_desc,published_at) VALUES (?,?,?,?,'post',?,?,?,?,?)",
                    [$post['title'],$post['slug'],$post['content']??'',$post['excerpt']??'',$post['status']??'draft',$aid,$post['meta_title']??'',$post['meta_desc']??'',$post['published_at']??null]);
                $nid=db()->lastInsertId(); $counts['posts']++;
                foreach($post['categories']??[] as $c){$r=db()->queryOne("SELECT id FROM categories WHERE slug=?",[$c['slug']]);if($r)db()->execute("INSERT IGNORE INTO post_categories(post_id,category_id)VALUES(?,?)",[$nid,$r['id']]);}
                foreach($post['tags']??[] as $t){$r=db()->queryOne("SELECT id FROM tags WHERE slug=?",[$t['slug']]);if($r)db()->execute("INSERT IGNORE INTO post_tags(post_id,tag_id)VALUES(?,?)",[$nid,$r['id']]);}
            } elseif($mode==='overwrite') {
                db()->execute("UPDATE posts SET title=?,content=?,excerpt=?,status=?,meta_title=?,meta_desc=? WHERE slug=? AND type='post'",
                    [$post['title'],$post['content']??'',$post['excerpt']??'',$post['status']??'draft',$post['meta_title']??'',$post['meta_desc']??'',$post['slug']]);
                $counts['posts']++;
            }
        }
        foreach ($data['pages']??[] as $pg) {
            $au=db()->queryOne("SELECT id FROM users WHERE username=?",[$pg['author_username']??'admin']);
            $aid=$au?$au['id']:1;
            $e=db()->queryOne("SELECT id FROM posts WHERE slug=?",[$pg['slug']]);
            if (!$e) {
                db()->execute("INSERT INTO posts (title,slug,content,excerpt,type,status,author_id,template,meta_title,meta_desc) VALUES (?,?,?,?,'page',?,?,?,?,?)",
                    [$pg['title'],$pg['slug'],$pg['content']??'',$pg['excerpt']??'',$pg['status']??'draft',$aid,$pg['template']??'',$pg['meta_title']??'',$pg['meta_desc']??'']);
                $counts['pages']++;
            }
        }
        if (!empty($data['settings'])&&$mode==='overwrite') foreach($data['settings'] as $s) setSetting($s['key'],$s['value']);
        db()->commit();
        return ['success'=>true,'counts'=>$counts];
    } catch(Exception $e) {
        db()->rollback();
        return ['success'=>false,'error'=>$e->getMessage()];
    }
}

// ── Futtatás ──────────────────────────────────────────────
if ($ext === 'xml') {
    $result = wpXmlImport($content, $importMode, $counts);
} else {
    $data = json_decode($content, true);
    if (!$data) {
        echo json_encode(['success'=>false,'error'=>'Érvénytelen JSON fájl.']);
        exit;
    }
    $result = jsonImport($data, $importMode, $counts);
}

echo json_encode($result);
