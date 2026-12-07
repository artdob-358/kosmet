#!/bin/zsh
# Выкладка сайта на Beget: сборка и синхронизация dist/ с ~/ДОМЕН/public_html.
# ЗАГЛУШКА: HOST — имя хоста из ~/.ssh/config, SITE — папка сайта на Beget (обычно домен). Заполнить до первой выкладки.
HOST=klinika-beget
SITE=example-klinika.ru
# Запуск: npm run deploy            — собрать и выложить
#         npm run deploy -- --dry   — только показать, что изменится
# Файл с токеном бота api/lead-config.php живёт только на сервере и не трогается.
set -e
cd "$(dirname "$0")/.."

DRY=()
[[ "$1" == "--dry" ]] && DRY=(--dry-run)

npx astro build

# Резервная копия на сервере перед выкладкой (хранятся последние 5)
if [[ -z "$DRY" ]]; then
  ssh "$HOST" "mkdir -p ~/backups && tar -czf ~/backups/site-$(date +%Y%m%d-%H%M).tar.gz -C ~/$SITE public_html && ls -1t ~/backups/site-*.tar.gz | tail -n +6 | xargs -r rm --"
fi

rsync -rltzO --delete --itemize-changes "${DRY[@]}" \
  --exclude 'api/lead-config.php' \
  --exclude '.well-known/' \
  dist/ "$HOST:$SITE/public_html/"
