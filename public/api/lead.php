<?php
// Принимает заявку с формы и отправляет её в Telegram.
// Токен бота и chat_id лежат в файле api/lead-config.php (из браузера закрыт в .htaccess):
//   <?php return ['token' => '123:ABC', 'chat_id' => '123456789'];
// Спам отсеивается без капчи: ловушка, время заполнения, ссылки, лимит заявок с одного IP.
// При ошибке скрипт отвечает {"ok":false,"error":"…"} — по коду ошибки видно, что чинить. Токен в ответ не попадает.

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');

function fail(int $code, string $error): void {
  http_response_code($code);
  exit(json_encode(['ok' => false, 'error' => $error]));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'method');

$name = trim(mb_substr($_POST['name'] ?? '', 0, 200));
$contact = trim(mb_substr($_POST['contact'] ?? '', 0, 200));
$message = trim(mb_substr($_POST['message'] ?? '', 0, 2000));
if ($name === '' || $contact === '') fail(422, 'fields');

// ---------- Защита от спама ----------
// Боту отвечаем «ok», чтобы он не подбирал обход, но в Telegram ничего не отправляем.
function spam(): void { exit('{"ok":true}'); }

// 1. Скрытое поле-ловушка: человек его не видит, бот заполняет
if (!empty($_POST['website'])) spam();

// 2. Согласие отмечено (браузер не отправит форму без галочки, бот часто пропускает поле)
if (empty($_POST['agree'])) spam();

// 3. Время заполнения ставит JavaScript на странице. Нет поля — запрос пришёл в обход формы.
//    Меньше 3 секунд — форму заполнил не человек.
$ft = $_POST['ft'] ?? '';
if (!preg_match('~^\d{1,7}$~', $ft) || (int) $ft < 3) spam();

// 4. Ссылки: в имени и контакте их не бывает, в поле «Сайт или ниша» — максимум одна
$linkRe = '~https?://|www\.|\[url|<a\s~i';
if (preg_match($linkRe, $name . ' ' . $contact)) spam();
if (preg_match_all('~https?://|www\.~i', $message) > 1) spam();
// Текст без единой русской буквы и со ссылкой — типичный зарубежный спам
if (!preg_match('~\p{Cyrillic}~u', $name . $message) && preg_match('~https?://|www\.~i', $message)) spam();
if (mb_strlen($name) > 60) spam();

// 5. Не больше 3 заявок за 10 минут с одного IP
$ip = $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
$dir = sys_get_temp_dir() . '/site-leads';
if ($ip !== '' && (is_dir($dir) || @mkdir($dir, 0700))) {
  $file = $dir . '/' . md5($ip);
  $now = time();
  $hits = array_filter(array_map('intval', @file($file, FILE_IGNORE_NEW_LINES) ?: []), fn($t) => $t > $now - 600);
  if (count($hits) >= 3) spam();
  $hits[] = $now;
  @file_put_contents($file, implode("\n", $hits), LOCK_EX);
}

// Ищем конфиг: на уровень выше корня сайта (~/ДОМЕН/lead-config.php).
// На Beget public_html может быть ссылкой, а DOCUMENT_ROOT — со слешем на конце, поэтому проверяем несколько путей.
$home = getenv('HOME') ?: ($_SERVER['HOME'] ?? '');
if ($home === '' && function_exists('posix_getpwuid')) $home = posix_getpwuid(posix_geteuid())['dir'] ?? '';
$paths = array_unique(array_filter([
  dirname(rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/')) . '/lead-config.php',
  dirname(__DIR__, 2) . '/lead-config.php',
  $home !== '' ? $home . '/example-klinika.ru/lead-config.php' : '',
  __DIR__ . '/lead-config.php', // запасной вариант: рядом со скриптом (доступ из браузера закрыт в .htaccess)
]));
$config = null;
foreach ($paths as $p) {
  if (is_file($p)) {
    try { $config = include $p; } catch (Throwable $e) { fail(500, 'config-syntax'); }
    break;
  }
}
if ($config === null) fail(500, 'config-missing' . (ini_get('open_basedir') ? '-basedir' : ''));
if (!is_array($config) || empty($config['token']) || empty($config['chat_id'])) fail(500, 'config-format');

$text = "🔥 Новая заявка с сайта\n\n"
  . "Имя: {$name}\n"
  . "Контакт: {$contact}\n"
  . ($message !== '' ? "Комментарий: {$message}\n" : '');

$url = "https://api.telegram.org/bot{$config['token']}/sendMessage";
$fields = ['chat_id' => $config['chat_id'], 'text' => $text];

if (function_exists('curl_init')) {
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $fields,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 10,
  ]);
  $res = curl_exec($ch);
  $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err = curl_errno($ch);
  curl_close($ch);
} else {
  $ctx = stream_context_create(['http' => [
    'method' => 'POST',
    'header' => 'Content-Type: application/x-www-form-urlencoded',
    'content' => http_build_query($fields),
    'timeout' => 10,
    'ignore_errors' => true,
  ]]);
  $res = @file_get_contents($url, false, $ctx);
  $code = 0;
  foreach ($http_response_header ?? [] as $h) {
    if (preg_match('#^HTTP/\S+ (\d{3})#', $h, $m)) $code = (int) $m[1];
  }
  $err = $res === false ? 1 : 0;
}

if ($code === 0) fail(502, 'telegram-unreachable' . ($err ? "-{$err}" : '')); // сервер не смог связаться с api.telegram.org
if ($code === 401 || $code === 404) fail(502, 'telegram-token');               // неверный токен
if ($code === 400 || $code === 403) fail(502, 'telegram-chat');                // неверный chat_id или бот не может писать в чат
if ($code !== 200) fail(502, "telegram-{$code}");

echo '{"ok":true}';
