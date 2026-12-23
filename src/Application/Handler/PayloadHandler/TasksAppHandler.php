<?php

declare(strict_types=1);

namespace Semitexa\Tasks\Application\Handler\PayloadHandler;

use Semitexa\Core\Attribute\AsPayloadHandler;
use Semitexa\Core\Attribute\InjectAsReadonly;
use Semitexa\Core\Contract\TypedHandlerInterface;
use Semitexa\Core\Http\CspNonce;
use Semitexa\Core\Http\Response\ResourceResponse;
use Semitexa\Ssr\Application\Service\Asset\AssetManager;
use Semitexa\Os\Application\Service\OsAppHead;
use Semitexa\Os\Application\Service\OsPreferences;
use Semitexa\Tasks\Application\Payload\Request\TasksAppPayload;

/**
 * Renders the Tasks app: a live task list (status, progress, deadline, start)
 * with create / start / complete / delete, styled to the Semitexa OS palette.
 * Polls /os/app/tasks/list so background-tick progress updates on its own.
 */
#[AsPayloadHandler(payload: TasksAppPayload::class, resource: ResourceResponse::class)]
final class TasksAppHandler implements TypedHandlerInterface
{
    #[InjectAsReadonly]
    protected OsPreferences $prefs;

    public function handle(TasksAppPayload $payload, ResourceResponse $resource): ResourceResponse
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Tasks</title>
__APP_HEAD__
<style>
  .wrap{max-width:860px;margin:0 auto}
  .new{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin:0 0 20px}
  .new input[type=text]{flex:1;min-width:200px}
  .new input[type=number]{width:96px}
  .new label{display:inline-flex;align-items:center;gap:8px;cursor:pointer;user-select:none}
  .btn.mini{min-height:34px;padding:0 14px;background:rgba(var(--os-line-rgb),.16);color:var(--os-text-2)}
  .btn.go{background:color-mix(in srgb,var(--os-ok) 18%,transparent);color:var(--os-ok)}
  .btn.x{min-height:34px;padding:0 10px;background:transparent;color:var(--os-text-mute)}
  .btn.x:hover{color:var(--os-danger)}
  ul{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:10px}
  li{padding:14px 18px;background:var(--os-card);border:1px solid var(--os-hairline);border-radius:14px}
  .row{display:flex;flex-wrap:wrap;align-items:center;gap:12px}
  .title{flex:1;min-width:140px;font-weight:500;color:var(--os-text);overflow-wrap:anywhere}
  li.done .title{color:var(--os-text-mute);text-decoration:line-through}
  .pill{padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600;white-space:nowrap;background:rgba(var(--os-line-rgb),.16);color:var(--os-text-3)}
  .pill.in_progress{background:rgba(var(--accent-rgb),.16);color:var(--accent)}
  .pill.blocked{background:color-mix(in srgb,var(--os-warn) 18%,transparent);color:var(--os-warn)}
  .pill.done{background:color-mix(in srgb,var(--os-ok) 16%,transparent);color:var(--os-ok)}
  .pill.cancelled{background:none;box-shadow:inset 0 0 0 1px rgba(var(--os-line-rgb),.3)}
  .auto{font-size:12px;color:var(--accent);border:1px solid rgba(var(--accent-rgb),.35);border-radius:999px;padding:2px 9px}
  .bar{height:6px;border-radius:999px;background:rgba(var(--os-line-rgb),.16);margin-top:12px;overflow:hidden}
  .bar>i{display:block;height:100%;background:var(--accent);border-radius:999px;transition:width .4s}
  .meta{display:flex;flex-wrap:wrap;gap:14px;margin-top:8px;color:var(--os-text-mute);font-size:13px}
  .meta .over{color:var(--os-danger)}
  .acts{display:flex;gap:8px}
  body.os-app .empty{text-align:center;padding:48px 10px;font-size:15px}
  .err{color:var(--os-danger);font-size:14px;margin:0 0 12px}
</style>
</head>
<body class="os-app"><div class="wrap">
  <h1>Tasks</h1>
  <div class="sub" id="sub">—</div>
  <div class="new">
    <input type="text" id="title" placeholder="Add a task…" autocomplete="off">
    <label><input type="checkbox" id="auto"> automated</label>
    <input type="number" id="eta" placeholder="sec" min="1" title="Auto-complete after N seconds" style="display:none">
    <button class="btn" id="add">Add</button>
  </div>
  <div class="err" id="err" role="alert" hidden></div>
  <ul id="list" data-aname="%ANAME%"></ul>
</div>
<script type="module" src="__UI_CORE_JS__"></script>
<script type="module" src="__TASKS_APP_JS__"></script>
</body></html>
HTML;

        // Nowdoc — the empty-state copy names the assistant, and the operator
        // may have renamed her, so the one token is filled in here.
        $html = str_replace('%ANAME%', htmlspecialchars($this->prefs->assistantName(), ENT_QUOTES), $html);

        // The page's scripts are static assets (fingerprinted, cached immutable);
        // nothing executable is left inline.
        $html = strtr($html, [
            '__APP_HEAD__' => OsAppHead::html(),
            '__TASKS_APP_JS__' => AssetManager::getUrl('js/tasks-app.js', 'tasks'),
            // Platform UI's client core holds the CSRF rule every write here needs.
            '__UI_CORE_JS__' => AssetManager::getUrl('js/ui-core.js', 'platform-ui'),
        ]);

        return $resource
            ->setContent(CspNonce::stamp($html))
            ->setHeader('Content-Type', 'text/html; charset=utf-8');
    }
}
