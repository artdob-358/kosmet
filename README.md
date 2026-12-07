# Сайт клиники «Название»

Статический сайт на [Astro](https://astro.build). Правила работы — в `CLAUDE.md` (тот же текст в `AGENTS.md` для Codex).

## С чего начать

1. Заполнить `docs/brief.md` вместе с клиникой.
2. Заменить заглушки: `grep -rn "ЗАГЛУШКА" src public scripts astro.config.mjs`.
3. Сверстать дизайн по макету: шапка, подвал и стили — в `src/layouts/Base.astro`, страницы — в `src/pages/`.
4. Перед запуском пройти чек-лист в конце `CLAUDE.md`.

## Команды

```bash
npm install
npm run dev       # http://localhost:4321
npm run build     # готовый сайт в dist/
npm run deploy    # выкладка на Beget (настроить HOST и SITE в scripts/deploy.sh)
```

## Что уже есть

- `src/layouts/Base.astro` — SEO-теги, превью для соцсетей, микроразметка `MedicalClinic`, Яндекс Метрика без торможения первого экрана.
- `src/components/LeadForm.astro` + `public/api/lead.php` — форма записи в Telegram с защитой от спама без капчи.
- `public/.htaccess` — https, без www, слеш на конце, 404, кэш, заголовки безопасности, закрытый файл с токеном.
- `scripts/deploy.sh` — выкладка с резервной копией на сервере.
- `.claude/skills/blog-article/` — навык статей блога с медицинскими ограничениями.

## Заявки в Telegram

На сервере в `public_html/api/lead-config.php` (создаёт человек, не ИИ):

```php
<?php return ['token' => 'ТОКЕН_БОТА', 'chat_id' => 'CHAT_ID'];
```

Из браузера файл закрыт (`.htaccess`), выкладка его не трогает.
