<?php
/**
 * Regressionstests für Steuer- und Rechenlogik – ohne Datenbank, nur CLI:  php tests/run.php
 * Prüft MWST-Berechnung, Rundung, UID, Steuerarten, Pflichthinweise und Abrechnungsziffern.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_DIR', APP_ROOT . '/app');
define('APP_VERSION', preg_match("/define\('APP_VERSION', '([^']+)'\)/", (string) file_get_contents(APP_DIR . '/bootstrap.php'), $mv) ? $mv[1] : '0');
spl_autoload_register(static function (string $class): void {
    foreach (['lib', 'services'] as $dir) {
        $f = APP_DIR . "/$dir/$class.php";
        if (is_file($f)) {
            require $f;
            return;
        }
    }
});
require APP_DIR . '/lib/helpers.php';

$pass = 0;
$fail = 0;
$eq = static function (string $name, mixed $got, mixed $want) use (&$pass, &$fail): void {
    $ok = is_float($want) || is_float($got) ? abs((float) $got - (float) $want) < 0.0001 : $got === $want;
    if ($ok) {
        $pass++;
        return;
    }
    $fail++;
    echo "FAIL  $name\n      erwartet: " . json_encode($want, JSON_UNESCAPED_UNICODE) . "\n      erhalten: " . json_encode($got, JSON_UNESCAPED_UNICODE) . "\n";
};

/* ---- Berechnung */
$c = Calc::compute([
    ['quantity' => 1, 'unit_price' => 1000, 'tax_rate' => 8.1, 'tax_label' => 'MWST 8.1 %'],
    ['quantity' => 1, 'unit_price' => 500, 'tax_rate' => 2.6, 'tax_label' => 'MWST 2.6 %'],
    ['quantity' => 1, 'unit_price' => 300, 'tax_rate' => 0, 'tax_label' => 'Ausgenommen (Art. 21)'],
], []);
$eq('Steuer 8.1 + 2.6', $c['tax_total'], 94.0);
$eq('Total', $c['total'], 1894.0);
$c = Calc::compute([['quantity' => 3, 'unit_price' => 33.33, 'tax_rate' => 8.1, 'tax_label' => 'MWST 8.1 %']], ['round_005' => true]);
$eq('5-Rappen-Rundung', $c['total'], 108.10);   // 99.99 + 8.10 = 108.09 → 108.10
$c = Calc::compute([['quantity' => 1, 'unit_price' => 100, 'tax_rate' => 8.1, 'tax_label' => 'MWST 8.1 %', 'discount_type' => 'percent', 'discount_value' => 10]], []);
$eq('Positionsrabatt vor Steuer', $c['tax_total'], 7.29);
$c = Calc::compute([['quantity' => 1, 'unit_price' => -500, 'tax_rate' => 8.1, 'tax_label' => 'MWST 8.1 %']], []);
$eq('Gutschrift: Steuer negativ', $c['tax_total'], -40.5);
$eq('Gutschrift: Total negativ', $c['total'], -540.5);
$c = Calc::compute([
    ['quantity' => 1, 'unit_price' => 1000, 'tax_rate' => 8.1, 'tax_label' => 'MWST 8.1 %'],
    ['quantity' => 1, 'unit_price' => 1000, 'tax_rate' => 2.6, 'tax_label' => 'MWST 2.6 %'],
], ['discount_type' => 'percent', 'discount_value' => 10]);
$eq('Gesamtrabatt anteilig auf Steuergruppen', $c['tax_total'], 8.1 * 0.9 * 10 + 2.6 * 0.9 * 10);

/* ---- UID (Modulo 11) */
$eq('UID gültig', TaxService::validUid('CHE-100.000.006'), true);
$eq('UID mit MWST-Zusatz', TaxService::validUid('CHE-100.000.006 MWST'), true);
$eq('UID Prüfziffer falsch', TaxService::validUid('CHE-100.000.007'), false);
$eq('UID Format falsch', TaxService::validUid('DE123456789'), false);
$eq('UID Formatierung', TaxService::formatUid('CHE100000006'), 'CHE-100.000.006 MWST');
$eq('UID ohne Zusatz', TaxService::formatUid('CHE100000006', false), 'CHE-100.000.006');

/* ---- Steuerarten */
$eq('Art 8.1', TaxService::classOfGroup(8.1, 'MWST 8.1 %'), 'taxable');
$eq('Art Option', TaxService::classOfGroup(8.1, TaxService::CLASSES['option']['label']), 'option');
foreach (['export', 'abroad', 'reporting', 'exempt', 'passthrough'] as $k) {
    $eq("Art $k aus Kennzeichnung", TaxService::classOfGroup(0, TaxService::CLASSES[$k]['label']), $k);
    $eq("Art $k hat Pflichthinweis", !empty(TaxService::CLASSES[$k]['note']), true);
}
$eq('Art unbekannt bei 0 %', TaxService::classOfGroup(0, 'Irgendwas'), 'unclassified');
$labels = array_column(TaxService::CLASSES, 'label');
$eq('Kennzeichnungen eindeutig', count($labels), count(array_unique($labels)));

/* ---- Hinweise auf Belegen */
$notes = TaxService::notes([
    ['rate' => 8.1, 'label' => 'MWST 8.1 %', 'base' => 100, 'tax' => 8.1],
    ['rate' => 0, 'label' => TaxService::CLASSES['abroad']['label'], 'base' => 200, 'tax' => 0],
    ['rate' => 0, 'label' => TaxService::CLASSES['export']['label'], 'base' => 0, 'tax' => 0],   // ohne Betrag: kein Hinweis
]);
$eq('Nur benötigte Hinweise', count($notes), 1);
$eq('Hinweis Ausland nennt Art. 8', str_contains($notes[0], 'Art. 8'), true);

/* ---- Ziffern, Länder */
$eq('Ziffer 8.1', TaxService::rateZiff(8.1), '303');
$eq('Ziffer 2.6', TaxService::rateZiff(2.6), '313');
$eq('Ziffer 3.8', TaxService::rateZiff(3.8), '343');
$eq('Ziffer alt 7.7', TaxService::rateZiff(7.7), '302');
$eq('Ziffer unbekannt', TaxService::rateZiff(5.0), null);
$eq('Liechtenstein ist Inland', TaxService::domesticCountry('LI'), true);
$eq('Schweiz ist Inland', TaxService::domesticCountry('ch'), true);
$eq('Deutschland ist Ausland', TaxService::domesticCountry('DE'), false);

/* ---- QR-Rechnung */
$eq('IBAN CH gültig', SwissQr::validIban('CH9300762011623852957'), true);
$eq('IBAN CH ungültig', SwissQr::validIban('CH9300762011623852958'), false);


// ---------------------------------------------------------------- SSO / OpenID Connect
$b = static fn (string $x) => Oidc::b64uEncode($x);
$jwt = static function (array $h, array $c, callable $sign) use ($b): string {
    $in = $b(json_encode($h)) . '.' . $b(json_encode($c));
    return $in . '.' . $b($sign($in));
};
$rsa = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
$rd = openssl_pkey_get_details($rsa)['rsa'];
$rsaJwks = ['keys' => [['kty' => 'RSA', 'kid' => 'r1', 'use' => 'sig', 'n' => $b($rd['n']), 'e' => $b($rd['e'])]]];
$rsaSign = static function (string $in) use ($rsa): string { openssl_sign($in, $s, $rsa, OPENSSL_ALGO_SHA256); return $s; };
$claims = ['iss' => 'https://idp.example', 'aud' => 'cid', 'sub' => 'u1', 'nonce' => 'n1', 'exp' => 2000, 'iat' => 1000];
$t = $jwt(['alg' => 'RS256', 'kid' => 'r1'], $claims, $rsaSign);
$eq('JWT RS256 gültig', Oidc::verifyJwt($t, $rsaJwks)[1]['sub'] ?? null, 'u1');
[$h64, $c64, $s64] = explode('.', $t);
$eq('JWT manipulierte Claims', Oidc::verifyJwt($h64 . '.' . $b(json_encode(['sub' => 'admin'] + $claims)) . '.' . $s64, $rsaJwks), null);
$eq('JWT falsche kid', Oidc::verifyJwt($jwt(['alg' => 'RS256', 'kid' => 'x'], $claims, $rsaSign), $rsaJwks), null);
$eq('JWT alg none abgelehnt', Oidc::verifyJwt($b('{"alg":"none"}') . '.' . $c64 . '.' . $b('x'), $rsaJwks), null);
$eq('JWT HS256 abgelehnt (Algorithmus-Verwechslung)', Oidc::verifyJwt($jwt(['alg' => 'HS256'], $claims, static fn ($in) => hash_hmac('sha256', $in, $rd['n'], true)), $rsaJwks), null);
$other = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
$eq('JWT fremder Schlüssel', Oidc::verifyJwt($jwt(['alg' => 'RS256', 'kid' => 'r1'], $claims, static function (string $in) use ($other): string { openssl_sign($in, $s, $other, OPENSSL_ALGO_SHA256); return $s; }), $rsaJwks), null);
$eq('JWT Müll', Oidc::verifyJwt('a.b', $rsaJwks), null);
$ec = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
$ed = openssl_pkey_get_details($ec)['ec'];
$ecJwks = ['keys' => [['kty' => 'EC', 'crv' => 'P-256', 'kid' => 'e1', 'x' => $b(str_pad($ed['x'], 32, "\0", STR_PAD_LEFT)), 'y' => $b(str_pad($ed['y'], 32, "\0", STR_PAD_LEFT))]]];
$ecSign = static function (string $in) use ($ec): string { openssl_sign($in, $s, $ec, OPENSSL_ALGO_SHA256); return Oidc::derToRaw($s); };
$eq('JWT ES256 gültig', Oidc::verifyJwt($jwt(['alg' => 'ES256', 'kid' => 'e1'], $claims, $ecSign), $ecJwks)[1]['sub'] ?? null, 'u1');
$kp = sodium_crypto_sign_keypair();
$edJwks = ['keys' => [['kty' => 'OKP', 'crv' => 'Ed25519', 'x' => $b(sodium_crypto_sign_publickey($kp))]]];
$eq('JWT EdDSA gültig', Oidc::verifyJwt($jwt(['alg' => 'EdDSA'], $claims, static fn ($in) => sodium_crypto_sign_detached($in, sodium_crypto_sign_secretkey($kp))), $edJwks)[1]['sub'] ?? null, 'u1');
$eq('Claims gültig', Oidc::checkClaims($claims, 'https://idp.example/', 'cid', 'n1', 1500), null);
$eq('Claims falscher Aussteller', Oidc::checkClaims(['iss' => 'https://evil'] + $claims, 'https://idp.example', 'cid', 'n1', 1500) !== null, true);
$eq('Claims falsche Zielgruppe', Oidc::checkClaims(['aud' => 'other'] + $claims, 'https://idp.example', 'cid', 'n1', 1500) !== null, true);
$eq('Claims mehrere aud ohne azp', Oidc::checkClaims(['aud' => ['cid', 'x']] + $claims, 'https://idp.example', 'cid', 'n1', 1500) !== null, true);
$eq('Claims mehrere aud mit azp', Oidc::checkClaims(['aud' => ['cid', 'x'], 'azp' => 'cid'] + $claims, 'https://idp.example', 'cid', 'n1', 1500), null);
$eq('Claims abgelaufen', Oidc::checkClaims($claims, 'https://idp.example', 'cid', 'n1', 3000) !== null, true);
$eq('Claims falscher nonce', Oidc::checkClaims($claims, 'https://idp.example', 'cid', 'zz', 1500) !== null, true);
$eq('Claims leerer nonce', Oidc::checkClaims(['nonce' => ''] + $claims, 'https://idp.example', 'cid', '', 1500) !== null, true);
$eq('Claims ohne sub', Oidc::checkClaims(['sub' => ''] + $claims, 'https://idp.example', 'cid', 'n1', 1500) !== null, true);
$eq('Claims iat in der Zukunft', Oidc::checkClaims(['iat' => 9000] + $claims, 'https://idp.example', 'cid', 'n1', 1500) !== null, true);
$eq('Adresse normalisiert', Oidc::normalizeIssuer('https://vylaris.tech/.well-known/openid-configuration'), 'https://vylaris.tech');
$eq('Adresse Slash', Oidc::normalizeIssuer('https://vylaris.tech/'), 'https://vylaris.tech');
$eq('Adresse ohne Schema', Oidc::normalizeIssuer('vylaris.tech'), 'https://vylaris.tech');
$eq('Adresse http extern abgelehnt', Oidc::normalizeIssuer('http://vylaris.tech'), null);
$eq('Adresse http localhost ok', Oidc::normalizeIssuer('http://localhost:8096'), 'http://localhost:8096');
$eq('PKCE RFC 7636', Oidc::pkceChallenge('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk'), 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM');

// ---------------------------------------------------------------- Update (GitHub-Releases)
$eq('Repo owner/repo', UpdateService::parseRepo('vylaris/offers'), 'vylaris/offers');
$eq('Repo URL', UpdateService::parseRepo('https://github.com/vylaris/offers.git'), 'vylaris/offers');
$eq('Repo URL mit Pfad', UpdateService::parseRepo('https://github.com/vylaris/offers/releases/tag/v1'), 'vylaris/offers');
$eq('Repo ssh', UpdateService::parseRepo('git@github.com:vylaris/offers.git'), 'vylaris/offers');
$eq('Standard-Repository gültig', UpdateService::parseRepo(UpdateService::DEFAULT_REPO), 'lfausch/vylaris-offers');
$eq('Repo ungültig', UpdateService::parseRepo('nur-ein-name'), null);
$eq('Repo Injektion', UpdateService::parseRepo('a/b; rm -rf'), null);
$eq('Tag v1.2.0', UpdateService::normalizeVersion('v1.2.0'), '1.2.0');
$eq('Tag ungültig', UpdateService::normalizeVersion('latest'), null);
$eq('Version neuer', UpdateService::isNewer('1.10.0', '1.9.0'), true);
$eq('Version gleich', UpdateService::isNewer('1.0.0', '1.0.0'), false);
$eq('Version älter (kein Downgrade)', UpdateService::isNewer('0.9.0', '1.0.0'), false);
$eq('Hauptversion gleich', UpdateService::sameMajor('1.5.0', '1.0.0'), true);
$eq('Hauptversion verschieden', UpdateService::sameMajor('2.0.0', '1.9.0'), false);
$eq('Pfad normal', UpdateService::targetPath('app/lib/DB.php'), 'app/lib/DB.php');
$eq('Pfad Zip-Slip', UpdateService::targetPath('../evil.php'), null);
$eq('Pfad Zip-Slip mitten', UpdateService::targetPath('app/../../evil.php'), null);
$eq('Pfad absolut', UpdateService::targetPath('/etc/passwd'), null);
$eq('Pfad Backslash', UpdateService::targetPath('app\\x.php'), null);
$eq('Pfad Konfiguration geschützt', UpdateService::targetPath('app/config.php'), null);
$eq('Pfad install.lock geschützt', UpdateService::targetPath('install.lock'), null);
$eq('Pfad setup.php geschützt', UpdateService::targetPath('setup.php'), null);
$eq('Pfad storage geschützt', UpdateService::targetPath('storage/uploads/a.pdf'), null);
$eq('Pfad .git übersprungen', UpdateService::targetPath('.git/config'), null);
$eq('Root im Unterordner', UpdateService::detectRoot(['o-r-1/index.php', 'o-r-1/app/bootstrap.php', 'x']), 'o-r-1/');
$eq('Root ohne Unterordner', UpdateService::detectRoot(['index.php', 'app/bootstrap.php']), '');
$eq('Root fehlt', UpdateService::detectRoot(['readme.md']), null);
$eq('Beta-Tag normalisiert', UpdateService::normalizeVersion('v3.2.0-beta.1'), '3.2.0-beta.1');
$eq('Basisversion', UpdateService::baseVersion('3.2.0-beta.1'), '3.2.0');
$eq('Beta ist älter als Stable derselben Version', UpdateService::isNewer('3.2.0', '3.2.0-beta.1'), true);
$eq('Beta 2 neuer als Beta 1', UpdateService::isNewer('3.2.0-beta.2', '3.2.0-beta.1'), true);
$eq('Beta neuer als alte Stable', UpdateService::isNewer('3.2.0-beta.1', '3.1.2'), true);
$eq('Beta nicht neuer als gleiche Stable', UpdateService::isNewer('3.2.0-beta.1', '3.2.0'), false);
$eq('Installierte Beta zählt', UpdateService::effectiveVersion('3.2.0', '3.2.0-beta.1'), '3.2.0-beta.1');
$eq('Veraltete Beta-Angabe wird ignoriert', UpdateService::effectiveVersion('3.2.1', '3.2.0-beta.1'), '3.2.1');
$eq('Ohne Beta-Angabe', UpdateService::effectiveVersion('3.2.0', ''), '3.2.0');
$pn = UpdateService::pickNewest([['tag_name' => 'v3.1.2'], ['tag_name' => 'v3.2.0-beta.2', 'prerelease' => true], ['tag_name' => 'v3.2.0-beta.1'], ['tag_name' => 'v9.9.9', 'draft' => true], ['tag_name' => 'foo']]);
$eq('Beta-Kanal wählt höchste Version ohne Entwurf', $pn['tag_name'] ?? null, 'v3.2.0-beta.2');
$eq('Beta-Kanal: Stable schlägt ihre Beta', UpdateService::pickNewest([['tag_name' => 'v3.2.0-beta.2'], ['tag_name' => 'v3.2.0']])['tag_name'] ?? null, 'v3.2.0');
$nh = Changelog::notesHtml("| | |\n|---|---|\n\n## Änderungen in 1.0.0\n\n### Neu\n- **A** <b>x</b>\n\n## Commits seit v0.9.0\n\n- Geheim (`abc`)\n\n## Breaking Changes\n\n- BREAKING y");
$eq('Release-Notizen: Abschnitt und Aufzählung', str_contains($nh, 'Neu') && str_contains($nh, '<strong'), true);
$eq('Release-Notizen: HTML maskiert', str_contains($nh, '<b>x</b>'), false);
$eq('Release-Notizen: Commit-Liste ausgeblendet', str_contains($nh, 'Geheim'), false);
$eq('Release-Notizen: Breaking Changes sichtbar', str_contains($nh, 'BREAKING y'), true);
$eq('Kursiv im Änderungsprotokoll', str_contains(Changelog::inline('*Stable* 2*3'), '<em>Stable</em> 2*3'), true);
$eq('Standard-Kanal stable', Settings::DEFAULTS['update_channel'] ?? null, 'stable');
$eq('Version aus bootstrap', UpdateService::versionInBootstrap("define('APP_VERSION', '2.3.4');"), '2.3.4');
$tmpRoot = sys_get_temp_dir() . '/upd_' . bin2hex(random_bytes(3));
mkdir($tmpRoot . '/app', 0775, true);
file_put_contents($tmpRoot . '/index.php', 'old');
$zf = $tmpRoot . '/t.zip';
$z = new ZipArchive();
$z->open($zf, ZipArchive::CREATE);
$z->addFromString('r/index.php', 'new');
$z->addFromString('r/app/bootstrap.php', "<?php define('APP_VERSION', '9.9.9');");
$z->close();
$eq('Update: falsche Version abgelehnt', UpdateService::installZip($zf, '1.2.3', 't', $tmpRoot, false)['ok'], false);
$eq('Update: Datei unverändert nach Abbruch', file_get_contents($tmpRoot . '/index.php'), 'old');
@unlink($zf);
@unlink($tmpRoot . '/index.php');
@rmdir($tmpRoot . '/app');
@rmdir($tmpRoot);

// ---------------------------------------------------------------- Änderungsprotokoll
$md = "# Titel\n\n## 1.5.0 – 2026-10-16\n### Neu\n- **A** neu\n- B mit `code`\n  und Fortsetzung\n### Behoben\n- C\n\n## 1.4.0 – 2026-09-01\n### Neu\n- D\n\n## 1.0.0\n- E\n";
$cl = Changelog::parse($md);
$eq('Changelog: 3 Versionen', count($cl), 3);
$eq('Changelog: Version/Datum', [$cl[0]['version'], $cl[0]['date']], ['1.5.0', '2026-10-16']);
$eq('Changelog: Abschnitte', array_keys($cl[0]['sections']), ['Neu', 'Behoben']);
$eq('Changelog: Fortsetzungszeile', $cl[0]['sections']['Neu'][1], 'B mit `code` und Fortsetzung');
$eq('Changelog: ohne Unterabschnitt → Neu', $cl[2]['sections']['Neu'][0], 'E');
$eq('Changelog neu seit 1.4.0', array_column(Changelog::pending('1.4.0', $cl, '1.5.0'), 'version'), ['1.5.0']);
$eq('Changelog neu seit 1.0.0', array_column(Changelog::pending('1.0.0', $cl, '1.5.0'), 'version'), ['1.5.0', '1.4.0']);
$eq('Changelog aktuell → nichts', Changelog::pending('1.5.0', $cl, '1.5.0'), []);
$eq('Changelog ohne Stand → nur aktuelle', array_column(Changelog::pending(null, $cl, '1.5.0'), 'version'), ['1.5.0']);
$eq('Changelog: Zukunftsversion nicht anzeigen', array_column(Changelog::pending('1.0.0', $cl, '1.4.0'), 'version'), ['1.4.0']);
$eq('Changelog: HTML maskiert', str_contains(Changelog::inline('<script>x</script> **f**'), '<script>'), false);
$eq('Changelog: fett', str_contains(Changelog::inline('**f**'), '<strong'), true);
$eq('Changelog: echte Datei lesbar', count(Changelog::all()) >= 1, true);
$eq('Changelog: aktuelle Version enthalten', in_array(APP_VERSION, array_column(Changelog::all(), 'version'), true), true);
// Assistent / Seitenleiste (ab 1.6.0)
$wzJs = (string) @file_get_contents(APP_ROOT . '/assets/js/wizard.js');
$eq('Assistent-Skript vorhanden', str_contains($wzJs, 'data-wizard') && str_contains($wzJs, 'wizard:validate'), true);
foreach (['customers/form', 'offers/form'] as $v) {
    $src = (string) file_get_contents(APP_DIR . '/views/admin/' . $v . '.php');
    $eq("Assistent-Schritte in $v", str_contains($src, 'data-wizard') && substr_count($src, 'data-step=') >= 4, true);
}
foreach (['users/index', 'catalog/areas', 'catalog/templates', 'catalog/taxes', 'catalog/shipping'] as $v) {
    $eq("Dialog-Assistent in $v", str_contains((string) file_get_contents(APP_DIR . '/views/admin/' . $v . '.php'), 'data-wizard="auto"'), true);
}
$eq('Seitenleiste mit Gruppen', str_contains((string) file_get_contents(APP_DIR . '/views/layouts/admin.php'), 'data-nav-group'), true);

// Dokumentvorlagen, PWA, Portal (ab 1.7.0)
$c = DocTemplate::sanitize(['accent' => 'rot', 'font' => 'comic', 'font_scale' => 500, 'margin' => 1, 'logo_height' => 99, 'table_style' => 'x', 'logo_pos' => 'diag', 'company_block' => 'y']);
$eq('Vorlage: ungültige Farbe → leer', $c['accent'], '');
$eq('Vorlage: ungültige Schrift → helvetica', $c['font'], 'helvetica');
$eq('Vorlage: Werte begrenzt', [$c['font_scale'], $c['margin'], $c['logo_height']], [110, 15, 30]);
$eq('Vorlage: ungültige Auswahl → Standard', [$c['table_style'], $c['logo_pos'], $c['company_block']], ['filled', 'left', 'full']);
$eq('Vorlage: Farbe normalisiert', DocTemplate::sanitize(['accent' => '#0D9488'])['accent'], '#0d9488');
$pwaSrc = (string) file_get_contents(APP_DIR . '/services/Pwa.php');
$eq('PWA: Service Worker cached keine Seiten', str_contains($pwaSrc, "req.mode === 'navigate'") && str_contains($pwaSrc, 'caches.match(OFFLINE)'), true);
$eq('PWA: Scope und Start-URL im Manifest', str_contains($pwaSrc, "'portal/' : 'admin/'"), true);
$eq('PWA: Symbole maskable', str_contains($pwaSrc, "'purpose' => 'maskable'"), true);
$eq('Portal: Nachricht leer → Fehler', (function () { try { PortalMessage::add(1, 'in', '  ', 'x'); return false; } catch (ValidationException) { return true; } })(), true);
$eq('Portal: Bezug mit Unsinn → allgemein', PortalMessage::parseRef(1, 'order:1;DROP'), ['general', null]);
foreach (['messages', 'documents', 'profile'] as $v) {
    $eq("Portal-Ansicht $v vorhanden", is_file(APP_DIR . "/views/portal/$v.php"), true);
}
$eq('Admin: Dokumentvorlagen im Menü', str_contains((string) file_get_contents(APP_DIR . '/views/layouts/admin.php'), 'admin/doc-templates'), true);

$eq('Portal-Verwaltung vorhanden', is_file(APP_DIR . '/views/admin/portal/index.php') && is_file(APP_DIR . '/controllers/PortalAdminController.php'), true);

// Release-Pipeline: nur manuelle Trigger, kein Push/Tag-Trigger
foreach (['beta-release', 'stable-release', 'beta-bypass'] as $wf) {
    $y = (string) @file_get_contents(dirname(__DIR__) . "/.github/workflows/$wf.yml");
    $eq("Workflow $wf vorhanden", $y !== '', true);
    $eq("Workflow $wf: nur workflow_dispatch", preg_match('/^on:\R\s+workflow_dispatch:/m', $y) === 1 && !preg_match('/^\s+(push|pull_request|schedule|workflow_run|tags):/m', $y), true);
    $eq("Workflow $wf: Rechte contents write, Concurrency", str_contains($y, 'contents: write') && str_contains($y, 'group: release-pipeline'), true);
}
$eq('Release: alter Tag-Workflow entfernt', is_file(dirname(__DIR__) . '/.github/workflows/release.yml'), false);
$rs = (string) @file_get_contents(dirname(__DIR__) . '/.github/scripts/release.sh');
$eq('Release-Skript: kein Force-Push', !str_contains($rs, '--force') && !str_contains($rs, 'push -f'), true);
$eq('Release-Skript: Bypass braucht Bestätigung', str_contains($rs, 'BETA-BYPASS'), true);

// Kein Lizenzsystem (ab 1.8.0)
$eq('Keine Lizenz-Klasse', class_exists('License'), false);
$eq('Keine Lizenz-Seite', is_dir(APP_DIR . '/views/admin/license') || is_file(APP_DIR . '/controllers/LicenseController.php'), false);
$refs = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_DIR . '/..', FilesystemIterator::SKIP_DOTS)) as $f) {
    $path = $f->getPathname();
    if (!str_ends_with($path, '.php') || str_contains($path, '/app/vendor/') || str_contains($path, '/storage/') || str_contains($path, '/tests/')) {
        continue;
    }
    $refs += preg_match('/License::|LicenseController|admin\/license/', (string) file_get_contents($path));
}
$eq('Keine Verweise auf das Lizenzsystem im Code', $refs, 0);

// Positionsbilder (ab 2.1.0)
$eq('ItemImage: gültiger Name', ItemImage::valid(str_repeat('a1', 16)), true);
$eq('ItemImage: Pfad-Trick abgelehnt', ItemImage::valid('../../etc/passwd'), false);
$eq('ItemImage: Grossbuchstaben abgelehnt', ItemImage::valid(str_repeat('A', 32)), false);
$eq('ItemImage: unbekannt → null', ItemImage::clean(str_repeat('0', 32)), null);
$eq('Schema ≥ 15', Schema::VERSION >= 15, true);
$tmp = sys_get_temp_dir() . '/ti_' . bin2hex(random_bytes(4)) . '.png';
$im = imagecreatetruecolor(2000, 500);
imagepng($im, $tmp);
try {
    $n = ItemImage::storeFile($tmp);
    $sz = getimagesize(ItemImage::path($n));
    $eq('ItemImage: skaliert auf max. 900 px', $sz[0], 900);
    $eq('ItemImage: als JPEG gespeichert', $sz[2], IMAGETYPE_JPEG);
    @unlink(ItemImage::path($n));
} catch (Throwable $e) {
    $eq('ItemImage: Speichern', $e->getMessage(), 'ok');
}
file_put_contents($tmp, '<?php echo 1;');
try { ItemImage::storeFile($tmp); $eq('ItemImage: Nicht-Bild abgelehnt', 'angenommen', 'abgelehnt'); }
catch (RuntimeException $e) { $eq('ItemImage: Nicht-Bild abgelehnt', true, true); }
@unlink($tmp);

// KI-Assistent / Position aus Link (ab 2.2.0)
$eq('SafeFetch: Loopback abgelehnt', SafeFetch::validate('http://127.0.0.1/x') !== null, true);
$eq('SafeFetch: privates Netz abgelehnt', SafeFetch::validate('http://10.0.0.5/') !== null, true);
$eq('SafeFetch: file:// abgelehnt', SafeFetch::validate('file:///etc/passwd') !== null, true);
$eq('SafeFetch: Zugangsdaten in URL abgelehnt', SafeFetch::validate('https://user:pw@example.com/') !== null, true);
$eq('SafeFetch: relative URL', SafeFetch::absolute('/img/a.png', 'https://shop.ch/p/x'), 'https://shop.ch/img/a.png');
$eq('SafeFetch: relative URL (Ordner)', SafeFetch::absolute('a.png', 'https://shop.ch/p/x'), 'https://shop.ch/p/a.png');
$eq('AiService: JSON mit Codezaun', AiService::parseJson("```json\n{\"title\":\"A\"}\n```")['title'] ?? null, 'A');
$eq('AiService: JSON mit Text drumherum', AiService::parseJson('Hier: {"title":"B"} Ende')['title'] ?? null, 'B');
$eq('AiService: kein JSON', AiService::parseJson('nichts'), null);
$pg = UrlImporter::extract('<html><head><title>T</title><meta property="og:image" content="/i/a.jpg"><script type="application/ld+json">{"@type":"Product","name":"N","offers":{"price":"12.50","priceCurrency":"CHF"}}</script></head><body><nav>Menü</nav><main><p>Inhalt</p><img src="/i/logo.png"><img src="/i/b.jpg" width="500"></main><script>alert(1)</script></body></html>', 'https://shop.ch/p');
$eq('UrlImporter: Preis aus JSON-LD', $pg['price'], 12.5);
$eq('UrlImporter: Währung', $pg['currency'], 'CHF');
$eq('UrlImporter: og:image zuerst', $pg['images'][0] ?? null, 'https://shop.ch/i/a.jpg');
$eq('UrlImporter: Logo ausgefiltert', in_array('https://shop.ch/i/logo.png', $pg['images'], true), false);
$eq('UrlImporter: Text ohne Navigation/Skript', $pg['text'], 'Inhalt');
$eq('Einstellung ai_api_key verschlüsselt', (bool) preg_match('/ENCRYPTED = \\[[^\\]]*ai_api_key/', (string) file_get_contents(APP_DIR . '/lib/Settings.php')), true);

// Komfortfunktionen (ab 2.3.0)
$idx = (string) file_get_contents(APP_ROOT . '/index.php');
$eq('Route: globale Suche', str_contains($idx, "'/admin/search'"), true);
$eq('Route: Listen-Export', str_contains($idx, "'/admin/export/{type}'"), true);
$pal = (string) file_get_contents(APP_ROOT . '/assets/js/palette.js');
$eq('Befehlspalette: Strg+K und Hilfe', str_contains($pal, "toLowerCase() === 'k'") && str_contains($pal, 'Tastaturkürzel'), true);
$drf = (string) file_get_contents(APP_ROOT . '/assets/js/draft.js');
$eq('Entwurf: Passwörter und CSRF nie gesichert', str_contains($drf, "'password'") && str_contains($drf, "startsWith('_')"), true);
$eq('Entwurf: Offerten-Editor eingebunden', str_contains((string) file_get_contents(APP_ROOT . '/app/views/admin/offers/form.php'), 'data-draft='), true);
$eq('TodoService vorhanden', method_exists('TodoService', 'items'), true);
$eq('Listen-Export: Kunden nur Admin', str_contains((string) file_get_contents(APP_ROOT . '/app/controllers/ListExportController.php'), "'customers' ? Auth::requireAdmin()"), true);

// 3.1.0
$eq('CustomerDuplicates: Name normalisiert', CustomerDuplicates::normName('  Müller  AG '), CustomerDuplicates::normName('müller ag'));
$eq('CustomerDuplicates: Telefon normalisiert', CustomerDuplicates::normPhone('+41 (0)79 123 45 67') === CustomerDuplicates::normPhone('0041 79 123 45 67') || CustomerDuplicates::normPhone('079 123 45 67') === CustomerDuplicates::normPhone('+41 79 123 45 67'), true);
$eq('VersionGuard: gleicher Stand kein Konflikt', VersionGuard::conflict('2026-01-01 10:00:00', '2026-01-01 10:00:00'), null);
$eq('VersionGuard: anderer Stand Konflikt', VersionGuard::conflict('2026-01-01 10:00:00', '2026-01-02 10:00:00') !== null, true);
$s = DocTemplate::sanitize(['doc_label' => str_repeat('x', 50), 'show_pos' => '1', 'signoff' => 'Gruss']);
$eq('DocTemplate: Bezeichnung gekürzt', mb_strlen($s['doc_label']), 30);
$eq('DocTemplate: Schalter', [$s['show_pos'], $s['show_images'], $s['show_uid']], [1, 0, 0]);
$eq('DocTemplate: Standardwerte zeigen alles', [DocTemplate::DEFAULTS['show_pos'], DocTemplate::DEFAULTS['show_images'], DocTemplate::DEFAULTS['show_desc']], [1, 1, 1]);

// 3.3.0 – Datenverschlüsselung
$GLOBALS['APP_CONFIG'] = ($GLOBALS['APP_CONFIG'] ?? []) + ['app' => ['key' => str_repeat('k', 40)]];
$GLOBALS['APP_CONFIG']['app']['key'] = str_repeat('k', 40);
$plain = "Notiz mit Umlauten äöü und \x00 Binär";
$enc = Crypto::encryptBytes($plain);
$eq('Crypto: Datei verschlüsselt mit Kennung', Crypto::isEncryptedBytes($enc) && !str_contains($enc, 'Umlauten'), true);
$eq('Crypto: Datei Round-Trip', Crypto::decryptBytes($enc), $plain);
$eq('Crypto: Altdatei (Klartext) bleibt lesbar', Crypto::decryptBytes($plain), $plain);
$bad = $enc;
$bad[strlen($bad) - 1] = $bad[strlen($bad) - 1] ^ "\x01";
$thrown = false;
try { Crypto::decryptBytes($bad); } catch (RuntimeException) { $thrown = true; }
$eq('Crypto: manipulierte Datei wird erkannt', $thrown, true);
$e1 = Crypto::encrypt('CH9300762011623852957');
$eq('Crypto: Feld Round-Trip', Crypto::decryptOrKeep($e1), 'CH9300762011623852957');
$eq('Crypto: Klartext-Altwert bleibt unverändert', Crypto::decryptOrKeep('Notiz ohne Verschlüsselung'), 'Notiz ohne Verschlüsselung');
$eq('Crypto: Klartext mit v1:-Präfix geht nicht verloren', Crypto::decryptOrKeep('v1:kein Chiffretext'), 'v1:kein Chiffretext');
$eq('Crypto: zwei Verschlüsselungen verschieden (IV)', Crypto::encrypt('a') !== Crypto::encrypt('a'), true);
$eq('Crypto: Fingerabdruck 8 Zeichen', strlen(Crypto::fingerprint()), 8);
$row = FieldCrypt::decryptRow(['id' => 1, 'notes' => $e1, 'internal_note' => 'klar', 'email' => $e1]);
$eq('FieldCrypt: nur geschützte Spalten werden entschlüsselt', [$row['notes'], $row['internal_note'], $row['email']], ['CH9300762011623852957', 'klar', 'CH9300762011623852957']);
$eq('FieldCrypt: Standard-Spalten', FieldCrypt::columnsFor('standard'), FieldCrypt::COLUMNS_STANDARD);
$eq('FieldCrypt: Minimal verschlüsselt keine Feldspalten', FieldCrypt::columnsFor('minimal'), []);
$eq('Settings: Monitoring-Token immer verschlüsselt', Settings::ENCRYPTED_ALWAYS_TOLERANT, ['health_token']);
$eq('Einstellungen: Hinweis auf immer geschützte Daten', str_contains((string) file_get_contents(APP_DIR . '/views/admin/settings/security.php'), 'In jedem Modus geschützt'), true);
$eq('FieldCrypt: Maximum enthält Standard und mehr', isset(FieldCrypt::columnsFor('maximum')['portal_messages']) && in_array('notes', FieldCrypt::columnsFor('maximum')['customers'], true) && in_array('phone', FieldCrypt::columnsFor('maximum')['customers'], true), true);
$eq('FieldCrypt: Nummern, Beträge und Status bleiben lesbar', array_intersect(['number', 'tracking_number', 'status', 'total', 'amount_due', 'customer_no', 'issue_date'], FieldCrypt::columnNames()), []);
$ext = FieldCrypt::columnsFor('maximum');
$eq('FieldCrypt: Maximum verschlüsselt Namen, E-Mail, Titel und Positionen', isset($ext['offer_items']) && in_array('email', $ext['customers'], true) && in_array('last_name', $ext['customers'], true) && in_array('title', $ext['offers'], true) && in_array('description', $ext['invoice_items'], true), true);
$eq('FieldCrypt: Modi', FieldCrypt::MODES, ['minimal', 'standard', 'maximum']);
$eq('Schema: Version 17', Schema::VERSION, 17);
// 3.7.0 – Maximum: Suche und Sortierung aus
$setCache = static function (array $over): void { $r = new ReflectionProperty('Settings', 'cache'); $r->setAccessible(true); $r->setValue(null, array_merge(Settings::DEFAULTS, $over)); };
$setCache(['security_mode' => 'maximum']);
$eq('Maximum: Suche aus', search_off(), true);
$pp = [];
$eq('Maximum: search_clause filtert nichts', [search_clause(['c.company'], 'x', $pp), $pp], ['1=1', []]);
$eq('Maximum: Suchfeld deaktiviert', str_contains(search_disabled_attrs(), 'disabled'), true);
$setCache(['security_mode' => 'standard']);
$eq('Standard: Suche an', [search_off(), search_disabled_attrs()], [false, '']);
$pp = [];
$eq('Standard: search_clause sucht', str_contains(search_clause(['c.company'], 'x', $pp), 'LIKE'), true);
$setCache(['security_mode' => 'standard']);
$eq('Kundensuche per E-Mail über FieldCrypt::findRow', str_contains(file_get_contents(APP_DIR . '/controllers/PortalController.php'), "FieldCrypt::findRow('customers', 'email'") && str_contains(file_get_contents(APP_DIR . '/controllers/CustomerController.php'), "FieldCrypt::findRow('customers', 'email'"), true);
$eq('Schema: Index auf verschlüsselte Kunden-E-Mail entfällt', str_contains(file_get_contents(APP_DIR . '/lib/Schema.php'), "'uq_customers_email'") && str_contains(file_get_contents(APP_DIR . '/lib/Schema.php'), 'DROP INDEX'), true);
$eq('Palette: Suche im Maximum aus', str_contains(file_get_contents(dirname(__DIR__) . '/assets/js/palette.js'), 'searchOff') && str_contains(file_get_contents(APP_DIR . '/views/layouts/admin.php'), 'data-search-off'), true);
foreach (['offers', 'orders', 'invoices', 'customers'] as $v) {
    $eq("Liste $v: Suchfeld wird im Maximum deaktiviert", str_contains(file_get_contents(APP_DIR . "/views/admin/$v/index.php"), 'search_disabled_attrs()'), true);
}
$eq('Schema: Erweiterte Spalten werden zu TEXT', str_contains((string) file_get_contents(APP_DIR . '/lib/Schema.php'), "MODIFY `\$wCol` TEXT NULL"), true);
$eq('Cron: Umwandlung nur nach ausdrücklichem Start', str_contains((string) file_get_contents(APP_DIR . '/services/DataEncryption.php'), "'encryption_started'"), true);
$eq('Einstellungen: Reiter Sicherheit', str_contains((string) file_get_contents(APP_DIR . '/views/admin/settings/index.php'), "'security' => ['Sicherheit'"), true);
$eq('DataEncryption: Schlüssel gültig', DataEncryption::keyOk(), true);
$src = (string) file_get_contents(APP_DIR . '/services/DataEncryption.php');
$eq('DataEncryption: Kontrolle vor dem Überschreiben', str_contains($src, 'Crypto::decrypt($new) === $old') && str_contains($src, 'Crypto::decryptBytes($out) !== $raw'), true);
$eq('DataEncryption: Backup vor Migration', str_contains($src, 'BackupService::dumpTo'), true);
$eq('Settings: IBAN tolerant verschlüsselt', Settings::ENCRYPTED_TOLERANT, ['invoice_iban']);
$eq('DB: schreibt und liest über FieldCrypt', str_contains((string) file_get_contents(APP_DIR . '/lib/DB.php'), 'FieldCrypt::encryptRow') && str_contains((string) file_get_contents(APP_DIR . '/lib/DB.php'), 'FieldCrypt::decryptRows'), true);
$eq('Anhänge: werden verschlüsselt gespeichert', str_contains((string) file_get_contents(APP_DIR . '/services/AttachmentService.php'), 'FileStore::put('), true);

define('ROOT_DIR_UX', dirname(APP_DIR));
// 3.6.0 – UX-Schicht
$ux = (string) file_get_contents(ROOT_DIR_UX . '/assets/js/ux.js');
$uxCss = (string) file_get_contents(ROOT_DIR_UX . '/assets/css/app.css');
$eq('UX: ux.js existiert und ist eingebunden', $ux !== '' && count(array_filter(['admin', 'public', 'auth', 'minimal'], fn($l) => str_contains((string) file_get_contents(APP_DIR . "/views/layouts/$l.php"), "js/ux.js"))) === 4, true);
$eq('UX: Ladebalken ist unbestimmt (keine erfundenen Prozente)', str_contains($uxCss, 'route-run') && !str_contains($ux, 'aria-valuenow'), true);
$eq('UX: Offline-Prüfung sendet echte Anfrage', str_contains($ux, "method: 'HEAD'") && str_contains($ux, "addEventListener('offline'"), true);
$eq('UX: Warnung bei ungespeicherten Änderungen', str_contains($ux, 'beforeunload') && str_contains($ux, 'data-warn-unsaved'), true);
$eq('UX: Formulare mit Warnung', str_contains((string) file_get_contents(APP_DIR . '/views/admin/customers/form.php'), 'data-warn-unsaved') && str_contains((string) file_get_contents(APP_DIR . '/views/admin/settings/index.php'), 'data-warn-unsaved'), true);
$eq('UX: Fokusfalle und aria-invalid', str_contains($ux, "ev.key !== 'Tab'") && str_contains($ux, 'aria-invalid'), true);
$eq('UX: keine Klick-Animation bei Buttons', !preg_match('/\.(btn|pw-toggle|to-top)[^{]*:active[^{]*\{[^}]*transform/', $uxCss), true);
$eq('UX: reduzierte Bewegung berücksichtigt', str_contains($uxCss, '#route-progress::before { animation: none') && str_contains($ux, 'prefers-reduced-motion'), true);
$eq('UX: zentrale Bewegungswerte', str_contains($uxCss, '--dur-fast') && str_contains($uxCss, '--dur-slow'), true);
$eq('UX: Toast-API mit Optionen', str_contains((string) file_get_contents(APP_DIR . '/../assets/js/app.js'), "window.toast = (message, type = 'success', opts = {})"), true);
$errView = (string) file_get_contents(APP_DIR . '/views/errors/error.php');
$eq('UX: Fehlerseite mit Behebung je Status', str_contains($errView, '429') && str_contains($errView, '503') && str_contains($errView, 'Erneut versuchen') && str_contains($errView, 'data-copy'), true);
$eq('UX: Relative Zeit mit ISO-Zeitzone', str_contains((string) file_get_contents(APP_DIR . '/views/partials/timeline.php'), "date('c'") && str_contains($ux, 'data-rel'), true);
$eq('UX: Dokumentation vorhanden', is_file(ROOT_DIR_UX . '/docs/UX.md'), true);

// 3.6.1 – leere Zustände, weitere Änderungswarnungen
$es = (string) file_get_contents(APP_DIR . '/views/partials/empty-state.php');
$eq('Leerer Zustand: Filter zurücksetzen und Aktion', str_contains($es, 'Filter zurücksetzen') && str_contains($es, '$actionHref'), true);
$eq('Leerer Zustand: in Listen eingesetzt', count(array_filter(['offers', 'orders', 'invoices', 'customers', 'audit'], fn($v) => str_contains((string) file_get_contents(APP_DIR . "/views/admin/$v/index.php"), 'partials/empty-state.php'))), 5);
$eq('Änderungswarnung in weiteren Formularen', count(array_filter(['doc-templates/form', 'users/profile', 'settings/branding', 'ai/index', 'settings/sso'], fn($v) => str_contains((string) file_get_contents(APP_DIR . "/views/admin/$v.php"), 'data-warn-unsaved'))), 5);

echo "\n$pass bestanden, $fail fehlgeschlagen\n";
exit($fail ? 1 : 0);
