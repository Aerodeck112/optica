<?php

/**
 * Programul camerelor pentru ecranul Lounge - Another World Cluj.
 *
 * Rulează pe calculatorul de la recepție (în folderul agentului casei de marcat, cu PHP-ul de acolo).
 * Întreabă site-ul dacă un televizor afișează acum ecranul Lounge; doar atunci ia câte o poză de la fiecare
 * cameră Hikvision din rețeaua locală (ISAPI, autentificare digest) și o trimite site-ului, cam o dată pe secundă.
 * Parolele camerelor rămân în camere.ini, pe acest calculator; pe site ajung doar pozele.
 *
 * Pornire: php aw-camere.php          (oprire: Ctrl+C)
 * Probă:   php aw-camere.php --once   (o poză de la fiecare cameră, trimisă o dată, apoi se oprește)
 */

declare(strict_types=1);

const AGENT_VERSION = '1.0';

$iniPath = __DIR__.'/camere.ini';
if (! is_file($iniPath)) {
    fwrite(STDERR, "Lipseste camere.ini. Descarcati-l din panou: Ecrane afisare -> Ecrane -> Lounge -> Mai mult -> Program camere (receptie).\n");
    exit(1);
}
$ini = parse_ini_file($iniPath, true) ?: [];
$server = rtrim((string) ($ini['server'] ?? ''), '/');
$screen = (string) ($ini['ecran'] ?? '');
$key = (string) ($ini['cheie'] ?? '');
$user = (string) ($ini['utilizator'] ?? '');
$pass = (string) ($ini['parola'] ?? '');
$cameras = array_filter(array_map('strval', (array) ($ini['camere'] ?? [])));
if ($server === '' || $screen === '' || $key === '' || ! $cameras) {
    fwrite(STDERR, "camere.ini este incomplet (server, ecran, cheie si cel putin o camera in sectiunea [camere]).\n");
    exit(1);
}
if ($pass === 'DE_COMPLETAT') {
    fwrite(STDERR, "Completati parola camerelor in camere.ini (randul parola = ...).\n");
    exit(1);
}
$once = in_array('--once', $argv, true);

// o singură copie odată: pornirea automată îl poate lansa de mai multe ori fără risc
$lock = fopen(__DIR__.'/camere.lock', 'c');
if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
    echo "Programul camerelor ruleaza deja pe acest calculator.\n";
    exit(0);
}

function logLine(string $message): void
{
    $line = date('Y-m-d H:i:s').' '.$message;
    echo $line, "\n";
    $log = __DIR__.'/camere.log';
    if (is_file($log) && filesize($log) > 1_000_000) {
        @rename($log, $log.'.1');
    }
    @file_put_contents($log, $line."\n", FILE_APPEND);
}

/** @return array{0: int, 1: string} codul HTTP și răspunsul */
function siteRequest(string $url, string $key, ?array $post = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$key, 'Accept: application/json', 'X-Agent-Version: '.AGENT_VERSION],
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    }
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    return [$code, $body === false ? $error : (string) $body];
}

/**
 * Câte o poză de la fiecare cameră, în paralel.
 *
 * @param  array<string, string>  $cameras  nume => adresa pozei
 * @return array{0: array<string, string>, 1: array<string, string>} pozele (JPEG) și erorile, după nume
 */
function snapshots(array $cameras, string $user, string $pass): array
{
    $multi = curl_multi_init();
    $handles = [];
    foreach ($cameras as $name => $url) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPAUTH => CURLAUTH_DIGEST | CURLAUTH_BASIC,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        if (! parse_url($url, PHP_URL_USER) && $user !== '') {
            curl_setopt($ch, CURLOPT_USERPWD, $user.':'.$pass);
        }
        curl_multi_add_handle($multi, $ch);
        $handles[$name] = $ch;
    }
    do {
        $status = curl_multi_exec($multi, $running);
        if ($running) {
            curl_multi_select($multi, 1.0);
        }
    } while ($running && $status === CURLM_OK);

    $frames = [];
    $errors = [];
    foreach ($handles as $name => $ch) {
        $body = (string) curl_multi_getcontent($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($code === 200 && str_starts_with($body, "\xFF\xD8")) {
            $frames[$name] = $body;
        } elseif ($code === 401) {
            $errors[$name] = 'utilizator sau parola gresita';
        } elseif ($code === 404) {
            $errors[$name] = 'adresa pozei nu exista (verificati canalul: 102, 202...)';
        } elseif ($code === 0) {
            $errors[$name] = 'camera nu raspunde ('.(curl_error($ch) ?: 'fara conexiune').')';
        } else {
            $errors[$name] = 'raspuns neasteptat (HTTP '.$code.')';
        }
        curl_multi_remove_handle($multi, $ch);
        curl_close($ch);
    }
    curl_multi_close($multi);

    return [$frames, $errors];
}

/** @param array<string, string> $frames */
function push(string $server, string $screen, string $key, array $frames, array $errors): array
{
    $post = ['errors' => json_encode($errors, JSON_UNESCAPED_UNICODE)];
    $temp = [];
    foreach ($frames as $name => $jpeg) {
        $path = tempnam(sys_get_temp_dir(), 'awc');
        file_put_contents($path, $jpeg);
        $temp[] = $path;
        $post["frames[{$name}]"] = new CURLFile($path, 'image/jpeg', $name.'.jpg');
    }
    $result = siteRequest("{$server}/api/display/{$screen}/camera-agent/frames", $key, $post);
    foreach ($temp as $path) {
        @unlink($path);
    }

    return $result;
}

logLine('Programul camerelor a pornit ('.count($cameras).' camere, ecranul '.$screen.').');
$lastErrors = null;
$lastState = null;

while (true) {
    [$code, $body] = siteRequest("{$server}/api/display/{$screen}/camera-agent/status", $key);
    if ($code === 401) {
        logLine('Cheia din camere.ini nu mai este valabila. Descarcati din nou camere.ini din panou.');
        if ($once) {
            exit(1);
        }
        sleep(60);

        continue;
    }
    if ($code !== 200) {
        logLine("Site-ul nu raspunde (HTTP {$code}): ".mb_substr($body, 0, 120).'. Reincerc.');
        if ($once) {
            exit(1);
        }
        sleep(15);

        continue;
    }
    $status = json_decode($body, true) ?: [];
    $active = (bool) ($status['active'] ?? false);
    $wanted = array_intersect_key($cameras, array_flip((array) ($status['cameras'] ?? array_keys($cameras))));
    $missing = array_diff((array) ($status['cameras'] ?? []), array_keys($cameras));

    if ($lastState !== $active) {
        logLine($active ? 'Televizorul afiseaza camerele: incep sa trimit pozele.' : 'Niciun televizor nu afiseaza camerele acum: astept.');
        if ($missing) {
            logLine('In panou exista camere care lipsesc din camere.ini: '.implode(', ', $missing).'.');
        }
        $lastState = $active;
    }

    if (! $active && ! $once) {
        sleep(4);

        continue;
    }

    // cât timp televizorul se uită: poze cam o dată pe secundă, apoi verifică din nou starea
    $until = microtime(true) + 20;
    do {
        $started = microtime(true);
        [$frames, $errors] = snapshots($wanted ?: $cameras, $user, $pass);
        [$pushCode, $pushBody] = push($server, $screen, $key, $frames, $errors);
        $summary = count($frames).'/'.count($wanted ?: $cameras).' camere'.($errors ? ' | '.implode('; ', array_map(fn ($n, $e) => "{$n}: {$e}", array_keys($errors), $errors)) : '');
        if ($pushCode !== 200) {
            logLine("Trimiterea pozelor a esuat (HTTP {$pushCode}).");
        } elseif ($once || $summary !== $lastErrors) {
            logLine('Trimise '.$summary);
            $lastErrors = $summary;
        }
        if ($once) {
            exit($frames ? 0 : 1);
        }
        $still = (bool) ((json_decode($pushBody, true) ?: [])['active'] ?? true);
        if (! $still) {
            break;
        }
        usleep((int) max(100_000, (((int) ($status['interval_ms'] ?? 1000)) / 1000 - (microtime(true) - $started)) * 1_000_000));
    } while (microtime(true) < $until);
}
