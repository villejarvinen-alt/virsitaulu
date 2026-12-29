<?php
// VAIHDA TÄMÄ ennen käyttöä
const SALASANA = 'vaihda-tama';

header('Content-Type: application/json; charset=utf-8');

function vastaa($koodi, $viesti) {
    http_response_code($koodi);
    echo json_encode(['viesti' => $viesti], JSON_UNESCAPED_UNICODE);
    exit;
}

// Katkaisee tekstin turvallisesti ääkkösineen
function siisti($arvo, $pituus) {
    if (!is_string($arvo)) return '';
    preg_match('/^.{0,' . $pituus . '}/us', trim($arvo), $m);
    return $m[0] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') vastaa(405, 'Virheellinen pyyntö.');
if (SALASANA === 'vaihda-tama') vastaa(500, 'Vaihda ensin salasana tiedostoon tallenna.php.');

$d = json_decode(file_get_contents('php://input'), true);
if (!is_array($d) || !isset($d['virret']) || !is_array($d['virret'])) vastaa(400, 'Virheellinen sisältö.');
if (!hash_equals(SALASANA, (string)($d['salasana'] ?? ''))) {
    sleep(2);
    vastaa(403, 'Väärä salasana.');
}

$virret = [];
foreach (array_slice($d['virret'], 0, 8) as $v) {
    $numero = siisti($v['numero'] ?? '', 12);
    if ($numero === '') continue;
    $virret[] = [
        'numero' => $numero,
        'sakeistot' => siisti($v['sakeistot'] ?? '', 20),
    ];
}

$json = json_encode([
    'versio' => (string)round(microtime(true) * 1000),
    'virret' => $virret,
    'teema' => ($d['teema'] ?? '') === 'vaalea' ? 'vaalea' : 'tumma',
], JSON_UNESCAPED_UNICODE);

// Kirjoitus väliaikaistiedoston kautta, jottei näyttö lue keskeneräistä tiedostoa
$tmp = __DIR__ . '/virret.tmp';
if ($json === false || file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, __DIR__ . '/virret.json')) {
    vastaa(500, 'Tallennus ei onnistunut. Tarkista kansion kirjoitusoikeudet.');
}
vastaa(200, 'Taulu päivitetty. Muutos näkyy näytöllä noin 15 sekunnin kuluessa.');
